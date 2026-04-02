<?php
/**
 * CouponHub - Simple Router Class
 */

namespace App;

class Router
{
    private array $routes = [];
    private array $middleware = [];
    
    /**
     * Register GET route
     */
    public function get(string $path, callable|array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Register POST route
     */
    public function post(string $path, callable|array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Register PUT route
     */
    public function put(string $path, callable|array $handler): void
    {
        $this->addRoute('PUT', $path, $handler);
    }

    /**
     * Register DELETE route
     */
    public function delete(string $path, callable|array $handler): void
    {
        $this->addRoute('DELETE', $path, $handler);
    }

    /**
     * Add route to collection
     */
    private function addRoute(string $method, string $path, callable|array $handler): void
    {
        $path = trim($path, '/');
        if ($path === '') {
            $path = '/';
        }
        
        $this->routes[$method][$path] = [
            'handler' => $handler,
            'pattern' => $this->convertToRegex($path),
        ];
    }

    /**
     * Convert route path to regex pattern
     */
    private function convertToRegex(string $path): string
    {
        // Replace {param} with named capture group
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Register middleware
     */
    public function middleware(string $name, callable $callback): void
    {
        $this->middleware[$name] = $callback;
    }

    /**
     * Dispatch request to appropriate handler
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = trim($uri, '/');
        if ($uri === '') {
            $uri = '/';
        }

        // Check for matching route
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $path => $route) {
                if (preg_match($route['pattern'], $uri, $matches)) {
                    // Remove numeric keys and keep named parameters
                    $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                    
                    // Handle controller@method syntax
                    if (is_array($route['handler'])) {
                        [$controllerClass, $action] = $route['handler'];
                        
                        if (!class_exists($controllerClass)) {
                            http_response_code(500);
                            echo "Controller not found: {$controllerClass}";
                            return;
                        }
                        
                        $controller = new $controllerClass();
                        
                        // Call action method with params
                        call_user_func_array([$controller, $action], $params);
                        return;
                    }
                    
                    // Handle callable
                    if (is_callable($route['handler'])) {
                        call_user_func_array($route['handler'], $params);
                        return;
                    }
                }
            }
        }

        // No route found - 404
        http_response_code(404);
        
        // Try to serve static file first
        $staticPath = APP_ROOT . '/public' . '/' . $uri;
        if (file_exists($staticPath) && is_file($staticPath)) {
            $mimeType = mime_content_type($staticPath);
            header("Content-Type: {$mimeType}");
            readfile($staticPath);
            return;
        }
        
        // Show 404 page
        $this->show404();
    }

    /**
     * Show 404 page
     */
    private function show404(): void
    {
        if (file_exists(APP_ROOT . '/Views/errors/404.php')) {
            http_response_code(404);
            require APP_ROOT . '/Views/errors/404.php';
        } else {
            echo '<h1>404 - Page Not Found</h1>';
            echo '<p>The page you are looking for does not exist.</p>';
            echo '<a href="/">Go Home</a>';
        }
        exit;
    }

    /**
     * Get all registered routes
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
