<?php
/**
 * CouponHub - Helper Functions
 */

use App\Helpers\Security;

if (!defined('APP_ROOT')) {
    exit('Direct access not permitted');
}

/**
 * Escape HTML output
 */
function e(?string $string): string
{
    return Security::escape($string);
}

/**
 * Generate CSRF token field
 */
function csrf_field(): string
{
    return Security::csrfField();
}

/**
 * Generate CSRF token
 */
function csrf_token(): string
{
    return Security::generateCsrfToken();
}

/**
 * Verify CSRF token
 */
function verify_csrf_token(?string $token): bool
{
    return Security::verifyCsrfToken($token);
}

/**
 * Redirect to URL
 */
function redirect(string $url, int $statusCode = 302): void
{
    header("Location: {$url}", true, $statusCode);
    exit;
}

/**
 * Redirect back
 */
function redirect_back(): void
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '/';
    redirect($referer);
}

/**
 * Get request input
 */
function input(string $key, mixed $default = null): mixed
{
    return $_REQUEST[$key] ?? $default;
}

/**
 * Get POST data
 */
function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

/**
 * Get GET data
 */
function get(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

/**
 * Check if user is logged in
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user ID
 */
function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user data
 */
function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return $_SESSION['user_data'] ?? null;
}

/**
 * Check if user is admin
 */
function is_admin(): bool
{
    return $_SESSION['is_admin'] ?? false;
}

/**
 * Require authentication
 */
function require_auth(): void
{
    if (!is_logged_in()) {
        redirect('/login');
    }
}

/**
 * Require admin
 */
function require_admin(): void
{
    if (!is_admin()) {
        redirect('/');
    }
}

/**
 * Set flash message
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

/**
 * Get and clear flash message
 */
function get_flash(string $type): ?string
{
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

/**
 * Get all flash messages
 */
function get_all_flash(): array
{
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Format date
 */
function format_date(?string $date, string $format = 'M d, Y'): string
{
    if (!$date) {
        return '';
    }
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function format_datetime(?string $datetime, string $format = 'M d, Y H:i'): string
{
    if (!$datetime) {
        return '';
    }
    return date($format, strtotime($datetime));
}

/**
 * Time ago format
 */
function time_ago(string $datetime): string
{
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return format_date($datetime);
    }
}

/**
 * Generate slug from string
 */
function generate_slug(string $string): string
{
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

/**
 * Truncate text
 */
function truncate(string $text, int $length = 100, string $suffix = '...'): string
{
    if (strlen($text) <= $length) {
        return $text;
    }
    return substr($text, 0, $length) . $suffix;
}

/**
 * Format number with commas
 */
function format_number(int|float $number): string
{
    return number_format($number);
}

/**
 * Format currency
 */
function format_currency(float $amount, string $currency = 'USD'): string
{
    $symbols = [
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
        'JPY' => '¥',
    ];
    $symbol = $symbols[$currency] ?? '$';
    return $symbol . number_format($amount, 2);
}

/**
 * Calculate discount percentage
 */
function calculate_discount_percentage(float $original, float $sale): float
{
    if ($original <= 0) {
        return 0;
    }
    return round((($original - $sale) / $original) * 100, 2);
}

/**
 * Get asset URL
 */
function asset(string $path): string
{
    $baseUrl = rtrim(getenv('APP_URL') ?: '', '/');
    return $baseUrl . '/assets/' . ltrim($path, '/');
}

/**
 * Get upload URL
 */
function upload_url(string $path): string
{
    $baseUrl = rtrim(getenv('APP_URL') ?: '', '/');
    return $baseUrl . '/uploads/' . ltrim($path, '/');
}

/**
 * Check if string contains
 */
function str_contains(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

/**
 * Start with check
 */
function starts_with(string $haystack, string $needle): bool
{
    return strncmp($haystack, $needle, strlen($needle)) === 0;
}

/**
 * End with check
 */
function ends_with(string $haystack, string $needle): bool
{
    return substr($haystack, -strlen($needle)) === $needle;
}

/**
 * Array get with default
 */
function array_get(array $array, string $key, mixed $default = null): mixed
{
    $keys = explode('.', $key);
    $value = $array;
    
    foreach ($keys as $k) {
        if (!isset($value[$k])) {
            return $default;
        }
        $value = $value[$k];
    }
    
    return $value;
}

/**
 * Is AJAX request
 */
function is_ajax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Get client IP
 */
function client_ip(): string
{
    return Security::getClientIp();
}

/**
 * Generate random string
 */
function random_string(int $length = 16): string
{
    return bin2hex(random_bytes($length / 2));
}

/**
 * Hash password
 */
function hash_password(string $password): string
{
    return Security::hashPassword($password);
}

/**
 * Verify password
 */
function verify_password(string $password, string $hash): bool
{
    return Security::verifyPassword($password, $hash);
}

/**
 * Send JSON response
 */
function json_response(mixed $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Error response
 */
function error_response(string $message, int $statusCode = 400): void
{
    json_response(['error' => $message], $statusCode);
}

/**
 * Success response
 */
function success_response(mixed $data = null, string $message = 'Success'): void
{
    json_response([
        'success' => true,
        'message' => $message,
        'data' => $data,
    ]);
}

/**
 * Log activity
 */
function log_activity(string $action, ?string $entityType = null, ?int $entityId = null, string $severity = 'info'): void
{
    try {
        $db = \App\Core\Database::getInstance()->getConnection();
        $sql = "INSERT INTO logs (user_id, action, entity_type, entity_id, ip_address, user_agent, severity) 
                VALUES (:user_id, :action, :entity_type, :entity_id, :ip, :agent, :severity)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            'user_id' => current_user_id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'ip' => client_ip(),
            'agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'severity' => $severity,
        ]);
    } catch (\Exception $e) {
        error_log("Log activity error: " . $e->getMessage());
    }
}

/**
 * Get setting value
 */
function setting(string $key, mixed $default = null): mixed
{
    static $settings = null;
    
    if ($settings === null) {
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->query("SELECT setting_key, setting_value FROM settings");
            $settings = [];
            while ($row = $stmt->fetch()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Exception $e) {
            $settings = [];
        }
    }
    
    return $settings[$key] ?? $default;
}

/**
 * Clear cache
 */
function clear_cache(): void
{
    $cacheDir = APP_ROOT . '/storage/cache';
    if (is_dir($cacheDir)) {
        $files = glob($cacheDir . '/*');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}

/**
 * Page view counter
 */
function increment_page_views(string $page): void
{
    // Could be implemented with database or file-based counting
    // For now, just log it
    error_log("Page view: {$page}");
}
