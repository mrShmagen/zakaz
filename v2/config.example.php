<?php
// Copy outside the public directory, as v2/config.php. Never commit secrets.
return [
    'dsn' => 'mysql:host=localhost;dbname=NEW_DATABASE;charset=utf8mb4',
    'db_user' => '',
    'db_password' => '',
    // password_hash('strong password', PASSWORD_DEFAULT); set a new hash
    'admin_password_hash' => '',
    // Generate with bin2hex(random_bytes(32)); use X-Import-Token in 1C requests.
    'import_token' => '',
    'timezone' => 'Europe/Moscow',
    'mail_from' => '',
    'mail_enabled' => false,
    // By default use CSV weather and no external network request.
    'weather_csv_url' => '', // optional HTTPS feed in the documented CSV format
];
