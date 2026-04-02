<?php
/**
 * CouponHub - Security Helper Class
 * 
 * Provides security functions for CSRF, XSS prevention, password hashing, etc.
 */

namespace App\Helpers;

class Security
{
    /**
     * Generate CSRF token
     */
    public static function generateCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Verify CSRF token
     */
    public static function verifyCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }

        // Check token expiration (2 hours)
        if (isset($_SESSION['csrf_token_time']) && (time() - $_SESSION['csrf_token_time']) > 7200) {
            self::regenerateCsrfToken();
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Regenerate CSRF token
     */
    public static function regenerateCsrfToken(): void
    {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        self::generateCsrfToken();
    }

    /**
     * Get CSRF token HTML input field
     */
    public static function csrfField(): string
    {
        $token = self::generateCsrfToken();
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Escape output to prevent XSS
     */
    public static function escape(?string $string): string
    {
        if ($string === null) {
            return '';
        }
        return htmlspecialchars($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Escape array of strings
     */
    public static function escapeArray(array $array): array
    {
        return array_map(function ($value) {
            return is_array($value) ? self::escapeArray($value) : self::escape($value);
        }, $array);
    }

    /**
     * Hash password securely
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3,
        ]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Check if password needs rehash
     */
    public static function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3,
        ]);
    }

    /**
     * Validate password strength
     */
    public static function validatePasswordStrength(string $password): array
    {
        $errors = [];
        $config = require APP_ROOT . '/src/Config/config.php';
        $security = $config['security'];

        if (strlen($password) < $security['password_min_length']) {
            $errors[] = "Password must be at least {$security['password_min_length']} characters long.";
        }

        if ($security['password_require_uppercase'] && !preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter.";
        }

        if ($security['password_require_lowercase'] && !preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter.";
        }

        if ($security['password_require_numbers'] && !preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number.";
        }

        if ($security['password_require_special'] && !preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
            $errors[] = "Password must contain at least one special character.";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Generate secure random token
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Sanitize input data
     */
    public static function sanitizeInput(string $input): string
    {
        $input = trim($input);
        $input = stripslashes($input);
        $input = self::escape($input);
        return $input;
    }

    /**
     * Sanitize array of inputs
     */
    public static function sanitizeInputArray(array $inputs): array
    {
        return array_map(function ($value) {
            return is_array($value) ? self::sanitizeInputArray($value) : self::sanitizeInput($value);
        }, $inputs);
    }

    /**
     * Validate email address
     */
    public static function validateEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate URL
     */
    public static function validateUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Validate IP address
     */
    public static function validateIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }

    /**
     * Get client IP address
     */
    public static function getClientIp(): string
    {
        $ipKeys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = explode(',', $_SERVER[$key])[0];
                if (self::validateIp(trim($ip))) {
                    return trim($ip);
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Set secure headers
     */
    public static function setSecurityHeaders(): void
    {
        // Prevent clickjacking
        header('X-Frame-Options: SAMEORIGIN');
        
        // Prevent MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // XSS Protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
        
        // Content Security Policy
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://www.google.com https://www.gstatic.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:;");
        
        // Permissions Policy
        header("Permissions-Policy: geolocation=(), microphone=(), camera=()");
        
        // HSTS (only on HTTPS)
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    /**
     * Validate file upload
     */
    public static function validateFileUpload(array $file, array $allowedTypes = null): array
    {
        $config = require APP_ROOT . '/src/Config/config.php';
        $security = $config['security'];
        
        $allowedTypes = $allowedTypes ?? $security['allowed_file_types'];
        $maxSize = $security['max_file_size'];

        $result = [
            'valid' => true,
            'errors' => [],
            'filename' => '',
            'extension' => '',
        ];

        // Check if file was uploaded without errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $result['valid'] = false;
            $result['errors'][] = 'File upload error occurred.';
            return $result;
        }

        // Check file size
        if ($file['size'] > $maxSize) {
            $result['valid'] = false;
            $result['errors'][] = 'File size exceeds maximum allowed size.';
        }

        // Get file extension
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Validate file extension
        if (!in_array($extension, $allowedTypes)) {
            $result['valid'] = false;
            $result['errors'][] = 'File type not allowed.';
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
        ];

        if (!in_array($mimeType, $allowedMimeTypes) || !in_array($extension, array_keys($allowedMimeTypes))) {
            $result['valid'] = false;
            $result['errors'][] = 'Invalid file type detected.';
        }

        $result['filename'] = pathinfo($file['name'], PATHINFO_FILENAME);
        $result['extension'] = $extension;

        return $result;
    }

    /**
     * Generate secure filename
     */
    public static function generateSecureFilename(string $originalName): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $basename = bin2hex(random_bytes(16));
        return $basename . '.' . $extension;
    }

    /**
     * Rate limiting check
     */
    public static function checkRateLimit(string $identifier, int $maxAttempts, int $timeWindow): bool
    {
        $key = 'rate_limit_' . md5($identifier);
        $now = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['count' => 1, 'reset' => $now + $timeWindow];
            return true;
        }

        $data = $_SESSION[$key];

        if ($now > $data['reset']) {
            $_SESSION[$key] = ['count' => 1, 'reset' => $now + $timeWindow];
            return true;
        }

        if ($data['count'] >= $maxAttempts) {
            return false;
        }

        $_SESSION[$key]['count']++;
        return true;
    }

    /**
     * Get remaining rate limit attempts
     */
    public static function getRateLimitRemaining(string $identifier, int $maxAttempts, int $timeWindow): int
    {
        $key = 'rate_limit_' . md5($identifier);
        $now = time();

        if (!isset($_SESSION[$key])) {
            return $maxAttempts;
        }

        $data = $_SESSION[$key];

        if ($now > $data['reset']) {
            return $maxAttempts;
        }

        return max(0, $maxAttempts - $data['count']);
    }
}
