<?php
/**
 * CouponHub - Base Controller Class
 */

namespace App\Controllers;

abstract class Controller
{
    /**
     * Render a view with data
     */
    protected function view(string $view, array $data = []): void
    {
        extract($data);
        
        $viewPath = APP_ROOT . '/Views/' . str_replace('.', '/', $view) . '.php';
        
        if (!file_exists($viewPath)) {
            throw new \Exception("View not found: {$view}");
        }
        
        require $viewPath;
    }

    /**
     * Render admin view with layout
     */
    protected function adminView(string $view, array $data = []): void
    {
        extract($data);
        
        $contentPath = APP_ROOT . '/Views/admin/' . str_replace('.', '/', $view) . '.php';
        
        if (!file_exists($contentPath)) {
            throw new \Exception("Admin view not found: {$view}");
        }
        
        require APP_ROOT . '/Views/admin/layout.php';
    }

    /**
     * Return JSON response
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Return error JSON response
     */
    protected function jsonError(string $message, int $statusCode = 400): void
    {
        $this->json(['error' => $message], $statusCode);
    }

    /**
     * Return success JSON response
     */
    protected function jsonSuccess(mixed $data = null, string $message = 'Success'): void
    {
        $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * Redirect to URL
     */
    protected function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }

    /**
     * Redirect back
     */
    protected function back(): void
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $this->redirect($referer);
    }

    /**
     * Set flash message
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'][$type] = $message;
    }

    /**
     * Validate CSRF token
     */
    protected function validateCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? '';
        return \App\Helpers\Security::verifyCsrfToken($token);
    }

    /**
     * Require CSRF validation
     */
    protected function requireCsrf(): void
    {
        if (!$this->validateCsrf()) {
            http_response_code(403);
            $this->jsonError('Invalid CSRF token', 403);
        }
    }

    /**
     * Check if request is AJAX
     */
    protected function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Get validated input
     */
    protected function getInput(string $key, mixed $default = null): mixed
    {
        return $_REQUEST[$key] ?? $default;
    }

    /**
     * Get POST input
     */
    protected function postInput(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Get GET input
     */
    protected function getInputParam(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Validate required fields
     */
    protected function validateRequired(array $fields, array $data): array
    {
        $errors = [];
        foreach ($fields as $field) {
            if (empty($data[$field])) {
                $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
            }
        }
        return $errors;
    }

    /**
     * Validate email
     */
    protected function validateEmail(?string $email): bool
    {
        return $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Sanitize output
     */
    protected function sanitize(?string $string): string
    {
        return \App\Helpers\Security::escape($string);
    }
}
