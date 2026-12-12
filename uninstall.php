<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}ogd_mail_log");

delete_option('ogd_mail_settings');
delete_option('ogd_mail_db_version');
