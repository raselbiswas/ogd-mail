<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Mail_Logger
{
    private static $last_id = 0;

    public static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'ogd_mail_log';
    }

    public static function install()
    {
        global $wpdb;
        $table = self::table();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            recipient text NOT NULL,
            subject text NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'sent',
            message text NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        update_option('ogd_mail_db_version', OGD_MAIL_VERSION);
    }

    public static function init()
    {
        add_filter('wp_mail', array(__CLASS__, 'record'), 9999);
        add_action('wp_mail_failed', array(__CLASS__, 'mark_failed'));
    }

    public static function record($args)
    {
        global $wpdb;
        $to = isset($args['to']) ? $args['to'] : '';
        if (is_array($to)) {
            $to = implode(', ', $to);
        }
        $wpdb->insert(self::table(), array(
            'recipient' => (string) $to,
            'subject' => isset($args['subject']) ? (string) $args['subject'] : '',
            'status' => 'sent',
            'message' => '',
            'created_at' => current_time('mysql'),
        ));
        self::$last_id = (int) $wpdb->insert_id;
        return $args;
    }

    public static function mark_failed($error)
    {
        global $wpdb;
        if (!self::$last_id) {
            return;
        }
        $message = '';
        if ($error instanceof WP_Error) {
            $message = $error->get_error_message();
        }
        $wpdb->update(self::table(), array('status' => 'failed', 'message' => $message), array('id' => self::$last_id));
    }

    public static function get_entries($per_page = 15, $page = 1, $search = '')
    {
        global $wpdb;
        $table = self::table();
        $offset = ($page - 1) * $per_page;
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE recipient LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d", $like, $per_page, $offset));
        }
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset));
    }

    public static function count_entries($search = '')
    {
        global $wpdb;
        $table = self::table();
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE recipient LIKE %s", $like));
        }
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }

    public static function clear()
    {
        global $wpdb;
        $table = self::table();
        return $wpdb->query("DELETE FROM $table");
    }
}
