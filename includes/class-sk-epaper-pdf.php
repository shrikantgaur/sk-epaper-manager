<?php
/**
 * Page count of an uploaded PDF, and the warning built on it.
 *
 * An edition treats every file as one page, so a 16 page PDF silently becomes
 * a one page edition. The edit screen uses this to say so.
 *
 * The count is read straight from the file: its index (xref) leads to the page
 * tree, which stores the total. Only those few kilobytes are read, so a 100 MB
 * newspaper costs no more than a leaflet and neither Imagick nor Ghostscript
 * is needed. Anything unusual returns 0, "unknown", and no warning is shown.
 *
 * @package SK_ePaper_Manager
 * @since   2.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * PDF page counts for the edit screen.
 */
class SK_EPaper_PDF {

    const META_KEY    = '_sk_epaper_pdf_pages';
    const ACTION      = 'sk_epaper_pdf_pages';
    const HIDE_ACTION = 'sk_epaper_hide_pdf_pro';
    const HIDE_META   = 'sk_epaper_hide_pdf_pro';
    const MAX_ENTRIES = 500000;
    const MAX_STREAM  = 8388608; // 8 MB, for one index or object stream.

    /**
     * Open file handle.
     *
     * @var resource
     */
    protected $handle;

    /**
     * Bytes before "%PDF". Offsets in the file count from there.
     *
     * @var int
     */
    protected $shift = 0;

    /**
     * Object number => array( type, offset or container object ).
     *
     * @var array
     */
    protected $objects = array();

    /**
     * Catalog object number.
     *
     * @var int
     */
    protected $root = 0;

    // --- Attachments ---

    /**
     * Pages in a PDF attachment, remembered until the file changes.
     *
     * @param int $attachment_id Attachment ID.
     * @return int 0 when it is not a PDF or cannot be told reliably.
     */
    public static function get_attachment_pages( $attachment_id ) {
        if ( 'application/pdf' !== get_post_mime_type( $attachment_id ) ) {
            return 0;
        }

        $file = get_attached_file( $attachment_id );

        if ( ! $file || ! is_file( $file ) || ! is_readable( $file ) ) {
            return 0;
        }

        $stamp  = filesize( $file ) . '-' . filemtime( $file );
        $stored = explode( ':', (string) get_post_meta( $attachment_id, self::META_KEY, true ) );

        if ( 2 === count( $stored ) && $stamp === $stored[1] ) {
            return absint( $stored[0] );
        }

        $pages = self::count_pages( $file );
        update_post_meta( $attachment_id, self::META_KEY, $pages . ':' . $stamp );

        return $pages;
    }

    /**
     * AJAX: page counts for files just added to an edition.
     *
     * @return void
     */
    public static function ajax_pages() {
        check_ajax_referer( self::ACTION, 'nonce' );

        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( null, 403 );
        }

