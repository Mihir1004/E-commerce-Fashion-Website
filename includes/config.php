<?php

declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    define('APP_BOOTSTRAPPED', true);
}

date_default_timezone_set('Asia/Kolkata');

define('APP_NAME', 'SHESH FOREVER');
define('APP_VERSION', '1.0.0');
define('APP_ENV', getenv('APP_ENV') ?: 'local');
define('APP_DEBUG', APP_ENV !== 'production');

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'install');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

define('RAZORPAY_KEY_ID', trim((string) (getenv('RAZORPAY_KEY_ID') ?: '')));
define('RAZORPAY_KEY_SECRET', trim((string) (getenv('RAZORPAY_KEY_SECRET') ?: '')));
define('RAZORPAY_CHECKOUT_NAME', trim((string) (getenv('RAZORPAY_CHECKOUT_NAME') ?: APP_NAME)));
define('RAZORPAY_CHECKOUT_DESCRIPTION', trim((string) (getenv('RAZORPAY_CHECKOUT_DESCRIPTION') ?: 'Secure checkout powered by Razorpay.')));
define('RAZORPAY_THEME_COLOR', trim((string) (getenv('RAZORPAY_THEME_COLOR') ?: '#7a2139')));

define('MAIL_TRANSPORT', trim((string) (getenv('MAIL_TRANSPORT') ?: 'smtp')));
define('MAIL_HOST', trim((string) (getenv('MAIL_HOST') ?: '')));
define('MAIL_PORT', (int) (getenv('MAIL_PORT') ?: 587));
define('MAIL_ENCRYPTION', trim((string) (getenv('MAIL_ENCRYPTION') ?: 'tls')));
define('MAIL_USERNAME', trim((string) (getenv('MAIL_USERNAME') ?: '')));
define('MAIL_PASSWORD', trim((string) (getenv('MAIL_PASSWORD') ?: '')));
define('MAIL_FROM_ADDRESS', trim((string) (getenv('MAIL_FROM_ADDRESS') ?: '')));
define('MAIL_FROM_NAME', trim((string) (getenv('MAIL_FROM_NAME') ?: APP_NAME)));
define('MAIL_TIMEOUT', max(5, (int) (getenv('MAIL_TIMEOUT') ?: 20)));
define('ADMIN_ORDER_EMAIL', trim((string) (getenv('ADMIN_ORDER_EMAIL') ?: '')));

define('ROOT_PATH', dirname(__DIR__));
define('UPLOADS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('MEDIA_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images');

if (!is_dir(UPLOADS_PATH)) {
    mkdir(UPLOADS_PATH, 0775, true);
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}
