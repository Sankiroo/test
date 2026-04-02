<?php
/**
 * CouponHub - Main Configuration File
 * 
 * This file contains all core configuration settings for the application.
 * Do not commit sensitive data - use environment variables instead.
 */

// Prevent direct access
if (!defined('APP_ROOT')) {
    exit('Direct access not permitted');
}

return [
    // Application Settings
    'app' => [
        'name' => getenv('APP_NAME') ?: 'CouponHub',
        'url' => getenv('APP_URL') ?: 'https://example.com',
        'debug' => filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) ?: false,
        'timezone' => getenv('APP_TIMEZONE') ?: 'UTC',
        'locale' => getenv('APP_LOCALE') ?: 'en',
        'version' => '1.0.0',
    ],

    // Database Configuration
    'database' => [
        'driver' => getenv('DB_CONNECTION') ?: 'mysql',
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_DATABASE') ?: 'couponhub',
        'username' => getenv('DB_USERNAME') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'prefix' => '',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],

    // Session Configuration
    'session' => [
        'lifetime' => 7200, // 2 hours
        'expire_on_close' => false,
        'encrypt' => true,
        'files' => APP_ROOT . '/storage/sessions',
        'connection' => null,
        'table' => 'sessions',
        'store' => null,
        'lottery' => [2, 100],
        'cookie' => 'couponhub_session',
        'path' => '/',
        'domain' => null,
        'secure' => true,
        'http_only' => true,
        'same_site' => 'Lax',
    ],

    // Cache Configuration
    'cache' => [
        'default' => getenv('CACHE_DRIVER') ?: 'file',
        'stores' => [
            'file' => [
                'driver' => 'file',
                'path' => APP_ROOT . '/storage/cache',
            ],
            'database' => [
                'driver' => 'database',
                'table' => 'cache',
                'connection' => null,
            ],
        ],
        'prefix' => 'couponhub_',
        'ttl' => 3600,
    ],

    // Security Settings
    'security' => [
        'csrf_token_name' => 'csrf_token',
        'csrf_expire' => 7200,
        'password_min_length' => 8,
        'password_require_uppercase' => true,
        'password_require_lowercase' => true,
        'password_require_numbers' => true,
        'password_require_special' => true,
        'max_login_attempts' => 5,
        'lockout_time' => 900, // 15 minutes
        'allowed_file_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'max_file_size' => 5242880, // 5MB
    ],

    // Email Configuration
    'mail' => [
        'driver' => getenv('MAIL_DRIVER') ?: 'smtp',
        'host' => getenv('MAIL_HOST') ?: 'smtp.mailtrap.io',
        'port' => getenv('MAIL_PORT') ?: 587,
        'username' => getenv('MAIL_USERNAME'),
        'password' => getenv('MAIL_PASSWORD'),
        'encryption' => getenv('MAIL_ENCRYPTION') ?: 'tls',
        'from_address' => getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com',
        'from_name' => getenv('MAIL_FROM_NAME') ?: 'CouponHub',
    ],

    // reCAPTCHA Configuration
    'recaptcha' => [
        'site_key' => getenv('RECAPTCHA_SITE_KEY'),
        'secret_key' => getenv('RECAPTCHA_SECRET_KEY'),
        'enabled' => filter_var(getenv('RECAPTCHA_ENABLED'), FILTER_VALIDATE_BOOLEAN) ?: false,
    ],

    // Pagination Settings
    'pagination' => [
        'coupons_per_page' => 20,
        'deals_per_page' => 20,
        'stores_per_page' => 24,
        'categories_per_page' => 50,
        'blog_posts_per_page' => 10,
        'users_per_page' => 25,
    ],

    // SEO Settings
    'seo' => [
        'title_separator' => ' - ',
        'meta_description_max' => 160,
        'title_max' => 60,
        'sitemap_priority_default' => 0.5,
        'sitemap_change_freq_default' => 'weekly',
    ],

    // Analytics
    'analytics' => [
        'google_analytics_id' => getenv('GOOGLE_ANALYTICS_ID'),
        'facebook_pixel_id' => getenv('FACEBOOK_PIXEL_ID'),
    ],

    // API Settings
    'api' => [
        'rate_limit' => 60, // requests per minute
        'rate_limit_period' => 60, // seconds
    ],

    // File Upload Paths
    'upload_paths' => [
        'coupons' => '/uploads/coupons/',
        'stores' => '/uploads/stores/',
        'categories' => '/uploads/categories/',
        'blog' => '/uploads/blog/',
        'users' => '/uploads/users/',
    ],

    // Allowed Hosts (for security)
    'trusted_hosts' => [
        'localhost',
        '127.0.0.1',
        '*.example.com',
    ],
];
