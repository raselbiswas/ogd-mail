=== OGD Mail ===
Contributors: ogrodutit
Tags: smtp, email, mail log, wp_mail, email delivery
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

OGD Mail – SMTP & Email Logs. Send WordPress email through your own SMTP server and keep a record of every message your site sends.

== Description ==

WordPress sites lose email quietly: contact form messages, order confirmations and password resets that never arrive, with nothing anywhere saying they failed. OGD Mail fixes both halves of that problem. Point WordPress at your own SMTP server so mail leaves through a real mailbox, and every message the site tries to send is written into a log you can read.

**What it does**

* Sends all WordPress email through the SMTP server you configure: host, port, SSL/TLS or no encryption, with or without authentication
* Lets you set the From email address and From name used for outgoing mail
* Records every message in an email log: recipient, subject, date and time, and whether it was sent or failed, including the failure reason
* One-click test email from the settings page so you can prove delivery before you rely on it
* A log view inside wp-admin with paging and a clear-log button

There are no accounts, no external service and no tracking. Your SMTP password stays in your own WordPress database, and the plugin only talks to the mail server you tell it to.

== Installation ==

1. Upload the `ogd-mail` folder to `/wp-content/plugins/`, or install the zip through Plugins → Add New → Upload.
2. Activate OGD Mail.
3. Go to OGD Mail in the admin menu, enter your SMTP details, and save.
4. Use the "Send a test email" button on the same page to confirm delivery, then check the Email Log.

== Frequently Asked Questions ==

= What happens if I leave the SMTP host empty? =

Nothing changes: WordPress keeps sending mail the way it did before, and OGD Mail still records every message in the log.

= Where is my SMTP password stored? =

In your WordPress options table, the same place WordPress stores its other settings. Only administrators can open the OGD Mail settings page.

= Does the log slow my site down? =

No. One small database row is written per email, and the log page only reads twenty rows at a time.

== Changelog ==

= 1.0.4 =
* Added: copyright line in the plugin header.

= 1.0.3 =
* Changed: email log search and pagination now work without reloading the page (AJAX); the search form still works normally without JavaScript.

= 1.0.2 =
* Added: search the email log by recipient email, and pagination now shows 15 entries per page.

= 1.0.1 =
* Fixed: saving settings, sending a test email and clearing the log now always show a success or error message; invalid values that used to be changed silently are now reported.

= 1.0.0 =
* First release: SMTP delivery settings, From email and name, full email log with failure details, test email, clear log.
