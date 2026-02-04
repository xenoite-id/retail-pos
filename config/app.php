<?php
/**
 * Configuration file for Retail POS System
 */

// Database Configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');
define('DB_DATABASE', $_ENV['DB_DATABASE'] ?? 'retail_pos');
define('DB_USERNAME', $_ENV['DB_USERNAME'] ?? 'pos_user');
define('DB_PASSWORD', $_ENV['DB_PASSWORD'] ?? 'pos_password');

// Application Configuration
define('APP_ENV', $_ENV['APP_ENV'] ?? 'development');
define('APP_DEBUG', $_ENV['APP_DEBUG'] ?? true);
define('APP_TIMEZONE', 'Asia/Jakarta');
define('APP_LOCALE', 'id_ID');

// Currency Configuration
define('CURRENCY', 'IDR');
define('CURRENCY_SYMBOL', 'Rp');
define('DECIMAL_PLACES', 0);
define('THOUSAND_SEPARATOR', '.');
define('DECIMAL_SEPARATOR', ',');

// Tax Configuration
define('TAX_ENABLED', true);
define('TAX_PERCENTAGE', 11);

// Payment Gateway Configuration
define('MIDTRANS_SERVER_KEY', $_ENV['MIDTRANS_SERVER_KEY'] ?? '');
define('MIDTRANS_CLIENT_KEY', $_ENV['MIDTRANS_CLIENT_KEY'] ?? '');
define('MIDTRANS_ENVIRONMENT', $_ENV['MIDTRANS_ENVIRONMENT'] ?? 'sandbox');

define('XENDIT_SECRET_KEY', $_ENV['XENDIT_SECRET_KEY'] ?? '');
define('XENDIT_API_KEY', $_ENV['XENDIT_API_KEY'] ?? '');
define('XENDIT_ENVIRONMENT', $_ENV['XENDIT_ENVIRONMENT'] ?? 'development');

