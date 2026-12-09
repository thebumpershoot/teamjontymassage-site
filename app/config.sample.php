<?php
/*
 * Team Jonty Massage — configuration
 *
 * Copy this file to  tjm-config.php  in the first folder above public_html
 * (e.g. /home/u123456789/domains/teamjontymassage.com/tjm-config.php)
 * so it can never be served over the web. Never commit the real file.
 * The site looks upwards from its own folder and uses the first folder whose
 * path doesn't contain "public_html", so this also works for subdomains.
 */
return [
    // Public URL of the site, no trailing slash
    'site_url' => 'https://teamjontymassage.com',
    'timezone' => 'Europe/London',

    // true on a test site: keeps it out of Google. Set to false (or remove) on the live site.
    'noindex' => false,

    // MySQL database (create it in hPanel > Databases > MySQL Databases)
    'db_dsn'  => 'mysql:host=localhost;dbname=u123456789_tjm;charset=utf8mb4',
    'db_user' => 'u123456789_tjm',
    'db_pass' => 'CHANGE-ME',

    // 32-byte secret, base64. Generate with:  php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
    // Encrypts clients' notes in the database. If you lose it, encrypted notes can't be read.
    'app_key' => 'CHANGE-ME',

    // One-off token needed to run /admin/setup.php. Any long random string.
    'setup_token' => 'CHANGE-ME',

    // Email: sent through the info@ mailbox over SMTP
    'mail_transport' => 'smtp',          // 'smtp' in production, 'log' to write emails to a file for testing
    'smtp_host'   => 'smtp.hostinger.com',
    'smtp_port'   => 465,
    'smtp_secure' => 'ssl',              // 'ssl' for 465, 'tls' for 587
    'smtp_user'   => 'info@teamjontymassage.com',
    'smtp_pass'   => 'CHANGE-ME',
    'mail_from'      => 'info@teamjontymassage.com',
    'mail_from_name' => 'Team Jonty Massage',
    'notify_to'      => 'info@teamjontymassage.com',   // where new booking alerts go
    // Where Steve's content review feedback goes (Chris). Defaults to notify_to if not set.
    // 'review_notify_to' => 'you@example.com',
    'mail_log_file'  => null,            // only used when mail_transport is 'log'
];
