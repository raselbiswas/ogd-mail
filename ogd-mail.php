<?php
/*
Plugin Name: OGD Mail
Plugin URI: https://ogrodutit.com/wp-plugins/ogd-mail
Description: Send WordPress email through your own SMTP server and keep a record of every message your site sends.
Version: 1.0.4
Author: Ogrodut IT
Author URI: https://ogrodutit.com
Copyright (c) 2026 Ogrodut IT
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: ogd-mail
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

define('OGD_MAIL_VERSION', '1.0.4');
define('OGD_MAIL_PATH', plugin_dir_path(__FILE__));
define('OGD_MAIL_URL', plugin_dir_url(__FILE__));

require_once OGD_MAIL_PATH . 'includes/class-ogd-mail-logger.php';
require_once OGD_MAIL_PATH . 'includes/class-ogd-mail-admin.php';

register_activation_hook(__FILE__, array('OGD_Mail_Logger', 'install'));

add_action('plugins_loaded', 'ogd_mail_bootstrap');

function ogd_mail_bootstrap()
{
    OGD_Mail_Logger::init();
    OGD_Mail_Admin::init();
}

function ogd_mail_settings()
{
    $defaults = array(
        'smtp_host' => '',
        'smtp_port' => 465,
        'encryption' => 'ssl',
        'auth' => 1,
        'username' => '',
        'password' => '',
        'from_email' => '',
        'from_name' => '',
    );
    $saved = get_option('ogd_mail_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return array_merge($defaults, $saved);
}

add_action('phpmailer_init', 'ogd_mail_configure_smtp');

function ogd_mail_configure_smtp($phpmailer)
{
    $s = ogd_mail_settings();
    if (empty($s['smtp_host'])) {
        return;
    }
    $phpmailer->isSMTP();
    $phpmailer->Host = $s['smtp_host'];
    $phpmailer->Port = (int) $s['smtp_port'];
    if ($s['encryption'] === 'ssl') {
        $phpmailer->SMTPSecure = 'ssl';
    } elseif ($s['encryption'] === 'tls') {
        $phpmailer->SMTPSecure = 'tls';
    } else {
        $phpmailer->SMTPSecure = '';
        $phpmailer->SMTPAutoTLS = false;
    }
    if (!empty($s['auth'])) {
        $phpmailer->SMTPAuth = true;
        $phpmailer->Username = $s['username'];
        $phpmailer->Password = $s['password'];
    } else {
        $phpmailer->SMTPAuth = false;
    }
    if (!empty($s['from_email'])) {
        $phpmailer->From = $s['from_email'];
    }
    if (!empty($s['from_name'])) {
        $phpmailer->FromName = $s['from_name'];
    }
}
