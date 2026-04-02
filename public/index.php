<?php
/**
 * CouponHub - Main Entry Point
 * 
 * This is the front controller that handles all requests
 */

// Define application root
define('APP_ROOT', dirname(__DIR__));

// Load environment variables
if (file_exists(APP_ROOT . '/.env')) {
    $envLines = file(APP_ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($envLines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            putenv(trim($name) . '=' . trim($value, '"\''));
        }
    }
}

// Error reporting based on debug mode
$debug = filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN) ?: false;
if ($debug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'UTC');

// Start session with secure settings
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.gc_maxlifetime', 7200);
    session_start();
}

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = APP_ROOT . '/src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Load helpers
require_once APP_ROOT . '/src/Helpers/functions.php';

use App\Core\Database;
use App\Helpers\Security;
use App\Router;

// Set security headers
Security::setSecurityHeaders();

// Initialize router
$router = new Router();

// Define routes
require_once APP_ROOT . '/routes/web.php';
require_once APP_ROOT . '/routes/admin.php';
require_once APP_ROOT . '/routes/api.php';

// Dispatch request
$router->dispatch();