// Upload Configuration
define('UPLOAD_MAX_SIZE', 50 * 1024 * 1024); // 50MB
define('UPLOAD_ALLOWED_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'pdf']);

// Session Configuration
define('SESSION_LIFETIME', 7200); // 2 hours
define('SESSION_PATH', '/');
define('SESSION_DOMAIN', $_SERVER['HTTP_HOST'] ?? 'localhost');
define('SESSION_SECURE', false);
define('SESSION_HTTPONLY', true);

// Logging Configuration
define('LOG_ENABLED', true);
define('LOG_LEVEL', 'info');
define('LOG_PATH', __DIR__ . '/../storage/logs/');

// Cache Configuration
define('CACHE_ENABLED', true);
define('CACHE_DRIVER', 'redis');
define('REDIS_HOST', 'redis');
define('REDIS_PORT', 6379);
define('REDIS_PASSWORD', null);

// API Configuration
define('API_VERSION', 'v1');
define('API_RATE_LIMIT', 1000); // requests per hour
define('API_TIMEOUT', 30); // seconds

// Security Configuration
define('HASH_ALGORITHM', PASSWORD_BCRYPT);
define('HASH_OPTIONS', ['cost' => 12]);
define('JWT_SECRET', $_ENV['JWT_SECRET'] ?? 'your-jwt-secret-key');
define('JWT_EXPIRY', 3600); // 1 hour

// Email Configuration
define('MAIL_DRIVER', 'smtp');
define('MAIL_HOST', $_ENV['MAIL_HOST'] ?? 'localhost');
define('MAIL_PORT', $_ENV['MAIL_PORT'] ?? 587);
define('MAIL_USERNAME', $_ENV['MAIL_USERNAME'] ?? '');
define('MAIL_PASSWORD', $_ENV['MAIL_PASSWORD'] ?? '');
define('MAIL_ENCRYPTION', $_ENV['MAIL_ENCRYPTION'] ?? 'tls');

// POS Specific Configuration
define('INVOICE_PREFIX', 'POS');
define('INVOICE_PADDING', 6);
define('RETURN_INVOICE_PREFIX', 'RET');
define('VOID_INVOICE_PREFIX', 'VOID');

// Receipt Configuration
define('RECEIPT_WIDTH', 58); // mm for thermal printer
define('RECEIPT_CHARSET', 'UTF-8');
define('AUTO_PRINT_RECEIPT', true);

// Inventory Configuration
define('LOW_STOCK_THRESHOLD', 10);
define('DEFAULT_WAREHOUSE', 1);
define('STOCK_ALERT_ENABLED', true);

// Report Configuration
define('REPORT_DATE_FORMAT', 'Y-m-d');
define('REPORT_TIME_FORMAT', 'H:i:s');
define('REPORT_DATETIME_FORMAT', 'Y-m-d H:i:s');
define('REPORT_TIMEZONE', 'Asia/Jakarta');

// Development Configuration
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Set locale
setlocale(LC_ALL, APP_LOCALE . '.utf8', APP_LOCALE);

// Include additional config files
if (file_exists(__DIR__ . '/database.php')) {
    require_once __DIR__ . '/database.php';
}

if (file_exists(__DIR__ . '/payment_gateways.php')) {
    require_once __DIR__ . '/payment_gateways.php';
}

return [
    'database' => [
        'host' => DB_HOST,
        'port' => DB_PORT,
        'database' => DB_DATABASE,
        'username' => DB_USERNAME,
        'password' => DB_PASSWORD,
        'charset' => 'utf8mb4',
        'collation' => 'utf8mb4_unicode_ci',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    ],
    
    'currency' => [
        'code' => CURRENCY,
        'symbol' => CURRENCY_SYMBOL,
        'decimal_places' => DECIMAL_PLACES,
        'thousands_separator' => THOUSAND_SEPARATOR,
        'decimal_separator' => DECIMAL_SEPARATOR,
    ],
    
    'tax' => [
        'enabled' => TAX_ENABLED,
        'percentage' => TAX_PERCENTAGE,
    ],
    
    'payment' => [
        'midtrans' => [
            'server_key' => MIDTRANS_SERVER_KEY,
            'client_key' => MIDTRANS_CLIENT_KEY,
            'environment' => MIDTRANS_ENVIRONMENT,
        ],
        'xendit' => [
            'secret_key' => XENDIT_SECRET_KEY,
            'api_key' => XENDIT_API_KEY,
            'environment' => XENDIT_ENVIRONMENT,
        ]
    ],
    
    'app' => [
        'env' => APP_ENV,
        'debug' => APP_DEBUG,
        'timezone' => APP_TIMEZONE,
        'locale' => APP_LOCALE,
    ],
    
    'upload' => [
        'max_size' => UPLOAD_MAX_SIZE,
        'allowed_types' => UPLOAD_ALLOWED_TYPES,
    ],
    
    'session' => [
        'lifetime' => SESSION_LIFETIME,
        'path' => SESSION_PATH,
        'domain' => SESSION_DOMAIN,
        'secure' => SESSION_SECURE,
        'httponly' => SESSION_HTTPONLY,
    ],
    
    'logging' => [
        'enabled' => LOG_ENABLED,
        'level' => LOG_LEVEL,
        'path' => LOG_PATH,
    ],
    
    'cache' => [
        'enabled' => CACHE_ENABLED,
        'driver' => CACHE_DRIVER,
        'redis' => [
            'host' => REDIS_HOST,
            'port' => REDIS_PORT,
            'password' => REDIS_PASSWORD,
        ]
    ],
    
    'security' => [
        'hash_algorithm' => HASH_ALGORITHM,
        'hash_options' => HASH_OPTIONS,
        'jwt_secret' => JWT_SECRET,
        'jwt_expiry' => JWT_EXPIRY,
    ],
    
    'pos' => [
        'invoice_prefix' => INVOICE_PREFIX,
        'invoice_padding' => INVOICE_PADDING,
        'return_invoice_prefix' => RETURN_INVOICE_PREFIX,
        'void_invoice_prefix' => VOID_INVOICE_PREFIX,
        'receipt_width' => RECEIPT_WIDTH,
        'receipt_charset' => RECEIPT_CHARSET,
        'auto_print_receipt' => AUTO_PRINT_RECEIPT,
        'low_stock_threshold' => LOW_STOCK_THRESHOLD,
        'default_warehouse' => DEFAULT_WAREHOUSE,
        'stock_alert_enabled' => STOCK_ALERT_ENABLED,
    ],
    
    'reports' => [
        'date_format' => REPORT_DATE_FORMAT,
        'time_format' => REPORT_TIME_FORMAT,
        'datetime_format' => REPORT_DATETIME_FORMAT,
        'timezone' => REPORT_TIMEZONE,
    ]
];
?>