/**
 * SK ePaper Manager - frontend viewer.
 *
 * Pages load on demand: only the current page and its neighbours are fetched,
 * so a 24 page edition no longer pushes every full size image on first paint.
 */
/**
 * Archive date filter.
 *
 * A native date input can only express a range, so days without an edition
 * would still look selectable and lead to an empty page. Where jQuery UI is
 * available (WordPress ships it) the field upgrades to a calendar that greys
 * out every day that has no edition. Otherwise the native input stays, bounded
 * by the min/max the template already prints.
 */
document.addEventListener('DOMContentLoaded', function () {
  const dateField = document.getElementById('sk-epaper-date');

  if (
    dateField &&
    typeof sk_epaper_dates !== 'undefined' &&
    window.jQuery &&
    window.jQuery.fn &&
    window.jQuery.fn.datepicker
  ) {
    const available = sk_epaper_dates.available || [];

    if (available.length) {
      const lookup = Object.create(null);
      available.forEach(d => { lookup[d] = true; });

      const $ = window.jQuery;
      const $field = $(dateField);
      const current = dateField.value;

      // Swap to text so the browser's own picker does not fight jQuery UI.
      dateField.type = 'text';
      dateField.readOnly = true;
      dateField.value = current;

      const pad = n => (n < 10 ? '0' : '') + n;
      const toKey = date => date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());

      $field.datepicker({
        dateFormat: 'yy-mm-dd',
        changeMonth: true,
        changeYear: true,
        maxDate: sk_epaper_dates.today || 0,
        minDate: available[available.length - 1] || null,
        beforeShowDay: function (date) {
          const key = toKey(date);
          return lookup[key] ? [true, 'sk-has-edition', ''] : [false, 'sk-no-edition', ''];
        },
        onSelect: function () {
          $field.trigger('change');
        }
      });

      $field.addClass('sk-datepicker-input');
    }
  }

  /*
   * Archive calendar. The arrows and the month list are ordinary links and a
   * form; this only fetches the same page and swaps the month in place.
   */
  document.querySelectorAll('.epaper-calendar').forEach(calendar => {
    let latest = 0;

    function show(url, focusKey) {
      const turn = ++latest;
      calendar.classList.add('is-loading');

      fetch(url, { credentials: 'same-origin' })
        .then(response => {
          if (!response.ok) throw new Error('calendar');
          return response.text();
        })
        .then(html => {
          if (turn !== latest) return;
          const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('.epaper-cal-month');
          if (!fresh) throw new Error('calendar');

          calendar.querySelector('.epaper-cal-month').replaceWith(document.importNode(fresh, true));
          calendar.classList.remove('is-loading');

          // At the first or last month that arrow is gone: use the list.
          const target = calendar.querySelector('[data-cal="' + focusKey + '"]') || calendar.querySelector('select');
          if (target) target.focus({ preventScroll: true });

          const status = calendar.querySelector('[role="status"]');
          const caption = calendar.querySelector('caption');
          if (status && caption) status.textContent = caption.textContent;
        })
        .catch(() => {
          if (turn === latest) window.location.href = url;
        });
    }

    calendar.addEventListener('click', e => {
      const arrow = e.target.closest('a[data-cal]');
      if (!arrow || e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
      e.preventDefault();
      show(arrow.href, arrow.dataset.cal);
    });

    calendar.addEventListener('change', e => {
      if (!e.target.matches('select[data-cal]')) return;
      const form = e.target.form;
      const url = new URL(form.getAttribute('action'), window.location.href);
      new FormData(form).forEach((value, key) => url.searchParams.set(key, value));
      show(url.href, 'month');
    });
  });

  // A share menu closes once the reader really scrolls away. Small movements
  // (momentum from a flick, the browser bringing a tapped button into view)
  // must not snap it shut the moment it opens.
  const SK_SCROLL_CLOSE_PX = 40;

  // Clipboard copy that also works on http:// sites, where the async
  // clipboard API does not exist.
  //
  // The fallback briefly moves focus to a hidden textarea. skCopying lets the
  // share menus ignore that focus change instead of treating it as the reader
  // tabbing away, and focus goes straight back to the Copy button afterwards.
  let skCopying = false;

  function skCopyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise((resolve, reject) => {
      const previous = document.activeElement;
      const area = document.createElement('textarea');
      area.value = text;
      area.setAttribute('readonly', '');
      // Pinned inside the viewport (top: 0) and focused without scrolling:
      // a fixed element with no top sits at the end of the page, and
      // focusing it made the browser jump down to it.
      area.style.position = 'fixed';
      area.style.top = '0';
      area.style.left = '-9999px';
      area.style.opacity = '0';
      skCopying = true;
      document.body.appendChild(area);
      area.focus({ preventScroll: true });
      area.select();
      let ok = false;
      try {
        ok = document.execCommand('copy');
      } catch (err) {
        ok = false;
      }
      document.body.removeChild(area);
      if (previous && typeof previous.focus === 'function') {
        previous.focus({ preventScroll: true });
      }
      skCopying = false;
      ok ? resolve() : reject(new Error('copy failed'));
    });
  }

  // Count a press of a share button. Page 0 is a whole edition. Only this
  // site is told, and a failure never gets in the way of sharing.
  function skCountShare(epaperId, page, network) {
    const base = (typeof sk_epaper_share !== 'undefined' && sk_epaper_share.count) || '';
    if (!base || !epaperId || !network) return;
    const url = base + [epaperId, page, network].map(encodeURIComponent).join('/');
    try {
      if (navigator.sendBeacon) {
        navigator.sendBeacon(url, new Blob([], { type: 'text/plain' }));
      } else {
        fetch(url, { method: 'POST', credentials: 'same-origin', keepalive: true }).catch(() => {});
      }
    } catch (err) {
      /* best effort */
    }
  }

  // A message with the day's headlines between its first line and the link.
  function skWithHeadlines(text, headlines) {
    return headlines ? text + '\n\n' + headlines + '\n\n' : text + ' ';
  }

  /*
   * Share menus on edition cards (archive grid and "More Editions").
   * Links are rendered on the server; this only opens and closes the menu
   * and handles Copy and the device share sheet. One menu open at a time.
   */
  (function initCardShare() {
    const toggles = document.querySelectorAll('.epaper-card-share-toggle');
    if (!toggles.length) return;

    const config = (typeof sk_epaper_share !== 'undefined') ? sk_epaper_share : {};
    const i18n = config.i18n || {};
    const canNativeShare = !!navigator.share && !!window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    let openToggle = null;
    let openScrollY = 0;

    function menuFor(toggle) {
      return document.getElementById(toggle.getAttribute('aria-controls'));
    }

    function close(returnFocus) {
      if (!openToggle) return;
      const menu = menuFor(openToggle);
      if (menu) menu.hidden = true;
      openToggle.setAttribute('aria-expanded', 'false');
      openToggle.classList.remove('is-open');
      if (returnFocus) openToggle.focus();
      openToggle = null;
    }

    function open(toggle) {
      close(false);
      const menu = menuFor(toggle);
      if (!menu) return;
      menu.hidden = false;
      toggle.setAttribute('aria-expanded', 'true');
      toggle.classList.add('is-open');
      openToggle = toggle;
      openScrollY = window.pageYOffset;
      const first = menu.querySelector('[data-share]:not([hidden])');
      if (first) first.focus({ preventScroll: true });
    }

    function status(menu, message) {
      const el = menu.querySelector('.epaper-share-status');
      if (!el) return;
      el.textContent = message;
      el.classList.add('is-visible');
      clearTimeout(el._skTimer);
      el._skTimer = setTimeout(() => {
        el.classList.remove('is-visible');
        el.textContent = '';
      }, 2500);
    }

    toggles.forEach(toggle => {
      const menu = menuFor(toggle);
      if (!menu) return;
      toggle.hidden = false;

      toggle.addEventListener('click', e => {
        e.preventDefault();
        e.stopPropagation();
        if (openToggle === toggle) {
          close(false);
        } else {
          open(toggle);
        }
      });

      const copyBtn = menu.querySelector('[data-share="copy"]');
      if (copyBtn) {
        copyBtn.hidden = false;
        copyBtn.addEventListener('click', e => {
          e.preventDefault();
          skCopyText(menu.dataset.url || '')
            .then(() => {
              status(menu, i18n.copied || 'Link copied');
              skCountShare(menu.dataset.epaperId, 0, 'copy');
            })
            .catch(() => status(menu, i18n.copyFailed || 'Could not copy the link'));
        });
      }

      const whatsapp = menu.querySelector('a[data-share="whatsapp"]');
      if (whatsapp && menu.dataset.headlines) {
        whatsapp.href = 'https://wa.me/?text=' + encodeURIComponent(skWithHeadlines(menu.dataset.text || '', menu.dataset.headlines) + (menu.dataset.url || ''));
      }

      const nativeBtn = menu.querySelector('[data-share="native"]');
      if (nativeBtn && canNativeShare) {
        nativeBtn.hidden = false;
        nativeBtn.addEventListener('click', e => {
          e.preventDefault();
          navigator.share({ title: menu.dataset.text || '', text: skWithHeadlines(menu.dataset.text || '', menu.dataset.headlines).trim(), url: menu.dataset.url || '' })
            .then(() => skCountShare(menu.dataset.epaperId, 0, 'native'))
            .catch(() => {});
        });
      }

      menu.addEventListener('click', e => {
        const link = e.target.closest('a[data-share]');
        if (!link) return;
        skCountShare(menu.dataset.epaperId, 0, link.dataset.share);
        setTimeout(() => close(false), 0);
      });

      menu.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
          e.preventDefault();
          close(true);
        }
      });

      menu.addEventListener('focusout', e => {
        if (skCopying) return;
        const next = e.relatedTarget;
        if (openToggle === toggle && next && !menu.contains(next) && next !== toggle) close(false);
      });
    });

    document.addEventListener('click', e => {
      if (!openToggle) return;
      const menu = menuFor(openToggle);
      if ((menu && menu.contains(e.target)) || openToggle.contains(e.target)) return;
      close(false);
    });

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && openToggle) close(true);
    });

    window.addEventListener('scroll', () => {
      if (openToggle && Math.abs(window.pageYOffset - openScrollY) > SK_SCROLL_CLOSE_PX) close(false);
    }, { passive: true });
  })();

  const epaperWrappers = document.querySelectorAll('.epaper-wrapper');

  // Report the view out of band so counting survives full page caching, where
  // the cached HTML never reaches PHP. Deduplication and bot filtering happen
  // server side.
  function reportView(wrapper) {
    if (typeof sk_epaper_views === 'undefined' || !sk_epaper_views.enabled) return;

    const epaperId = wrapper.dataset.epaperId;
    if (!epaperId) return;

    const endpoint = sk_epaper_views.endpoint + encodeURIComponent(epaperId);

    try {
      if (navigator.sendBeacon) {
        navigator.sendBeacon(endpoint, new Blob([], { type: 'text/plain' }));
      } else {
        fetch(endpoint, { method: 'POST', credentials: 'same-origin', keepalive: true }).catch(() => {});
      }
    } catch (err) {
      /* counting is best effort - never break the reader */
    }
  }

  epaperWrappers.forEach(wrapper => {
    const prevButton = wrapper.querySelector('.left-arrow') || wrapper.querySelector('#prev');
    const nextButton = wrapper.querySelector('.right-arrow') || wrapper.querySelector('#next');
    const imageSlider = wrapper.querySelector('.image-slider');
    const currentPageDisplay = wrapper.querySelector('.current-page');
    const slides = wrapper.querySelectorAll('.image-slide');
    const thumbButtons = wrapper.querySelectorAll('.epaper-thumb-btn');
    const thumbViewport = wrapper.querySelector('.epaper-thumb-viewport');
    const thumbPrev = wrapper.querySelector('.epaper-thumb-prev');
    const thumbNext = wrapper.querySelector('.epaper-thumb-next');

    // 2.2.0: controls carry classes so several readers can share a page. The
    // 2.1.x ids are still printed on the first reader and still matched here.
    const zoomInBtn = wrapper.querySelector('.sk-epaper-zoom-in') || wrapper.querySelector('#zoom-in');
    const zoomOutBtn = wrapper.querySelector('.sk-epaper-zoom-out') || wrapper.querySelector('#zoom-out');
    const downloadBtn = wrapper.querySelector('.sk-epaper-download') || wrapper.querySelector('#download-btn');
    const printBtn = wrapper.querySelector('.sk-epaper-print') || wrapper.querySelector('#print-btn');
    const printAllBtn = wrapper.querySelector('.sk-epaper-print-all') || wrapper.querySelector('#print-all-btn');

    // Public events for themes and add-ons. They bubble, so listen on the
    // wrapper or on document:
    //   sk-epaper:ready       detail { epaperId, page, total, api }
    //   sk-epaper:pagechange  detail { epaperId, page, previous, total }
    //   sk-epaper:zoom        detail { epaperId, page, level }
    //   sk-epaper:fullscreen  detail { epaperId, page, active }
    // jQuery listeners get the same names with the detail as second argument.
    function emit(name, detail) {
      detail = Object.assign({ epaperId: wrapper.dataset.epaperId, total: numImages }, detail || {});
      let event;
      try {
        event = new CustomEvent(name, { bubbles: true, detail: detail });
      } catch (err) {
        event = document.createEvent('CustomEvent');
        event.initCustomEvent(name, true, false, detail);
      }
      wrapper.dispatchEvent(event);
      if (window.jQuery) window.jQuery(wrapper).triggerHandler(name, [detail]);
    }
    let lastReportedIndex = null;

    const numImages = slides.length;
    const MAX_ZOOM = 5;
    let zoomLevel = 1;
    let panX = 0;
    let panY = 0;
    let started = false;

    /* ----------------------------------------------------------------
       Page deep links
    ---------------------------------------------------------------- */

    // Only the edition the page is actually for owns the address bar; embeds
    // elsewhere never touch it. If a theme prints two, the first one wins.
    const deepLink = wrapper.dataset.deeplink === '1' &&
      wrapper === document.querySelector('.epaper-wrapper[data-deeplink="1"]');
    const pageUrlFirst = wrapper.dataset.pageUrl || '';
    const pageUrlTemplate = wrapper.dataset.pageUrlTemplate || '';
    const shareConfig = (typeof sk_epaper_share !== 'undefined') ? sk_epaper_share : null;
    const placeholder = (shareConfig && shareConfig.placeholder) || '__EPAGE__';

    function clampPage(n) {
      n = parseInt(n, 10);
      if (!n || n < 1) return 1;
      return Math.min(n, Math.max(1, numImages));
    }

    function pageUrl(n) {
      if (n <= 1 || !pageUrlTemplate) return pageUrlFirst;
      return pageUrlTemplate.split(placeholder).join(String(n));
    }

    // A page cache that ignores query strings can serve the page 1 HTML for
    // ?epage=5, so the address bar beats the server-rendered start page.
    function pageFromLocation() {
      const match = window.location.pathname.match(/\/p\/(\d+)\/?$/);
      if (match) return parseInt(match[1], 10);
      try {
        const q = new URLSearchParams(window.location.search).get('epage');
        return q ? parseInt(q, 10) : 0;
      } catch (err) {
        return 0;
      }
    }

    let currentIndex = clampPage(wrapper.dataset.startPage) - 1;

    if (deepLink) {
      const fromUrl = pageFromLocation();
      if (fromUrl > 0 && clampPage(fromUrl) - 1 !== currentIndex) {
        currentIndex = clampPage(fromUrl) - 1;
      }
    }

    // Keep the address bar on the current page without adding history
    // entries. Only the path and the epage argument change: any other query
    // arguments (campaign tags and so on) and the hash are kept.
    function syncAddressBar() {
      if (!deepLink || !window.history || !window.history.replaceState) return;

      try {
        const target = new URL(pageUrl(currentIndex + 1), window.location.href);
        const next = new URL(window.location.href);

        next.pathname = target.pathname;
        next.searchParams.delete('epage');
        target.searchParams.forEach((value, key) => next.searchParams.set(key, value));

        if (next.href !== window.location.href) {
          window.history.replaceState(window.history.state, '', next.href);
        }
      } catch (err) {
        /* never break the reader over the address bar */
      }
    }

    /* ----------------------------------------------------------------
       Sharing: the bar under the reader and/or the toolbar Share menu.
       Both hold the same controls and are kept in sync.
    ---------------------------------------------------------------- */

    const shareGroups = Array.from(wrapper.querySelectorAll('.epaper-share-group'));
    const shareMeta = shareGroups[0] || null;
    const shareToggle = wrapper.querySelector('.epaper-share-toggle');
    const sharePopover = wrapper.querySelector('.epaper-share-popover');
    const statusTimers = new WeakMap();
    let menuScrollY = 0;

    function shareText(n) {
      const template = (shareConfig && shareConfig.text) || '%1$s – Page %2$d | %3$s';
      return template
        .replace('%1$s', () => (shareMeta && shareMeta.dataset.title) || '')
        .replace('%2$d', () => String(n))
        .replace('%3$s', () => (shareMeta && shareMeta.dataset.site) || '');
    }

    // Mirrors SK_EPaper_Share::network_href(), plus the headlines: esc_url()
    // on the server would drop their line breaks.
    function shareHref(network, url, text) {
      const enc = encodeURIComponent;
      switch (network) {
        case 'whatsapp': return 'https://wa.me/?text=' + enc(skWithHeadlines(text, shareMeta && shareMeta.dataset.headlines) + url);
        case 'facebook': return 'https://www.facebook.com/sharer/sharer.php?u=' + enc(url);
        case 'x': return 'https://x.com/intent/tweet?text=' + enc(text) + '&url=' + enc(url);
      }
      return '';
    }

    function updateShare() {
      if (!shareGroups.length) return;
      const n = currentIndex + 1;
      const url = pageUrl(n);
      const text = shareText(n);

      shareGroups.forEach(group => {
        group.querySelectorAll('a[data-share]').forEach(link => {
          const href = shareHref(link.dataset.share, url, text);
          if (href) link.href = href;
        });
      });
    }

    function showShareStatus(group, message) {
      const status = group && group.querySelector('.epaper-share-status');
      if (!status) return;
      status.textContent = message;
      status.classList.add('is-visible');
      clearTimeout(statusTimers.get(status));
      statusTimers.set(status, setTimeout(() => {
        status.classList.remove('is-visible');
        status.textContent = '';
      }, 2500));
    }

    shareGroups.forEach(group => {
      group.addEventListener('click', e => {
        const link = e.target.closest('a[data-share]');
        if (link) skCountShare(wrapper.dataset.epaperId, currentIndex + 1, link.dataset.share);
      });
    });

    const copyText = skCopyText;

    if (shareGroups.length) {
      const i18n = (shareConfig && shareConfig.i18n) || {};
      // The device share sheet only where it exists and on touch screens,
      // where it is the natural way to share.
      const canNativeShare = !!navigator.share && !!window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

      wrapper.querySelectorAll('.epaper-share-group [data-share="copy"]').forEach(btn => {
        btn.hidden = false;
        btn.addEventListener('click', e => {
          e.preventDefault();
          const group = btn.closest('.epaper-share-group');
          copyText(pageUrl(currentIndex + 1))
            .then(() => {
              showShareStatus(group, i18n.copied || 'Link copied');
              skCountShare(wrapper.dataset.epaperId, currentIndex + 1, 'copy');
            })
            .catch(() => showShareStatus(group, i18n.copyFailed || 'Could not copy the link'));
        });
      });

      wrapper.querySelectorAll('.epaper-share-group [data-share="native"]').forEach(btn => {
        if (!canNativeShare) return;
        btn.hidden = false;
        btn.addEventListener('click', e => {
          e.preventDefault();
          const n = currentIndex + 1;
          navigator.share({ title: shareText(n), text: skWithHeadlines(shareText(n), shareMeta && shareMeta.dataset.headlines).trim(), url: pageUrl(n) })
            .then(() => skCountShare(wrapper.dataset.epaperId, n, 'native'))
            .catch(() => {});
        });
      });
    }

    /* Toolbar Share menu. */

    function setMenuOpen(open, returnFocus) {
      if (!shareToggle || !sharePopover) return;
      sharePopover.hidden = !open;
      shareToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      shareToggle.classList.toggle('is-open', open);

      if (open) {
        menuScrollY = window.pageYOffset;

        // Keep the menu inside the reader (which clips its overflow) and the
        // screen: where the toolbar wraps on small screens the Share button
        // can sit near either edge.
        sharePopover.style.right = '';
        const rect = sharePopover.getBoundingClientRect();
        const box = wrapper.getBoundingClientRect();
        const gutter = 8;
        const minLeft = Math.max(box.left, 0) + gutter;
        const maxRight = Math.min(box.right, window.innerWidth) - gutter;
        if (rect.left < minLeft) {
          sharePopover.style.right = (rect.left - minLeft) + 'px';
        } else if (rect.right > maxRight) {
          sharePopover.style.right = (rect.right - maxRight) + 'px';
        }

        const first = sharePopover.querySelector('[data-share]:not([hidden])');
        // preventScroll: focusing must not nudge the page, or the scroll
        // listener below would close the menu the moment it opens.
        if (first) first.focus({ preventScroll: true });
      } else if (returnFocus) {
        shareToggle.focus();
      }
    }

    if (shareToggle && sharePopover) {
      shareToggle.hidden = false;

      shareToggle.addEventListener('click', e => {
        e.preventDefault();
        setMenuOpen(sharePopover.hidden, false);
      });

      // Opening a network closes the menu; copying keeps it open long
      // enough to read the confirmation.
      sharePopover.addEventListener('click', e => {
        const link = e.target.closest('a[data-share]');
        if (link) setTimeout(() => setMenuOpen(false, false), 0);
      });

      sharePopover.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
          e.preventDefault();
          setMenuOpen(false, true);
        }
      });

      shareToggle.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !sharePopover.hidden) {
          e.preventDefault();
          setMenuOpen(false, true);
        }
      });

      document.addEventListener('click', e => {
        if (sharePopover.hidden) return;
        if (sharePopover.contains(e.target) || shareToggle.contains(e.target)) return;
        setMenuOpen(false, false);
      });

      // Scrolling the page closes the menu: it belongs to the moment the
      // reader tapped Share, not to wherever they scroll on to.
      window.addEventListener('scroll', () => {
        if (!sharePopover.hidden && Math.abs(window.pageYOffset - menuScrollY) > SK_SCROLL_CLOSE_PX) {
          setMenuOpen(false, false);
        }
      }, { passive: true });

      // Tabbing out of the menu closes it.
      sharePopover.addEventListener('focusout', e => {
        if (skCopying) return;
        const next = e.relatedTarget;
        if (next && !sharePopover.contains(next) && next !== shareToggle) {
          setMenuOpen(false, false);
        }
      });
    }

    /* ----------------------------------------------------------------
       Lazy loading
    ---------------------------------------------------------------- */

    // Swap a deferred page's data-src attributes in. Safe to call repeatedly.
    function loadSlide(index) {
      const slide = slides[index];
      if (!slide || slide.dataset.loaded === '1') return;

      slide.dataset.loaded = '1';

      const img = slide.querySelector('img[data-src]');
      if (img) {
        if (img.dataset.srcset) img.srcset = img.dataset.srcset;
        if (img.dataset.sizes) img.sizes = img.dataset.sizes;
        img.src = img.dataset.src;
        img.removeAttribute('data-src');
        img.addEventListener('load', () => {
          const skeleton = slide.querySelector('.epaper-page-skeleton');
          if (skeleton) skeleton.remove();
        }, { once: true });
      }

      const frame = slide.querySelector('iframe[data-src]');
      if (frame) {
        frame.src = frame.dataset.src;
        frame.removeAttribute('data-src');
      }

      renderPdfCanvas(slide);
    }

    // Current page plus one either side, so a swipe never lands on a blank.
    function loadNeighbours(index) {
      loadSlide(index);
      loadSlide(index - 1);
      loadSlide(index + 1);
    }

    function loadAll() {
      for (let i = 0; i < numImages; i++) {
        loadSlide(i);
      }
    }

    /* ----------------------------------------------------------------
       Optional PDF.js rendering
    ---------------------------------------------------------------- */

    function renderPdfCanvas(slide) {
      const holder = slide.querySelector('.epaper-pdf-canvas');
      if (!holder || holder.dataset.rendered === '1') return;

      const url = holder.dataset.pdfUrl;
      if (!url) return;

      holder.dataset.rendered = '1';

      // Fall back to the plain embed whenever the vendor library is absent.
      if (typeof pdfjsLib === 'undefined' || typeof sk_epaper_pdfjs === 'undefined') {
        const frame = document.createElement('iframe');
        frame.src = url;
        frame.className = 'epaper-pdf-embed';
        frame.width = '100%';
        frame.height = '800px';
        frame.style.cssText = 'border:none;min-height:800px;width:100%;';
        holder.replaceWith(frame);
        return;
      }

      try {
        pdfjsLib.GlobalWorkerOptions.workerSrc = sk_epaper_pdfjs.worker;

        pdfjsLib.getDocument(url).promise.then(pdf => {
          const renderPage = pageNumber => pdf.getPage(pageNumber).then(page => {
            const viewport = page.getViewport({ scale: 1.5 });
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d');

            canvas.width = viewport.width;
            canvas.height = viewport.height;
            canvas.className = 'epaper-pdf-page';
            canvas.style.maxWidth = '100%';
            canvas.style.height = 'auto';
            holder.appendChild(canvas);

            return page.render({ canvasContext: context, viewport }).promise;
          });

          let chain = Promise.resolve();
          for (let n = 1; n <= pdf.numPages; n++) {
            chain = chain.then(() => renderPage(n));
          }
          return chain;
        }).catch(() => {
          holder.dataset.rendered = '0';
        });
      } catch (err) {
        holder.dataset.rendered = '0';
      }
    }

    /* ----------------------------------------------------------------
       Slider
    ---------------------------------------------------------------- */

    function updateSlider() {
      if (imageSlider) {
        const translateX = -currentIndex * 100;
        imageSlider.style.transform = `translateX(${translateX}%)`;
      }
      if (currentPageDisplay) {
        currentPageDisplay.textContent = currentIndex + 1;
      }

      loadNeighbours(currentIndex);
      updateThumbs();
      updateDownloadLink();
      resetZoom();
      updateShare();
      syncAddressBar();

      if (started && lastReportedIndex !== currentIndex) {
        emit('sk-epaper:pagechange', {
          page: currentIndex + 1,
          previous: lastReportedIndex === null ? null : lastReportedIndex + 1
        });
      }
      lastReportedIndex = currentIndex;
    }

    function goTo(index) {
      if (numImages < 1) return;
      currentIndex = ((index % numImages) + numImages) % numImages;
      updateSlider();
    }

    function updateThumbs() {
      thumbButtons.forEach(btn => {
        const isActive = parseInt(btn.dataset.index, 10) === currentIndex;
        btn.classList.toggle('is-active', isActive);

        if (isActive) {
          btn.setAttribute('aria-current', 'true');
          scrollThumbIntoView(btn);
        } else {
          btn.removeAttribute('aria-current');
        }
      });

      updateThumbNavState();
    }

    // A side rail scrolls vertically, a bottom rail horizontally. Below the
    // responsive breakpoint a side rail becomes horizontal too, so measure the
    // element rather than trusting the setting.
    function railIsVertical() {
      if (!thumbViewport) return false;
      return thumbViewport.scrollHeight > thumbViewport.clientHeight + 4;
    }

    // Scroll the rail itself rather than the page: scrollIntoView() on a thumb
    // would drag the whole document around on every page change.
    function scrollThumbIntoView(btn) {
      if (!thumbViewport) return;

      const item = btn.parentElement || btn;
      const vertical = railIsVertical();

      const start = vertical ? item.offsetTop : item.offsetLeft;
      const size = vertical ? item.offsetHeight : item.offsetWidth;
      const end = start + size;
      const viewStart = vertical ? thumbViewport.scrollTop : thumbViewport.scrollLeft;
      const viewSize = vertical ? thumbViewport.clientHeight : thumbViewport.clientWidth;
      const viewEnd = viewStart + viewSize;

      let target = null;
      if (start < viewStart) {
        target = start - 16;
      } else if (end > viewEnd) {
        target = end - viewSize + 16;
      }

      if (target === null) return;

      if (vertical) {
        thumbViewport.scrollTop = target;
      } else {
        thumbViewport.scrollLeft = target;
      }
    }

    // Arrows only appear when the rail actually overflows.
    function updateThumbNavState() {
      if (!thumbViewport || !thumbPrev || !thumbNext) return;

      const vertical = railIsVertical();
      const scrollSize = vertical ? thumbViewport.scrollHeight : thumbViewport.scrollWidth;
      const clientSize = vertical ? thumbViewport.clientHeight : thumbViewport.clientWidth;

      if (scrollSize <= clientSize + 4) {
        thumbPrev.hidden = true;
        thumbNext.hidden = true;
        return;
      }

      const pos = vertical ? thumbViewport.scrollTop : thumbViewport.scrollLeft;
      const maxScroll = scrollSize - clientSize;

      thumbPrev.hidden = pos <= 2;
      thumbNext.hidden = pos >= maxScroll - 2;
    }

    function scrollThumbRail(direction) {
      if (!thumbViewport) return;

      const vertical = railIsVertical();
      const clientSize = vertical ? thumbViewport.clientHeight : thumbViewport.clientWidth;
      const step = direction * Math.max(160, clientSize * 0.8);

      if (vertical) {
        thumbViewport.scrollTop += step;
      } else {
        thumbViewport.scrollLeft += step;
      }
    }

    if (thumbPrev) {
      thumbPrev.addEventListener('click', e => {
        e.preventDefault();
        scrollThumbRail(-1);
      });
    }

    if (thumbNext) {
      thumbNext.addEventListener('click', e => {
        e.preventDefault();
        scrollThumbRail(1);
      });
    }

    if (thumbViewport) {
      thumbViewport.addEventListener('scroll', updateThumbNavState, { passive: true });
      window.addEventListener('resize', updateThumbNavState);
    }

    /* ----------------------------------------------------------------
       Zoom and pan

       The page is moved and scaled from its top left corner, so a point on
       it sits at: base + pan + point * zoomLevel.
    ---------------------------------------------------------------- */

    const sliderContainer = wrapper.querySelector('.slider-container');

    function zoomTarget() {
      const slide = slides[currentIndex];
      return slide ? slide.querySelector('.zoom-container') : null;
    }

    function resetZoom() {
      zoomLevel = 1;
      panX = 0;
      panY = 0;
      slides.forEach(slide => {
        const target = slide.querySelector('.zoom-container');
        if (target) target.style.transform = '';
      });
      if (sliderContainer) sliderContainer.classList.remove('is-zoomed', 'is-gesturing');
    }

    // Where the unzoomed page sits inside the reader frame. Slides centre
    // their page, and offset sizes ignore the current transform.
    function zoomGeometry(target) {
      const frame = sliderContainer.getBoundingClientRect();
      const slide = slides[currentIndex].getBoundingClientRect();
      return {
        frame: frame,
        width: target.offsetWidth,
        height: target.offsetHeight,
        left: (frame.width - target.offsetWidth) / 2,
        top: slide.top - frame.top + (slide.height - target.offsetHeight) / 2
      };
    }

    // Keep the page covering the frame, or centred when it is smaller.
    function clampPan(pan, base, size, frameSize) {
      const scaled = size * zoomLevel;
      if (scaled <= frameSize) return (frameSize - scaled) / 2 - base;
      return Math.min(-base, Math.max(frameSize - scaled - base, pan));
    }

    function applyZoom(target, geo) {
      if (zoomLevel <= 1) {
        resetZoom();
        return;
      }
      panX = clampPan(panX, geo.left, geo.width, geo.frame.width);
      panY = clampPan(panY, geo.top, geo.height, geo.frame.height);
      target.style.transformOrigin = '0 0';
      target.style.transform = `translate(${panX}px, ${panY}px) scale(${zoomLevel})`;
      sliderContainer.classList.add('is-zoomed');
    }

    // Tell the browser how large the page is really shown, so it fetches a
    // bigger file from srcset instead of stretching the small one. The value
    // only ever grows: the larger file is already downloaded.
    function sharpenPage() {
      const slide = slides[currentIndex];
      const img = slide && slide.querySelector('.zoom-container img');
      if (!img || !img.srcset || zoomLevel <= 1) return;

      const shown = Math.ceil(img.offsetWidth * zoomLevel);
      if (shown > (parseInt(img.dataset.zoomWidth, 10) || 0)) {
        img.dataset.zoomWidth = String(shown);
        img.sizes = shown + 'px';
      }
    }

    function reportZoom() {
      sharpenPage();
      emit('sk-epaper:zoom', { page: currentIndex + 1, level: zoomLevel });
    }

    // Zoom while keeping the given screen point still.
    function zoomTo(level, clientX, clientY) {
      const target = zoomTarget();
      if (!target || !sliderContainer) return;

      const geo = zoomGeometry(target);
      const next = Math.min(MAX_ZOOM, Math.max(1, level));
      const x = clientX - geo.frame.left - geo.left;
      const y = clientY - geo.frame.top - geo.top;

      panX = x - (x - panX) * (next / zoomLevel);
      panY = y - (y - panY) * (next / zoomLevel);
      zoomLevel = next;
      applyZoom(target, geo);
    }

    function panBy(dx, dy) {
      const target = zoomTarget();
      if (!target || zoomLevel <= 1) return;
      panX += dx;
      panY += dy;
      applyZoom(target, zoomGeometry(target));
    }

    // Buttons and keys zoom around the middle of what is on screen: a page is
    // often taller than the window.
    function zoomImage(step) {
      if (!sliderContainer) return;
      const frame = sliderContainer.getBoundingClientRect();
      const top = Math.max(frame.top, 0);
      const bottom = Math.min(frame.bottom, window.innerHeight);
      const middle = bottom > top ? (top + bottom) / 2 : (frame.top + frame.bottom) / 2;

      zoomTo(zoomLevel + step, frame.left + frame.width / 2, middle);
      reportZoom();
    }

    function toggleZoomAt(clientX, clientY) {
      zoomTo(zoomLevel > 1 ? 1 : 2.5, clientX, clientY);
      reportZoom();
    }

    window.addEventListener('resize', () => {
      if (zoomLevel > 1) panBy(0, 0);
    });

    function updateDownloadLink() {
      if (!slides[currentIndex] || !downloadBtn) return;
      const slide = slides[currentIndex];
      const img = slide.querySelector('img');
      const downloadUrl = slide.dataset.downloadUrl || slide.dataset.fileUrl || (img && (img.src || img.dataset.src)) || '#';
      downloadBtn.href = downloadUrl;
    }

    if (nextButton) {
      nextButton.addEventListener('click', e => {
        e.preventDefault();
        goTo(currentIndex + 1);
      });
    }

    if (prevButton) {
      prevButton.addEventListener('click', e => {
        e.preventDefault();
        goTo(currentIndex - 1);
      });
    }

    thumbButtons.forEach(btn => {
      btn.addEventListener('click', e => {
        e.preventDefault();
        goTo(parseInt(btn.dataset.index, 10) || 0);
      });
    });

    if (zoomInBtn) {
      zoomInBtn.addEventListener('click', e => {
        e.preventDefault();
        zoomImage(0.5);
      });
    }

    if (zoomOutBtn) {
      zoomOutBtn.addEventListener('click', e => {
        e.preventDefault();
        zoomImage(-0.5);
      });
    }

    /* ----------------------------------------------------------------
       Edition bar: the city list closes like any other menu
    ---------------------------------------------------------------- */

    const cityMenu = wrapper.querySelector('.epaper-bar-cities');

    if (cityMenu) {
      document.addEventListener('click', e => {
        if (cityMenu.open && !cityMenu.contains(e.target)) cityMenu.open = false;
      });

      cityMenu.addEventListener('keydown', e => {
        if (e.key !== 'Escape' || !cityMenu.open) return;
        e.preventDefault();
        e.stopPropagation();
        cityMenu.open = false;
        cityMenu.querySelector('summary').focus();
      });
    }

    /* ----------------------------------------------------------------
       Full screen

       The browser's own full screen where it exists. iPhone browsers do
       not offer it for a page element, so there the reader is laid over
       the whole window instead.
    ---------------------------------------------------------------- */

    const fullscreenBtn = wrapper.querySelector('.sk-epaper-fullscreen');

    if (fullscreenBtn) {
      const request = wrapper.requestFullscreen || wrapper.webkitRequestFullscreen;
      const leave = document.exitFullscreen || document.webkitExitFullscreen;
      const nativeElement = () => document.fullscreenElement || document.webkitFullscreenElement || null;
      const enterLabel = fullscreenBtn.title;
      let bookmark = null; // where the reader was, while it covers the window
      let pageScrollY = 0;

      const setState = on => {
        if (on === wrapper.classList.contains('is-fullscreen')) return;
        resetZoom();
        wrapper.classList.toggle('is-fullscreen', on);
        const label = on ? fullscreenBtn.dataset.exitLabel || enterLabel : enterLabel;
        fullscreenBtn.title = label;
        fullscreenBtn.setAttribute('aria-label', label);
        const icon = fullscreenBtn.querySelector('.dashicons');
        if (icon) {
          icon.classList.toggle('dashicons-editor-expand', !on);
          icon.classList.toggle('dashicons-no-alt', on);
        }
        updateThumbNavState();
        emit('sk-epaper:fullscreen', { page: currentIndex + 1, active: on });
      };

      // Moved to the end of the body: inside the theme's layout a sticky
      // header can cover it, and a transformed parent would shrink it.
      const openOverlay = () => {
        if (bookmark) return;
        pageScrollY = window.pageYOffset;
        bookmark = document.createComment('sk-epaper');
        wrapper.parentNode.insertBefore(bookmark, wrapper);
        document.body.appendChild(wrapper);
        document.documentElement.classList.add('sk-epaper-no-scroll');
        setState(true);
        wrapper.scrollTop = 0;
        fullscreenBtn.focus({ preventScroll: true });
      };

      const closeOverlay = () => {
        if (!bookmark) return;
        bookmark.parentNode.replaceChild(wrapper, bookmark);
        bookmark = null;
        document.documentElement.classList.remove('sk-epaper-no-scroll');
        setState(false);
        window.scrollTo(0, pageScrollY);
        fullscreenBtn.focus({ preventScroll: true });
      };

      const open = () => {
        if (!request) {
          openOverlay();
          return;
        }
        try {
          // Refused, for example inside an iframe: cover the window instead.
          const asked = request.call(wrapper);
          if (asked && asked.catch) asked.catch(openOverlay);
        } catch (err) {
          openOverlay();
        }
      };

      fullscreenBtn.addEventListener('click', e => {
        e.preventDefault();
        if (bookmark) {
          closeOverlay();
        } else if (nativeElement() === wrapper) {
          leave.call(document);
        } else {
          open();
        }
      });

      ['fullscreenchange', 'webkitfullscreenchange'].forEach(name => {
        document.addEventListener(name, () => {
          if (!bookmark) setState(nativeElement() === wrapper);
        });
      });

      document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && bookmark && !e.defaultPrevented) closeOverlay();
      });

      // The reader scrolls by itself here, so a new page starts at its top.
      wrapper.addEventListener('sk-epaper:pagechange', () => {
        if (wrapper.classList.contains('is-fullscreen')) wrapper.scrollTop = 0;
      });
    }

    /* ----------------------------------------------------------------
       Keyboard, scoped to this viewer
    ---------------------------------------------------------------- */

    if (!wrapper.hasAttribute('tabindex')) {
      wrapper.setAttribute('tabindex', '0');
    }

    function isTypingTarget(el) {
      if (!el) return false;
      if (el.isContentEditable) return true;
      return ['INPUT', 'TEXTAREA', 'SELECT'].indexOf(el.tagName) !== -1;
    }

    function isOnlyViewerOnPage() {
      return epaperWrappers.length === 1;
    }

    // + and - zoom, 0 resets, while this reader holds focus.
    wrapper.addEventListener('keydown', e => {
      if (!zoomInBtn || e.ctrlKey || e.metaKey || e.altKey || isTypingTarget(e.target)) return;
      if (e.key === '+' || e.key === '=') {
        zoomImage(0.5);
      } else if (e.key === '-') {
        zoomImage(-0.5);
      } else if (e.key === '0') {
        resetZoom();
        reportZoom();
      } else {
        return;
      }
      e.preventDefault();
    });

    document.addEventListener('keydown', e => {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      if (isTypingTarget(e.target)) return;
      if (e.target && e.target.closest && e.target.closest('.epaper-share-popover')) return;

      // Only react when this viewer holds focus, or when it is the sole viewer.
      const focused = wrapper.contains(document.activeElement);
      if (!focused && !isOnlyViewerOnPage()) return;

      if (numImages < 1) return;
      e.preventDefault();
      goTo(currentIndex + (e.key === 'ArrowRight' ? 1 : -1));
    });

    /* ----------------------------------------------------------------
       Touch and mouse

       One finger turns the page, or moves it when zoomed in. Two fingers
       zoom. With the Zoom Controls setting off only page turning is added
       and the browser's own pinch zoom is left alone.
    ---------------------------------------------------------------- */

    // True when the visitor has already zoomed the whole web page: their
    // fingers must keep controlling that.
    function browserIsZoomed() {
      return !!(window.visualViewport && window.visualViewport.scale > 1.01);
    }

    function isControl(el) {
      return !!(el && el.closest && el.closest('a, button, input, select, textarea'));
    }

    if (sliderContainer) {
      const TAP_SLOP = 10;
      let gesture = null; // swipe | pan | pinch | ignore
      let startX = 0;
      let startY = 0;
      let lastX = 0;
      let lastY = 0;
      let pinchDistance = 0;
      let lastTap = null;

      const spread = t => Math.hypot(t[0].clientX - t[1].clientX, t[0].clientY - t[1].clientY);
      const middleOf = t => ({
        x: (t[0].clientX + t[1].clientX) / 2,
        y: (t[0].clientY + t[1].clientY) / 2
      });

      const beginTouch = (x, y) => {
        startX = lastX = x;
        startY = lastY = y;
      };

      sliderContainer.addEventListener('touchstart', e => {
        if (browserIsZoomed()) {
          gesture = 'ignore';
          return;
        }

        if (e.touches.length === 2 && zoomInBtn) {
          e.preventDefault();
          const mid = middleOf(e.touches);
          gesture = 'pinch';
          pinchDistance = spread(e.touches);
          beginTouch(mid.x, mid.y);
          sliderContainer.classList.add('is-gesturing');
        } else if (e.touches.length === 1) {
          gesture = zoomLevel > 1 ? 'pan' : 'swipe';
          beginTouch(e.touches[0].clientX, e.touches[0].clientY);
        } else {
          gesture = 'ignore';
        }
      }, { passive: false });

      sliderContainer.addEventListener('touchmove', e => {
        if (gesture === 'pinch' && e.touches.length === 2) {
          e.preventDefault();
          const mid = middleOf(e.touches);
          const distance = spread(e.touches);
          if (pinchDistance > 0) zoomTo(zoomLevel * (distance / pinchDistance), mid.x, mid.y);
          panBy(mid.x - lastX, mid.y - lastY);
          sliderContainer.classList.add('is-gesturing');
          pinchDistance = distance;
          lastX = mid.x;
          lastY = mid.y;
          return;
        }

        if (gesture !== 'pan' || e.touches.length !== 1) return;

        const touch = e.touches[0];
        const dx = touch.clientX - lastX;
        const dy = touch.clientY - lastY;

        // A vertical drag that starts at the edge of the zoomed page scrolls
        // the website, so nobody gets stuck inside the reader.
        if (!sliderContainer.classList.contains('is-gesturing')) {
          const before = panY;
          panBy(0, dy);
          const stuck = Math.abs(panY - before) < 0.5;
          panY = before;
          panBy(0, 0);
          if (stuck && Math.abs(dy) > Math.abs(dx)) {
            gesture = 'ignore';
            return;
          }
          sliderContainer.classList.add('is-gesturing');
        }

        e.preventDefault();
        panBy(dx, dy);
        lastX = touch.clientX;
        lastY = touch.clientY;
      }, { passive: false });

      sliderContainer.addEventListener('touchend', e => {
        const finished = gesture;

        if (finished === 'pinch') {
          reportZoom();
          // One finger may still be down: let it carry on moving the page.
          if (e.touches.length === 1 && zoomLevel > 1) {
            gesture = 'pan';
            beginTouch(e.touches[0].clientX, e.touches[0].clientY);
          } else {
            gesture = 'ignore';
            sliderContainer.classList.remove('is-gesturing');
          }
          lastTap = null;
          return;
        }

        if (e.touches.length) return;

        gesture = null;
        sliderContainer.classList.remove('is-gesturing');
        if (finished !== 'swipe' && finished !== 'pan') return;

        const touch = e.changedTouches[0];
        const dx = touch.clientX - startX;
        const dy = touch.clientY - startY;

        if (Math.abs(dx) < TAP_SLOP && Math.abs(dy) < TAP_SLOP) {
          if (!zoomInBtn || isControl(e.target)) return;
          const now = Date.now();
          if (lastTap && now - lastTap.time < 300 &&
            Math.hypot(touch.clientX - lastTap.x, touch.clientY - lastTap.y) < 30) {
            e.preventDefault(); // no synthetic dblclick on top of this
            lastTap = null;
            toggleZoomAt(touch.clientX, touch.clientY);
          } else {
            lastTap = { time: now, x: touch.clientX, y: touch.clientY };
          }
          return;
        }

        lastTap = null;
        // Mostly sideways only, so scrolling past the reader never turns a page.
        if (finished === 'swipe' && Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy)) {
          goTo(currentIndex + (dx < 0 ? 1 : -1));
        }
      }, { passive: false });

      sliderContainer.addEventListener('touchcancel', () => {
        gesture = null;
        lastTap = null;
        sliderContainer.classList.remove('is-gesturing');
      });

      if (zoomInBtn) {
        let dragging = false;
        let dragged = false;

        sliderContainer.addEventListener('mousedown', e => {
          dragged = false;
          if (e.button !== 0 || zoomLevel <= 1 || e.target.closest('.arrow')) return;
          e.preventDefault(); // no native image drag
          wrapper.focus({ preventScroll: true });
          dragging = true;
          beginTouch(e.clientX, e.clientY);
        });

        document.addEventListener('mousemove', e => {
          if (!dragging) return;
          if (!dragged && Math.hypot(e.clientX - startX, e.clientY - startY) < 4) return;
          dragged = true;
          sliderContainer.classList.add('is-gesturing');
          panBy(e.clientX - lastX, e.clientY - lastY);
          lastX = e.clientX;
          lastY = e.clientY;
        });

        document.addEventListener('mouseup', () => {
          if (!dragging) return;
          dragging = false;
          sliderContainer.classList.remove('is-gesturing');
        });

        // Letting go after a drag is not a click on whatever is underneath.
        sliderContainer.addEventListener('click', e => {
          if (!dragged) return;
          dragged = false;
          e.preventDefault();
          e.stopPropagation();
        }, true);

        sliderContainer.addEventListener('dblclick', e => {
          if (isControl(e.target)) return;
          e.preventDefault();
          toggleZoomAt(e.clientX, e.clientY);
        });

        // Trackpad pinch arrives as ctrl + wheel. A plain wheel still scrolls.
        let wheelTimer = null;
        sliderContainer.addEventListener('wheel', e => {
          if (!e.ctrlKey) return;
          e.preventDefault();
          const delta = Math.max(-25, Math.min(25, e.deltaY));
          zoomTo(zoomLevel * Math.exp(-delta * 0.01), e.clientX, e.clientY);
          if (zoomLevel > 1) sliderContainer.classList.add('is-gesturing');
          clearTimeout(wheelTimer);
          wheelTimer = setTimeout(() => {
            sliderContainer.classList.remove('is-gesturing');
            reportZoom();
          }, 150);
        }, { passive: false });
      }
    }

    /* ----------------------------------------------------------------
       Printing
    ---------------------------------------------------------------- */

    // Wait for an image to be decodable before handing it to the printer,
    // otherwise the print dialog can open on blank pages.
    function whenReady(img) {
      if (!img) return Promise.resolve();
      if (img.decode) return img.decode().catch(() => {});
      if (img.complete) return Promise.resolve();
      return new Promise(resolve => {
        img.onload = resolve;
        img.onerror = resolve;
      });
    }

    function openPrintFrame(writeBody, images) {
      const iframe = document.createElement('iframe');
      iframe.style.position = 'fixed';
      iframe.style.width = '0';
      iframe.style.height = '0';
      iframe.style.border = '0';
      document.body.appendChild(iframe);

      const doc = iframe.contentDocument || (iframe.contentWindow && iframe.contentWindow.document);
      if (!doc) {
        iframe.remove();
        return;
      }

      doc.open();
      doc.write(writeBody);
      doc.close();

      let done = false;
      const run = () => {
        if (done) return;
        done = true;
        try {
          iframe.contentWindow.focus();
          iframe.contentWindow.print();
        } catch (err) {
          /* printing blocked - fall through to cleanup */
        }
        // Always detach: previously every print left an iframe behind.
        setTimeout(() => iframe.remove(), 1000);
      };

      Promise.all(Array.from(doc.images || []).map(whenReady)).then(run);
      // Safety net so the iframe is never orphaned if an image never settles.
      setTimeout(run, 8000);
    }

    if (printBtn) {
      printBtn.addEventListener('click', e => {
        e.preventDefault();
        const currentSlide = slides[currentIndex];
        if (!currentSlide) return;

        loadSlide(currentIndex);

        const img = currentSlide.querySelector('img');
        const fileUrl = currentSlide.dataset.fileUrl || (img && img.src);
        if (!fileUrl) return;

        if (!img) {
          window.open(fileUrl, '_blank');
          return;
        }

        whenReady(img).then(() => {
          openPrintFrame(`
            <html>
              <head>
                <title>Print Page</title>
                <style>
                  @page { size: A4 portrait; margin: 0; }
                  html, body { margin: 0; padding: 0; height: 100%; width: 100%; display: flex; justify-content: center; align-items: center; background: white; }
                  img { width: 100%; height: auto; max-height: 100%; object-fit: contain; }
                </style>
              </head>
              <body><img src="${img.currentSrc || img.src}" alt="" /></body>
            </html>
          `);
        });
      });
    }

    if (printAllBtn) {
      printAllBtn.addEventListener('click', e => {
        e.preventDefault();

        // Deferred pages have no src yet - pull them all in first.
        loadAll();

        const imgs = Array.from(slides)
          .map(slide => slide.querySelector('img'))
          .filter(Boolean);

        if (!imgs.length) return;

        Promise.all(imgs.map(whenReady)).then(() => {
          const body = imgs
            .map(img => `<img src="${img.currentSrc || img.src}" alt="" />`)
            .join('');

          openPrintFrame(`
            <html>
              <head>
                <title>Print All Pages</title>
                <style>
                  @media print {
                    @page { size: A4; margin: 0; }
                    body { margin: 0; text-align: center; }
                    img { page-break-after: always; max-width: 100%; max-height: 100vh; }
                  }
                </style>
              </head>
              <body>${body}</body>
            </html>
          `);
        });
      });
    }

    /* ----------------------------------------------------------------
       Start
    ---------------------------------------------------------------- */

    function start() {
      if (started) return;
      started = true;
      lastReportedIndex = currentIndex;
      updateSlider();
      reportView(wrapper);

      // Small API for add-ons: wrapper.skEpaper.goTo(3) opens page 3.
      const api = {
        goTo: function (page) { goTo(parseInt(page, 10) - 1); },
        next: function () { goTo(currentIndex + 1); },
        prev: function () { goTo(currentIndex - 1); },
        getPage: function () { return currentIndex + 1; },
        getTotal: function () { return numImages; }
      };
      wrapper.skEpaper = api;
      emit('sk-epaper:ready', { page: currentIndex + 1, api: api });
    }

    // Embedded viewers can sit far below the fold; hold off until they are
    // actually approaching the viewport.
    if (wrapper.dataset.lazy === '1' && 'IntersectionObserver' in window) {
      const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            obs.disconnect();
            start();
          }
        });
      }, { rootMargin: '300px' });

      observer.observe(wrapper);

      // Never leave the reader empty if the observer never fires.
      setTimeout(start, 3000);
    } else {
      start();
    }
  });
});
