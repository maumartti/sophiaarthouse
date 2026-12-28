<?php
// Copy to /etc/sophiaarthouse/config.php (root:www-data, mode 640).
return [
    'db_host' => 'localhost',
    'db_port' => 3306,
    'db_name' => 'sophiaarthouse',
    'db_user' => '', // Reuse your existing local MySQL user if permitted.
    'db_password' => '',
    'base_url' => 'https://sophiaarthouse.com',
    'app_key' => '', // 64 hex characters from: openssl rand -hex 32
    'google_client_id' => '',
    'google_client_secret' => '',
    'mail_enabled' => false, // Enable after configuring the server's mail transport.
    'mail_from' => '', // Existing verified sender on your domain.
    'public_upload_dir' => '/var/www/sophiaarthouse/dist/uploads/blog',
];
