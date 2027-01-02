<?php
/**
 * Connect AI page: what the site needs, the switch, and steps per AI app.
 *
 * @package SK_ePaper_Manager
 * @since   2.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$sk_checks = SK_EPaper_Abilities::get_checks();
$sk_ready  = ! in_array( false, wp_list_pluck( $sk_checks, 'ok' ), true );
$sk_url    = SK_EPaper_Abilities::get_server_url();
$sk_site   = home_url();
$sk_made   = SK_EPaper_Abilities::get_made();

// Shown to be copied; the two values in capitals are for the user to replace.
$sk_config = wp_json_encode(
    array(
        'mcpServers' => array(
            'my-epaper-site' => array(
                'command' => 'npx',
                'args'    => array( '-y', '@automattic/mcp-wordpress-remote@latest' ),
                'env'     => array(
                    'WP_API_URL'      => $sk_url,
                    'WP_API_USERNAME' => 'USERNAME',
                    'WP_API_PASSWORD' => 'APPLICATION PASSWORD',
                ),
            ),
        ),
    ),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
);
?>

<div class="wrap sk-epaper-admin-wrap">
    <div class="sk-admin-header-flex">
        <div>
            <h1 class="wp-heading-inline"><?php esc_html_e( 'Connect AI', 'sk-epaper-manager' ); ?></h1>
            <p class="description">
                <?php esc_html_e( 'Ask Claude or another AI app to make draft editions from the pages you uploaded. You check each draft and publish it yourself.', 'sk-epaper-manager' ); ?>
            </p>
        </div>
    </div>

    <?php settings_errors(); ?>

    <div class="sk-shortcode-card" style="margin-top: 20px;">
        <div class="sk-card-header"><h2><?php esc_html_e( '1. What your site needs', 'sk-epaper-manager' ); ?></h2></div>
        <div class="sk-card-body">
            <ul>
                <?php foreach ( $sk_checks as $sk_check ) : ?>
                    <li>
                        <span class="dashicons <?php echo $sk_check['ok'] ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>" style="color: <?php echo $sk_check['ok'] ? '#008a20' : '#b32d2e'; ?>;" aria-hidden="true"></span>
                        <strong><?php echo esc_html( $sk_check['label'] ); ?></strong>
                        <span class="screen-reader-text"><?php echo $sk_check['ok'] ? esc_html__( '(done)', 'sk-epaper-manager' ) : esc_html__( '(missing)', 'sk-epaper-manager' ); ?></span>
                        <?php if ( ! $sk_check['ok'] ) : ?>
                            <br><?php echo esc_html( $sk_check['help'] ); ?>
                            <?php if ( $sk_check['url'] ) : ?>
                                <a href="<?php echo esc_url( $sk_check['url'] ); ?>"><?php echo esc_html( $sk_check['link'] ); ?></a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

            <form method="post" action="options.php">
                <?php settings_fields( SK_EPaper_Abilities::GROUP ); ?>
                <input type="hidden" name="sk_epaper_ai_access" value="0">
                <label>
                    <input type="checkbox" name="sk_epaper_ai_access" value="1" <?php checked( SK_EPaper_Abilities::is_enabled() ); ?>>
                    <?php esc_html_e( 'Let AI apps I connect use SK ePaper', 'sk-epaper-manager' ); ?>
                </label>
                <p class="description">
                    <?php esc_html_e( 'They can list editions, read uploaded pages, make drafts, correct drafts and read total views. SK ePaper gives them no way to publish or delete an edition, or to change a published one. A Contributor sees only the drafts it made itself, so drafts you start yourself stay yours to edit.', 'sk-epaper-manager' ); ?>
                </p>
                <p class="description">
                    <?php esc_html_e( 'When you ask the app about your ePaper, it receives the page pictures and edition details it needs, and the company behind the app handles them under its own privacy policy. Nothing is sent while this is off.', 'sk-epaper-manager' ); ?>
                </p>
                <?php submit_button( __( 'Save', 'sk-epaper-manager' ), 'primary', 'submit', false ); ?>
            </form>
        </div>
    </div>

    <?php if ( $sk_ready ) : ?>
        <div class="sk-shortcode-card" style="margin-top: 20px;">
            <div class="sk-card-header"><h2><?php esc_html_e( '2. Make a user for the AI', 'sk-epaper-manager' ); ?></h2></div>
            <div class="sk-card-body">
                <ol>
                    <li>
                        <?php esc_html_e( 'Add a new user with the role Contributor. A Contributor can write drafts but cannot publish.', 'sk-epaper-manager' ); ?>
                        <a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add a user', 'sk-epaper-manager' ); ?></a>
                    </li>
                    <li><?php esc_html_e( 'Open that user, go to Application Passwords, type a name such as "Claude" and add it. Copy the password: it is shown once.', 'sk-epaper-manager' ); ?></li>
                </ol>
                <p><?php esc_html_e( 'An Application Password has 24 letters and numbers. The password you log in to wp-admin with does not work in an AI app.', 'sk-epaper-manager' ); ?></p>
                <p>
                    <strong><?php esc_html_e( 'Do not use your own administrator account.', 'sk-epaper-manager' ); ?></strong>
                    <?php esc_html_e( 'The password gives the AI app everything that user may do on the site, not only ePapers. To disconnect an app, revoke its password there.', 'sk-epaper-manager' ); ?>
                </p>
            </div>
        </div>

        <div class="sk-shortcode-card" style="margin-top: 20px;">
            <div class="sk-card-header"><h2><?php esc_html_e( '3. Connect your AI app', 'sk-epaper-manager' ); ?></h2></div>
            <div class="sk-card-body">
                <h3><?php esc_html_e( 'Claude on your computer', 'sk-epaper-manager' ); ?></h3>
                <p><?php esc_html_e( 'You need the Claude app for Mac or Windows. Nothing else has to be installed.', 'sk-epaper-manager' ); ?></p>
                <ol>
                    <li>
                        <?php esc_html_e( 'Download the SK ePaper Manager extension for Claude.', 'sk-epaper-manager' ); ?>
                        <p><a class="button button-primary" href="<?php echo esc_url( SK_EPaper_Abilities::EXTENSION_URL ); ?>"><?php esc_html_e( 'Download the extension', 'sk-epaper-manager' ); ?></a></p>
                    </li>
                    <li><?php esc_html_e( 'Double-click the downloaded file. Claude opens and asks to install it.', 'sk-epaper-manager' ); ?></li>
                    <li>
                        <?php esc_html_e( 'Fill in the three boxes: the site address below, the username of the AI user, and its Application Password.', 'sk-epaper-manager' ); ?>
                        <p>
                            <code id="sk-ai-site"><?php echo esc_html( $sk_site ); ?></code>
                            <button type="button" class="button sk-copy-btn" data-target="#sk-ai-site" data-copies="link"><?php esc_html_e( 'Copy', 'sk-epaper-manager' ); ?></button>
                        </p>
                    </li>
                    <li><?php esc_html_e( 'In the Claude app, open the SK ePaper Manager extension and check that its switch is on.', 'sk-epaper-manager' ); ?></li>
                    <li><?php esc_html_e( 'Quit Claude and open it again.', 'sk-epaper-manager' ); ?></li>
                </ol>
                <p>
                    <strong><?php esc_html_e( 'Does Claude find no ePaper tools, or say "401" or "not allowed"?', 'sk-epaper-manager' ); ?></strong>
                    <?php esc_html_e( 'Then the username or the Application Password is wrong, or the password was revoked. Make a new Application Password for the AI user, enter it in the settings of the extension, and open Claude again.', 'sk-epaper-manager' ); ?>
                </p>

                <h3><?php esc_html_e( 'claude.ai and ChatGPT in the browser', 'sk-epaper-manager' ); ?></h3>
                <p><?php esc_html_e( 'These ask you to sign in with OAuth, which WordPress does not have on its own. They need one more plugin that adds an OAuth sign-in for MCP Adapter; it gives you the link to paste. They also cannot reach a site that runs only on your own computer.', 'sk-epaper-manager' ); ?></p>

                <h3><?php esc_html_e( 'Other apps', 'sk-epaper-manager' ); ?></h3>
                <p><?php esc_html_e( 'The address of your site for apps that support MCP:', 'sk-epaper-manager' ); ?></p>
                <p>
                    <code id="sk-ai-url"><?php echo esc_html( $sk_url ); ?></code>
                    <button type="button" class="button sk-copy-btn" data-target="#sk-ai-url" data-copies="link"><?php esc_html_e( 'Copy', 'sk-epaper-manager' ); ?></button>
                </p>
                <details>
                    <summary><?php esc_html_e( 'Settings for apps that use a configuration file', 'sk-epaper-manager' ); ?></summary>
                    <p><?php esc_html_e( 'These need Node.js on your computer. Replace USERNAME and APPLICATION PASSWORD.', 'sk-epaper-manager' ); ?></p>
                    <pre id="sk-ai-config" style="overflow: auto; padding: 12px; background: #f6f7f7; border: 1px solid #dcdcde;"><?php echo esc_html( $sk_config ); ?></pre>
                    <p><button type="button" class="button sk-copy-btn" data-target="#sk-ai-config" data-copies="text"><?php esc_html_e( 'Copy', 'sk-epaper-manager' ); ?></button></p>
                </details>
            </div>
        </div>

        <div class="sk-shortcode-card" style="margin-top: 20px;">
            <div class="sk-card-header"><h2><?php esc_html_e( '4. Try it', 'sk-epaper-manager' ); ?></h2></div>
            <div class="sk-card-body">
                <p><?php esc_html_e( 'Upload the page images to the Media Library with clear names, such as jaipur-01.jpg and jaipur-02.jpg. Then ask:', 'sk-epaper-manager' ); ?></p>
                <p><code><?php esc_html_e( 'Make a draft of today\'s Jaipur ePaper from the pages I uploaded, and add the headlines.', 'sk-epaper-manager' ); ?></code></p>
                <p><?php esc_html_e( 'Open the draft and check the date, city, page order and headlines. AI can misread small print. Then publish it.', 'sk-epaper-manager' ); ?></p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ( $sk_ready || $sk_made['count'] ) : ?>
        <div class="sk-shortcode-card" style="margin-top: 20px;">
            <div class="sk-card-header"><h2><?php esc_html_e( 'AI on this site', 'sk-epaper-manager' ); ?></h2></div>
            <div class="sk-card-body">
                <p>
                    <?php
                    if ( $sk_made['count'] ) {
                        echo esc_html(
                            sprintf(
                                /* translators: 1: number of editions, 2: time, such as "2 days". */
                                _n( '%1$s edition made with AI so far, the last one %2$s ago.', '%1$s editions made with AI so far, the last one %2$s ago.', $sk_made['count'], 'sk-epaper-manager' ),
                                number_format_i18n( $sk_made['count'] ),
                                human_time_diff( $sk_made['last'] )
                            )
                        );
                    } else {
                        esc_html_e( 'No edition made with AI yet.', 'sk-epaper-manager' );
                    }
                    ?>
                </p>
                <p class="description"><?php esc_html_e( 'They are marked "Made with AI" in your list of ePapers. Only you see this; readers do not, and it is not sent anywhere.', 'sk-epaper-manager' ); ?></p>
                <p>
                    <a class="button" href="<?php echo esc_url( SK_EPaper_Feedback::get_url( 'feature_request' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'How is the AI working for you? Tell us', 'sk-epaper-manager' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sk-epaper-manager' ); ?></span></a>
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>