        $ids   = isset( $_POST['ids'] ) ? wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) : array();
        $pages = array();

        foreach ( array_slice( $ids, 0, 200 ) as $id ) {
            if ( 'attachment' === get_post_type( $id ) && current_user_can( 'read_post', $id ) ) {
                $pages[ $id ] = self::get_attachment_pages( $id );
            }
        }

        wp_send_json_success( (object) $pages );
    }

    /**
     * AJAX: this user does not want the line about Pro.
     *
     * @return void
     */
    public static function ajax_hide_pro() {
        check_ajax_referer( self::ACTION, 'nonce' );

        if ( ! current_user_can( 'upload_files' ) ) {
            wp_send_json_error( null, 403 );
        }

        update_user_meta( get_current_user_id(), self::HIDE_META, 1 );
        wp_send_json_success();
    }

    /**
     * Whether a line about Pro may be shown on the edit screen.
     *
     * @return bool
     */
    public static function shows_pro_line() {
        $show = current_user_can( 'manage_options' )
            && ! defined( 'SKEP_VERSION' )
            && ! get_user_meta( get_current_user_id(), self::HIDE_META, true );

        /**
         * Filter whether the edit screen mentions Pro: in the multi-page PDF
         * warning and, since 2.4.0, under a large edition.
         *
         * @since 2.3.0
         *
         * @param bool $show Default decision.
         */
        return (bool) apply_filters( 'sk_epaper_show_pro_line', $show );
    }

    /**
     * The warning under the page list. Hidden until epaper-admin.js finds a
     * PDF with more than one page and fills in the list.
     *
     * @return void
     */
    public static function render_warning() {
        $guide = admin_url( 'edit.php?post_type=epaper&page=sk-epaper-guide#sk-epaper-pdf' );
        ?>
        <div class="sk-pdf-warning" id="sk-pdf-warning" role="status" data-nonce="<?php echo esc_attr( wp_create_nonce( self::ACTION ) ); ?>" hidden>
            <p><strong><?php esc_html_e( 'A PDF with several pages counts as one page of the edition.', 'sk-epaper-manager' ); ?></strong></p>
            <ul class="sk-pdf-warning-files"></ul>
            <p>
                <?php
                if ( 'image' === SK_EPaper_Renderer::get_pdf_mode() ) {
                    esc_html_e( 'Readers will see only its first page.', 'sk-epaper-manager' );
                } else {
                    esc_html_e( 'Readers will scroll the whole PDF inside one page, without page thumbnails or page links.', 'sk-epaper-manager' );
                }
                ?>
                <strong><?php esc_html_e( 'To fix it:', 'sk-epaper-manager' ); ?></strong>
                <?php esc_html_e( 'save the PDF as one JPG image per page and add all the images together.', 'sk-epaper-manager' ); ?>
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                    <a href="<?php echo esc_url( $guide ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Show me how', 'sk-epaper-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sk-epaper-manager' ); ?></span></a>
                <?php endif; ?>
            </p>
            <?php if ( self::shows_pro_line() ) : ?>
                <p class="sk-pdf-warning-pro sk-pro-line">
                    <?php esc_html_e( 'Planned for Pro: splitting the PDF into pages for you.', 'sk-epaper-manager' ); ?>
                    <a href="<?php echo esc_url( SK_EPaper_Feedback::get_url( 'early_access' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Join Early Access', 'sk-epaper-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sk-epaper-manager' ); ?></span></a>
                    <button type="button" class="button-link sk-pro-line-hide"><?php esc_html_e( 'Hide this line', 'sk-epaper-manager' ); ?></button>
                </p>
            <?php endif; ?>
        </div>
        <?php
    }

    // --- Reading the file ---

    /**
     * Number of pages in a PDF file.
     *
     * @param string $file Local path.
     * @return int 0 when unknown.
     */
    public static function count_pages( $file ) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- needs seeking; WP_Filesystem reads whole files.
        $handle = fopen( $file, 'rb' );

        if ( ! $handle ) {
            return 0;
        }

        $reader         = new self();
        $reader->handle = $handle;
        $pages          = $reader->read_count( (int) filesize( $file ) );

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        fclose( $handle );

        return $pages;
    }

    /**
     * Follow index, catalog and page tree to the total.
     *
     * @param int $size File size.
     * @return int
     */
    protected function read_count( $size ) {
        $this->shift = 0;
        $start       = strpos( $this->read( 0, 1024 ), '%PDF-' );

        if ( false === $start ) {
            return 0;
        }

        $this->shift = $start;
        $tail_from   = max( 0, $size - $start - 2048 );

        if ( ! preg_match_all( '/startxref\s+(\d+)/', $this->read( $tail_from, 2048 ), $found ) ) {
            return 0;
        }

        if ( ! $this->load_index( (int) end( $found[1] ) ) || ! $this->root ) {
            return 0;
        }

        $catalog = $this->get_object( $this->root );

        if ( ! preg_match( '/\/Pages\s+(\d+)\s+\d+\s+R/', $catalog, $match ) ) {
            return 0;
        }

        $tree = $this->get_object( (int) $match[1] );

        if ( ! preg_match( '/\/Type\s*\/Pages\b/', $tree ) || ! preg_match( '/\/Count\s+(\d{1,5})(?!\d|\s+\d+\s+R)/', $tree, $match ) ) {
            return 0;
        }

        return (int) $match[1];
    }

    /**
     * Read bytes at a PDF offset.
     *
     * @param int $offset Offset from "%PDF".
     * @param int $length Bytes wanted.
     * @return string
     */
    protected function read( $offset, $length ) {
        if ( $offset < 0 || $length < 1 || 0 !== fseek( $this->handle, $offset + $this->shift ) ) {
            return '';
        }

        return (string) stream_get_contents( $this->handle, $length );
    }

    /**
     * Load the index and every older one it points back to. Newest first, so
     * the first entry seen for an object is the current one.
     *
     * @param int $offset Offset of the newest index.
     * @return bool
     */
    protected function load_index( $offset ) {
        $queue = array( $offset );
        $seen  = array();

        while ( $queue ) {
            $at = array_shift( $queue );

            if ( isset( $seen[ $at ] ) ) {
                continue;
            }

            if ( count( $seen ) > 200 ) {
                return false;
            }

            $seen[ $at ] = true;
            $dictionary  = preg_match( '/^\s*xref\b/', $this->read( $at, 32 ) ) ? $this->load_table( $at ) : $this->load_stream( $at );

            if ( '' === $dictionary ) {
                return false;
            }

            if ( ! $this->root && preg_match( '/\/Root\s+(\d+)\s+\d+\s+R/', $dictionary, $match ) ) {
                $this->root = (int) $match[1];
            }

            foreach ( array( 'XRefStm', 'Prev' ) as $key ) {
                if ( preg_match( '/\/' . $key . '\s+(\d+)/', $dictionary, $match ) ) {
                    $queue[] = (int) $match[1];
                }
            }
        }

        return true;
    }

    /**
     * Classic "xref" table.
     *
     * @param int $offset Offset of the table.
     * @return string Trailer dictionary, '' on failure.
     */
    protected function load_table( $offset ) {
        fseek( $this->handle, $offset + $this->shift );
        fgets( $this->handle, 64 ); // The word "xref".

        while ( ! feof( $this->handle ) ) {
            $line = trim( (string) fgets( $this->handle, 1024 ) );

            if ( '' === $line ) {
                continue;
            }

            if ( 0 === strpos( $line, 'trailer' ) ) {
                $trailer = $line . "\n" . stream_get_contents( $this->handle, 4096 );
                $end     = strpos( $trailer, 'startxref' );

                return false === $end ? $trailer : substr( $trailer, 0, $end );
            }

            if ( ! preg_match( '/^(\d+)\s+(\d+)$/', $line, $match ) ) {
                return '';
            }

            $first = (int) $match[1];
            $count = (int) $match[2];

            if ( $count > self::MAX_ENTRIES ) {
                return '';
            }

            for ( $i = 0; $i < $count; $i++ ) {
                $entry = (string) fgets( $this->handle, 64 );

                if ( ! preg_match( '/^\s*(\d{10}) \d{5} ([nf])/', $entry, $match ) ) {
                    return '';
                }

                if ( ! isset( $this->objects[ $first + $i ] ) ) {
                    $this->objects[ $first + $i ] = array( 'n' === $match[2] ? 1 : 0, (int) $match[1] );
                }
            }
        }

        return '';
    }

    /**
     * Compressed index (PDF 1.5 and newer).
     *
     * @param int $offset Offset of the stream object.
     * @return string Its dictionary, '' on failure.
     */
    protected function load_stream( $offset ) {
        list( $dictionary, $data ) = $this->read_stream( $offset );

        if ( '' === $data || ! preg_match( '/\/Type\s*\/XRef\b/', $dictionary ) || ! preg_match( '/\/W\s*\[\s*(\d)\s+(\d)\s+(\d)\s*\]/', $dictionary, $w ) ) {
            return '';
        }

        $row  = $w[1] + $w[2] + $w[3];
        $data = $this->undo_predictor( $data, $dictionary, $row );

        if ( preg_match( '/\/Index\s*\[([\d\s]+)\]/', $dictionary, $match ) ) {
            $index = array_map( 'intval', preg_split( '/\s+/', trim( $match[1] ) ) );
        } elseif ( preg_match( '/\/Size\s+(\d+)/', $dictionary, $match ) ) {
            $index = array( 0, (int) $match[1] );
        } else {
            return '';
        }

        $at     = 0;
        $length = strlen( $data );

        foreach ( array_chunk( $index, 2 ) as $range ) {
            if ( 2 !== count( $range ) ) {
                break;
            }

            for ( $i = 0; $i < $range[1] && $row > 0 && $at + $row <= $length; $i++, $at += $row ) {
                $type   = $w[1] ? self::to_int( substr( $data, $at, $w[1] ) ) : 1;
                $second = self::to_int( substr( $data, $at + $w[1], $w[2] ) );

                if ( ! isset( $this->objects[ $range[0] + $i ] ) ) {
                    $this->objects[ $range[0] + $i ] = array( $type, $second );
                }
            }
        }

        return $dictionary;
    }

    /**
     * Dictionary and decoded data of a stream object.
     *
     * @param int $offset Offset of the object.
     * @return array Dictionary, data. Data is '' when it cannot be decoded.
     */
    protected function read_stream( $offset ) {
        $head  = $this->read( $offset, 8192 );
        $start = strpos( $head, 'stream' );

        if ( ! preg_match( '/^\s*\d+\s+\d+\s+obj\b/', $head ) || false === $start ) {
            return array( '', '' );
        }

        $dictionary = substr( $head, 0, $start );
        $body       = $start + 6;
        $body      += "\r\n" === substr( $head, $body, 2 ) ? 2 : 1;

        if ( ! preg_match( '/\/Length\s+(\d+)(\s+\d+\s+R)?/', $dictionary, $match ) ) {
            return array( $dictionary, '' );
        }

        $length = (int) $match[1];

        // The length may be stored as an object of its own.
        if ( ! empty( $match[2] ) ) {
            $length = preg_match( '/obj\s+(\d+)/', $this->get_object( $length ), $match ) ? (int) $match[1] : 0;
        }

        if ( $length < 1 || $length > self::MAX_STREAM ) {
            return array( $dictionary, '' );
        }

        $data = $this->read( $offset + $body, $length );

        if ( preg_match( '/\/Filter\b/', $dictionary ) ) {
            if ( ! preg_match( '/\/Filter\s*\[?\s*\/FlateDecode\s*\]?\s*(\/(?!\w*Decode)|>>)/', $dictionary ) || ! function_exists( 'gzuncompress' ) ) {
                return array( $dictionary, '' );
            }

            // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- damaged or encrypted data only means "unknown".
            $data = (string) @gzuncompress( $data, self::MAX_STREAM * 4 );
        }

        return array( $dictionary, $data );
    }

    /**
     * Undo the PNG row filters usually applied to a compressed index.
     *
     * @param string $data       Decoded stream.
     * @param string $dictionary Stream dictionary.
     * @param int    $row        Bytes per row.
     * @return string
     */
    protected function undo_predictor( $data, $dictionary, $row ) {
        if ( ! preg_match( '/\/Predictor\s+(\d+)/', $dictionary, $match ) || (int) $match[1] < 10 ) {
            return $data;
        }

        $out      = '';
        $previous = array_fill( 0, $row, 0 );
        $total    = strlen( $data );

        for ( $at = 0; $at + $row < $total; $at += $row + 1 ) {
            $filter  = ord( $data[ $at ] );
            $current = array_values( unpack( 'C*', substr( $data, $at + 1, $row ) ) );

            // Indexes use one byte per sample, so "left" is the byte before.
            for ( $i = 0; $i < $row; $i++ ) {
                $left    = $i ? $current[ $i - 1 ] : 0;
                $up      = $previous[ $i ];
                $up_left = $i ? $previous[ $i - 1 ] : 0;
                $add     = 0;

                if ( 1 === $filter ) {
                    $add = $left;
                } elseif ( 2 === $filter ) {
                    $add = $up;
                } elseif ( 3 === $filter ) {
                    $add = ( $left + $up ) >> 1;
                } elseif ( 4 === $filter ) {
                    $guess = $left + $up - $up_left;
                    $a     = abs( $guess - $left );
                    $b     = abs( $guess - $up );
                    $c     = abs( $guess - $up_left );
                    $add   = $a <= $b && $a <= $c ? $left : ( $b <= $c ? $up : $up_left );
                }

                $current[ $i ] = ( $current[ $i ] + $add ) & 255;
            }

            $out     .= pack( 'C*', ...$current );
            $previous = $current;
        }

        return $out;
    }

    /**
     * Big-endian bytes to a number.
     *
     * @param string $bytes Raw bytes.
     * @return int
     */
    protected static function to_int( $bytes ) {
        $value  = 0;
        $length = strlen( $bytes );

        for ( $i = 0; $i < $length; $i++ ) {
            $value = ( $value << 8 ) | ord( $bytes[ $i ] );
        }

        return $value;
    }

    /**
     * Text of one object, wherever it is stored.
     *
     * @param int $number Object number.
     * @return string '' when missing.
     */
    protected function get_object( $number ) {
        if ( ! isset( $this->objects[ $number ] ) ) {
            return '';
        }

        list( $type, $where ) = $this->objects[ $number ];

        if ( 1 === $type ) {
            $text = $this->read( $where, 131072 );

            if ( ! preg_match( '/^\s*' . $number . '\s+\d+\s+obj\b/', $text ) ) {
                return '';
            }

            $end = strpos( $text, 'endobj' );

            return false === $end ? $text : substr( $text, 0, $end );
        }

        // Packed with others inside an object stream, itself never packed.
        if ( 2 !== $type || ! isset( $this->objects[ $where ] ) || 1 !== $this->objects[ $where ][0] ) {
            return '';
        }

        list( $dictionary, $data ) = $this->read_stream( $this->objects[ $where ][1] );

        if ( '' === $data || ! preg_match( '/\/First\s+(\d+)/', $dictionary, $match ) ) {
            return '';
        }

        $first  = (int) $match[1];
        $header = preg_split( '/\s+/', trim( substr( $data, 0, $first ) ) );
        $count  = count( $header );

        for ( $i = 0; $i + 1 < $count; $i += 2 ) {
            if ( (int) $header[ $i ] === $number ) {
                $from = $first + (int) $header[ $i + 1 ];
                $to   = isset( $header[ $i + 3 ] ) ? $first + (int) $header[ $i + 3 ] : strlen( $data );

                return $to > $from ? substr( $data, $from, $to - $from ) : '';
            }
        }

        return '';
    }
}
