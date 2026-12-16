<?php
/**
 * Example configuration. The installer writes config/config.php for you.
 * To configure manually: copy this file to config/config.php, fill in values,
 * then create storage/installed.lock after importing database/install.sql.
 * NEVER commit config.php or expose it publicly.
 */
return [
    'app' => [
        'name' => 'GST Calculator Pro',
        'url' => 'https://example.com',      // no trailing slash; include subdirectory if any
        'env' => 'production',
        'debug' => false,                     // never true on a live site
        'timezone' => 'Asia/Kolkata',
        'force_https' => true,
        'key' => '',                          // 64 hex chars; installer generates it
    ],
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'cpaneluser_gst',
        'user' => 'cpaneluser_gstuser',
        'pass' => '',
    ],
    'session' => [
        'idle_timeout' => 1800,               // log out after 30 minutes of inactivity
        'absolute_timeout' => 43200,          // force re-login after 12 hours
    ],
    'security' => [
        'login_max_attempts' => 5,
        'login_window' => 900,
        'password_min_length' => 10,
        'reset_token_ttl' => 3600,
    ],
    'mail' => [
        // Use an email account created in cPanel > Email Accounts.
        // Settings are shown under "Connect Devices" for that account.
        'enabled' => false,
        'host' => 'mail.example.com',
        'port' => 465,                        // 465 = SSL, 587 = TLS (STARTTLS)
        'encryption' => 'ssl',                // ssl | tls
        'username' => 'billing@example.com',
        'password' => '',
        'from_email' => 'billing@example.com',
        'from_name' => 'GST Calculator Pro',
    ],
    'cache' => [
        'driver' => 'file',                   // file | redis | memcached (optional)
    ],
    'uploads' => [
        'max_bytes' => 5242880,
    ],
    'brand' => [
        'name' => 'AMJAM Solutions',
        'product' => 'GST Calculator Pro',
        'tagline' => 'GST, billing & accounting',
        'website' => 'https://amjamsolutions.com',
        'email' => 'info@amjamsolutions.com',
        'phone' => '+91 82784 55190',
        'whatsapp' => '918278455190',         // digits only, for wa.me links; '' hides WhatsApp
        'location' => 'Rewari, Haryana, India',
    ],
    'registration' => [
        'enabled' => true,                    // public sign-up at /register; false = invite-only
    ],
];
