<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Mail_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'register'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('wp_ajax_ogd_mail_log', array(__CLASS__, 'ajax_log'));
        add_action('admin_post_ogd_mail_test', array(__CLASS__, 'handle_test'));
        add_action('admin_post_ogd_mail_clear_log', array(__CLASS__, 'handle_clear_log'));
    }

    public static function menu()
    {
        add_menu_page(
            __('OGD Mail', 'ogd-mail'),
            __('OGD Mail', 'ogd-mail'),
            'manage_options',
            'ogd-mail',
            array(__CLASS__, 'settings_page'),
            'dashicons-email-alt'
        );
        add_submenu_page(
            'ogd-mail',
            __('Email Log', 'ogd-mail'),
            __('Email Log', 'ogd-mail'),
            'manage_options',
            'ogd-mail-log',
            array(__CLASS__, 'log_page')
        );
    }

    public static function register()
    {
        register_setting('ogd_mail_settings_group', 'ogd_mail_settings', array(__CLASS__, 'sanitize'));
    }

    public static function sanitize($input)
    {
        if (!is_array($input)) {
            $input = array();
        }
        $encryption = isset($input['encryption']) ? sanitize_text_field($input['encryption']) : 'ssl';
        if (!in_array($encryption, array('none', 'ssl', 'tls'), true)) {
            add_settings_error('ogd_mail_settings', 'ogd_mail_invalid_encryption', __('Encryption must be None, SSL or TLS. The setting was reset to SSL.', 'ogd-mail'), 'error');
            $encryption = 'ssl';
        }
        $port = isset($input['smtp_port']) ? max(1, absint($input['smtp_port'])) : 465;
        if (isset($input['smtp_port']) && absint($input['smtp_port']) < 1) {
            add_settings_error('ogd_mail_settings', 'ogd_mail_invalid_port', __('SMTP port must be at least 1. The port was set to 1.', 'ogd-mail'), 'error');
        }
        $from_email = isset($input['from_email']) ? sanitize_email($input['from_email']) : '';
        if (!empty($input['from_email']) && $from_email === '') {
            add_settings_error('ogd_mail_settings', 'ogd_mail_invalid_from_email', __('The From email address is not a valid email address. It was left empty.', 'ogd-mail'), 'error');
        }
        return array(
            'smtp_host' => isset($input['smtp_host']) ? sanitize_text_field($input['smtp_host']) : '',
            'smtp_port' => $port,
            'encryption' => $encryption,
            'auth' => !empty($input['auth']) ? 1 : 0,
            'username' => isset($input['username']) ? sanitize_text_field($input['username']) : '',
            'password' => isset($input['password']) ? $input['password'] : '',
            'from_email' => $from_email,
            'from_name' => isset($input['from_name']) ? sanitize_text_field($input['from_name']) : '',
        );
    }

    public static function handle_test()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'ogd-mail'));
        }
        check_admin_referer('ogd_mail_test');
        $posted_to = isset($_POST['test_email']) ? wp_unslash($_POST['test_email']) : '';
        $to = sanitize_email($posted_to);
        if ($posted_to !== '' && !$to) {
            wp_safe_redirect(add_query_arg(array('page' => 'ogd-mail', 'ogd_mail_test' => 'invalid'), admin_url('admin.php')));
            exit;
        }
        if (!$to) {
            $to = get_option('admin_email');
        }
        if (!$to) {
            wp_safe_redirect(add_query_arg(array('page' => 'ogd-mail', 'ogd_mail_test' => 'missing'), admin_url('admin.php')));
            exit;
        }
        $subject = __('OGD Mail test message', 'ogd-mail');
        $body = __('Hello,

This is a test message sent by OGD Mail from your WordPress site. If you are reading it, your SMTP settings are working and outgoing mail is being delivered.

Site: ', 'ogd-mail') . home_url('/');
        $sent = wp_mail($to, $subject, $body);
        $result = $sent ? 'sent' : 'failed';
        wp_safe_redirect(add_query_arg(array('page' => 'ogd-mail', 'ogd_mail_test' => $result), admin_url('admin.php')));
        exit;
    }

    public static function handle_clear_log()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'ogd-mail'));
        }
        check_admin_referer('ogd_mail_clear_log');
        $cleared = OGD_Mail_Logger::clear();
        $result = $cleared === false ? 'failed' : '1';
        wp_safe_redirect(add_query_arg(array('page' => 'ogd-mail-log', 'ogd_mail_cleared' => $result), admin_url('admin.php')));
        exit;
    }

    public static function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = ogd_mail_settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('OGD Mail', 'ogd-mail'); ?></h1>
            <p><?php esc_html_e('Route every email your site sends through your own SMTP server, with the sender details you choose.', 'ogd-mail'); ?></p>
            <?php settings_errors(); ?>
            <?php if (isset($_GET['ogd_mail_test']) && $_GET['ogd_mail_test'] === 'sent') : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Test email sent. Check the inbox and the Email Log to see the recorded message.', 'ogd-mail'); ?></p></div>
            <?php elseif (isset($_GET['ogd_mail_test']) && $_GET['ogd_mail_test'] === 'failed') : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The test email could not be sent. Check your SMTP details and try again; the Email Log holds the failure details.', 'ogd-mail'); ?></p></div>
            <?php elseif (isset($_GET['ogd_mail_test']) && $_GET['ogd_mail_test'] === 'invalid') : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The test email address is not a valid email address. No test email was sent.', 'ogd-mail'); ?></p></div>
            <?php elseif (isset($_GET['ogd_mail_test']) && $_GET['ogd_mail_test'] === 'missing') : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('There is no email address to send the test to. Enter one above, or set the site admin email.', 'ogd-mail'); ?></p></div>
            <?php endif; ?>
            <form method="post" action="options.php">
                <?php settings_fields('ogd_mail_settings_group'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ogd-mail-host"><?php esc_html_e('SMTP host', 'ogd-mail'); ?></label></th>
                        <td><input type="text" id="ogd-mail-host" class="regular-text" name="ogd_mail_settings[smtp_host]" value="<?php echo esc_attr($s['smtp_host']); ?>" placeholder="mail.example.com">
                        <p class="description"><?php esc_html_e('Leave this empty to keep using the default WordPress mail delivery.', 'ogd-mail'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-mail-port"><?php esc_html_e('SMTP port', 'ogd-mail'); ?></label></th>
                        <td><input type="number" id="ogd-mail-port" class="small-text" name="ogd_mail_settings[smtp_port]" value="<?php echo esc_attr($s['smtp_port']); ?>" min="1" max="65535"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-mail-encryption"><?php esc_html_e('Encryption', 'ogd-mail'); ?></label></th>
                        <td>
                            <select id="ogd-mail-encryption" name="ogd_mail_settings[encryption]">
                                <option value="none" <?php selected($s['encryption'], 'none'); ?>><?php esc_html_e('None', 'ogd-mail'); ?></option>
                                <option value="ssl" <?php selected($s['encryption'], 'ssl'); ?>><?php esc_html_e('SSL', 'ogd-mail'); ?></option>
                                <option value="tls" <?php selected($s['encryption'], 'tls'); ?>><?php esc_html_e('TLS', 'ogd-mail'); ?></option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Authentication', 'ogd-mail'); ?></th>
                        <td><label><input type="checkbox" name="ogd_mail_settings[auth]" value="1" <?php checked($s['auth'], 1); ?>> <?php esc_html_e('Sign in to the SMTP server with a username and password', 'ogd-mail'); ?></label></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-mail-username"><?php esc_html_e('SMTP username', 'ogd-mail'); ?></label></th>
                        <td><input type="text" id="ogd-mail-username" class="regular-text" name="ogd_mail_settings[username]" value="<?php echo esc_attr($s['username']); ?>" autocomplete="off"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-mail-password"><?php esc_html_e('SMTP password', 'ogd-mail'); ?></label></th>
                        <td><input type="password" id="ogd-mail-password" class="regular-text" name="ogd_mail_settings[password]" value="<?php echo esc_attr($s['password']); ?>" autocomplete="new-password"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-mail-from-email"><?php esc_html_e('From email', 'ogd-mail'); ?></label></th>
                        <td><input type="email" id="ogd-mail-from-email" class="regular-text" name="ogd_mail_settings[from_email]" value="<?php echo esc_attr($s['from_email']); ?>">
                        <p class="description"><?php esc_html_e('The address outgoing mail should come from. Leave empty to keep the WordPress default.', 'ogd-mail'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-mail-from-name"><?php esc_html_e('From name', 'ogd-mail'); ?></label></th>
                        <td><input type="text" id="ogd-mail-from-name" class="regular-text" name="ogd_mail_settings[from_name]" value="<?php echo esc_attr($s['from_name']); ?>">
                        <p class="description"><?php esc_html_e('The sender name shown next to the From email address.', 'ogd-mail'); ?></p></td>
                    </tr>
                </table>
                <?php submit_button(__('Save settings', 'ogd-mail')); ?>
            </form>

            <hr>
            <h2><?php esc_html_e('Send a test email', 'ogd-mail'); ?></h2>
            <p><?php esc_html_e('Send one message right now to confirm the settings above really deliver mail.', 'ogd-mail'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="ogd_mail_test">
                <?php wp_nonce_field('ogd_mail_test'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ogd-mail-test-email"><?php esc_html_e('Send test to', 'ogd-mail'); ?></label></th>
                        <td><input type="email" id="ogd-mail-test-email" class="regular-text" name="test_email" value="<?php echo esc_attr(get_option('admin_email')); ?>"></td>
                    </tr>
                </table>
                <?php submit_button(__('Send test email', 'ogd-mail'), 'secondary'); ?>
            </form>
        </div>
        <?php
    }

    public static function enqueue($hook)
    {
        if (strpos($hook, 'ogd-mail-log') === false) {
            return;
        }
        wp_enqueue_script('ogd-mail-log', OGD_MAIL_URL . 'assets/js/admin-log.js', array(), OGD_MAIL_VERSION, true);
        wp_localize_script('ogd-mail-log', 'ogdMailLog', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ogd_mail_log'),
        ));
    }

    public static function ajax_log()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to do this.', 'ogd-mail')));
        }
        check_ajax_referer('ogd_mail_log', 'nonce');
        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $page = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
        wp_send_json_success(array('html' => self::render_log_results($search, $page)));
    }

    public static function render_log_results($search, $page)
    {
        $per_page = 15;
        $total = OGD_Mail_Logger::count_entries($search);
        $entries = OGD_Mail_Logger::get_entries($per_page, $page, $search);
        $total_pages = (int) ceil($total / $per_page);
        ob_start();
        if ($search !== '') :
            ?>
            <p><?php printf(esc_html__('%d entries found for "%s".', 'ogd-mail'), $total, esc_html($search)); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-mail-log')); ?>"><?php esc_html_e('Show all', 'ogd-mail'); ?></a></p>
            <?php
        endif;
        if ($entries) :
            ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date & time', 'ogd-mail'); ?></th>
                        <th><?php esc_html_e('To', 'ogd-mail'); ?></th>
                        <th><?php esc_html_e('Subject', 'ogd-mail'); ?></th>
                        <th><?php esc_html_e('Status', 'ogd-mail'); ?></th>
                        <th><?php esc_html_e('Details', 'ogd-mail'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry) : ?>
                        <tr>
                            <td><?php echo esc_html($entry->created_at); ?></td>
                            <td><?php echo esc_html($entry->recipient); ?></td>
                            <td><?php echo esc_html($entry->subject); ?></td>
                            <td><?php echo $entry->status === 'failed' ? esc_html__('Failed', 'ogd-mail') : esc_html__('Sent', 'ogd-mail'); ?></td>
                            <td><?php echo esc_html($entry->message); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav"><div class="tablenav-pages">
                    <?php
                    $base_args = array('page' => 'ogd-mail-log', 'paged' => '%#%');
                    if ($search !== '') {
                        $base_args['ogd_mail_search'] = $search;
                    }
                    echo paginate_links(array(
                        'base' => add_query_arg($base_args, admin_url('admin.php')),
                        'format' => '',
                        'current' => $page,
                        'total' => $total_pages,
                    ));
                    ?>
                </div></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Clear the whole email log? This cannot be undone.', 'ogd-mail')); ?>');">
                <input type="hidden" name="action" value="ogd_mail_clear_log">
                <?php wp_nonce_field('ogd_mail_clear_log'); ?>
                <?php submit_button(__('Clear log', 'ogd-mail'), 'delete'); ?>
            </form>
            <?php
        else :
            if ($search !== '') :
                ?>
                <p><?php printf(esc_html__('No entries match "%s".', 'ogd-mail'), esc_html($search)); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-mail-log')); ?>"><?php esc_html_e('Show all', 'ogd-mail'); ?></a></p>
                <?php
            else :
                ?>
                <p><?php esc_html_e('No email has been recorded yet. Send a test email from the settings page to see the first entry.', 'ogd-mail'); ?></p>
                <?php
            endif;
        endif;
        return ob_get_clean();
    }

    public static function log_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $search = isset($_GET['ogd_mail_search']) ? sanitize_text_field(wp_unslash($_GET['ogd_mail_search'])) : '';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Email Log', 'ogd-mail'); ?></h1>
            <p><?php esc_html_e('Every message WordPress tries to send is written down here, newest first.', 'ogd-mail'); ?></p>
            <?php if (isset($_GET['ogd_mail_cleared']) && $_GET['ogd_mail_cleared'] === 'failed') : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The email log could not be cleared. The database delete failed, so the log is unchanged. Try again.', 'ogd-mail'); ?></p></div>
            <?php elseif (isset($_GET['ogd_mail_cleared'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('The email log has been cleared.', 'ogd-mail'); ?></p></div>
            <?php endif; ?>
            <form id="ogd-mail-log-search" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                <input type="hidden" name="page" value="ogd-mail-log">
                <p class="search-box">
                    <label class="screen-reader-text" for="ogd-mail-search-input"><?php esc_html_e('Search by email', 'ogd-mail'); ?></label>
                    <input type="search" id="ogd-mail-search-input" name="ogd_mail_search" value="<?php echo esc_attr($search); ?>">
                    <?php submit_button(__('Search', 'ogd-mail'), 'secondary', '', false); ?>
                </p>
            </form>
            <div id="ogd-mail-log-results">
                <?php echo self::render_log_results($search, $page); ?>
            </div>
        </div>
        <?php
    }
}
