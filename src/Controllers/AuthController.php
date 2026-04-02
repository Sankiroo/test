<?php
/**
 * CouponHub - Auth Controller
 * Handles user authentication (login, register, password reset)
 */

namespace App\Controllers;

use App\Models\User;
use App\Helpers\Security;

class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Show login page
     */
    public function showLogin(): void
    {
        if (is_logged_in()) {
            $this->redirect('/profile');
        }

        $data = [
            'title' => 'Login - ' . setting('site_name', 'CouponHub'),
            'meta_description' => 'Login to your CouponHub account to access saved coupons and exclusive deals.',
        ];

        $this->view('pages.auth.login', $data);
    }

    /**
     * Process login
     */
    public function login(): void
    {
        // Validate CSRF
        if (!$this->validateCsrf()) {
            $this->jsonError('Invalid request', 403);
        }

        // Rate limiting check
        $ip = client_ip();
        if (!Security::checkRateLimit('login_' . $ip, 5, 900)) {
            $this->jsonError('Too many login attempts. Please try again in 15 minutes.');
        }

        $email = filter_var($this->postInput('email'), FILTER_SANITIZE_EMAIL);
        $password = $this->postInput('password');
        $remember = $this->postInput('remember') === 'on';

        // Validation
        $errors = [];

        if (!$this->validateEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (empty($password)) {
            $errors[] = 'Password is required.';
        }

        if (!empty($errors)) {
            if ($this->isAjax()) {
                $this->jsonError(implode(' ', $errors));
            }
            $this->setFlash('error', implode(' ', $errors));
            $this->back();
        }

        // Find user
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            $this->handleFailedLogin($ip, $email);
            $this->jsonError('Invalid email or password.');
        }

        // Check if account is locked
        if ($this->userModel->isLocked($user['id'])) {
            $this->jsonError('Account is temporarily locked. Please try again later.');
        }

        // Verify password
        if (!verify_password($password, $user['password_hash'])) {
            $this->handleFailedLogin($ip, $email);
            $this->jsonError('Invalid email or password.');
        }

        // Check if account is active
        if (!$user['is_active']) {
            $this->jsonError('Your account has been deactivated. Please contact support.');
        }

        // Check if banned
        if ($user['is_banned']) {
            $this->jsonError('Your account has been banned. Reason: ' . ($user['ban_reason'] ?? 'Unknown'));
        }

        // Login successful
        $this->handleSuccessfulLogin($user, $remember, $ip);

        log_activity('user_login', 'user', $user['id'], 'info');

        if ($this->isAjax()) {
            $this->jsonSuccess(['redirect_url' => '/profile'], 'Login successful!');
        }

        $this->redirect('/profile');
    }

    /**
     * Handle failed login attempt
     */
    private function handleFailedLogin(string $ip, string $email): void
    {
        $user = $this->userModel->findByEmail($email);
        
        if ($user) {
            $this->userModel->incrementFailedAttempts($user['id']);
            
            // Log attempt
            $this->logLoginAttempt($user['id'], $ip, false);
        } else {
            // Log attempt for unknown user
            $this->logLoginAttempt(null, $ip, false, $email);
        }
    }

    /**
     * Handle successful login
     */
    private function handleSuccessfulLogin(array $user, bool $remember, string $ip): void
    {
        // Regenerate session ID
        session_regenerate_id(true);

        // Set session data
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['is_admin'] = $user['role_id'] == 1;
        $_SESSION['user_data'] = $user;

        // Update last login
        $this->userModel->updateLastLogin($user['id'], $ip);

        // Log successful attempt
        $this->logLoginAttempt($user['id'], $ip, true);

        // Remember me functionality
        if ($remember) {
            $token = bin2hex(random_bytes(32));
            setcookie('remember_token', $token, time() + (86400 * 30), '/', '', isset($_SERVER['HTTPS']), true);
            
            // Store token in database (simplified - should use dedicated table)
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare("UPDATE users SET remember_token = :token WHERE id = :id");
            $stmt->execute(['token' => hash('sha256', $token), 'id' => $user['id']]);
        }
    }

    /**
     * Log login attempt
     */
    private function logLoginAttempt(?int $userId, string $ip, bool $success, ?string $email = null): void
    {
        try {
            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare(
                "INSERT INTO login_attempts (user_id, ip_address, email, success, user_agent, created_at) 
                 VALUES (:user_id, :ip, :email, :success, :agent, NOW())"
            );
            $stmt->execute([
                'user_id' => $userId,
                'ip' => $ip,
                'email' => $email,
                'success' => $success ? 1 : 0,
                'agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);
        } catch (\Exception $e) {
            error_log("Login attempt logging error: " . $e->getMessage());
        }
    }

    /**
     * Show registration page
     */
    public function showRegister(): void
    {
        if (is_logged_in()) {
            $this->redirect('/profile');
        }

        // Check if registration is enabled
        if (!setting('registration_enabled', true)) {
            $this->setFlash('error', 'Registration is currently disabled.');
            $this->redirect('/login');
        }

        $data = [
            'title' => 'Register - ' . setting('site_name', 'CouponHub'),
            'meta_description' => 'Create a free CouponHub account to save your favorite coupons and get exclusive deals.',
        ];

        $this->view('pages.auth.register', $data);
    }

    /**
     * Process registration
     */
    public function register(): void
    {
        if (!$this->validateCsrf()) {
            $this->jsonError('Invalid request', 403);
        }

        // Check if registration is enabled
        if (!setting('registration_enabled', true)) {
            $this->jsonError('Registration is currently disabled.');
        }

        $username = trim($this->postInput('username'));
        $email = filter_var($this->postInput('email'), FILTER_SANITIZE_EMAIL);
        $password = $this->postInput('password');
        $passwordConfirm = $this->postInput('password_confirm');
        $newsletter = $this->postInput('newsletter') === 'on';

        // Validation
        $errors = [];

        // Username validation
        if (empty($username) || strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters long.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $errors[] = 'Username can only contain letters, numbers, and underscores.';
        } elseif ($this->userModel->findByUsername($username)) {
            $errors[] = 'This username is already taken.';
        }

        // Email validation
        if (!$this->validateEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->userModel->findByEmail($email)) {
            $errors[] = 'This email is already registered.';
        }

        // Password validation
        $passwordValidation = Security::validatePasswordStrength($password);
        if (!$passwordValidation['valid']) {
            $errors = array_merge($errors, $passwordValidation['errors']);
        }

        // Password confirmation
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if (!empty($errors)) {
            if ($this->isAjax()) {
                $this->jsonError(implode(' ', $errors));
            }
            $this->setFlash('error', implode(' ', $errors));
            $this->back();
        }

        // Create user
        $db = \App\Core\Database::getInstance()->getConnection();
        $db->beginTransaction();

        try {
            $userId = $this->userModel->create([
                'role_id' => 2, // Regular user
                'username' => $username,
                'email' => $email,
                'password_hash' => hash_password($password),
                'newsletter_subscribed' => $newsletter ? 1 : 0,
            ]);

            if (!$userId) {
                throw new \Exception('Failed to create user account.');
            }

            // Create email verification token
            $token = bin2hex(random_bytes(32));
            $stmt = $db->prepare(
                "INSERT INTO email_verifications (user_id, token, expires_at, created_at) 
                 VALUES (:user_id, :token, DATE_ADD(NOW(), INTERVAL 24 HOUR), NOW())"
            );
            $stmt->execute([
                'user_id' => $userId,
                'token' => $token,
            ]);

            $db->commit();

            // Send verification email (implement email sending)
            // $this->sendVerificationEmail($userId, $email, $token);

            log_activity('user_register', 'user', $userId, 'info');

            // Auto-login after registration
            $user = $this->userModel->find($userId);
            $this->handleSuccessfulLogin($user, false, client_ip());

            $this->setFlash('success', 'Registration successful! Please check your email to verify your account.');
            
            if ($this->isAjax()) {
                $this->jsonSuccess(['redirect_url' => '/profile']);
            }
            
            $this->redirect('/profile');

        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Registration error: " . $e->getMessage());
            $this->jsonError('Registration failed. Please try again.');
        }
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        if (is_logged_in()) {
            log_activity('user_logout', 'user', current_user_id(), 'info');
        }

        // Clear session
        $_SESSION = [];
        session_destroy();

        // Clear remember cookie
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
        }

        // Regenerate session
        session_start();
        session_regenerate_id(true);

        $this->setFlash('success', 'You have been logged out successfully.');
        $this->redirect('/');
    }

    /**
     * Show forgot password page
     */
    public function showForgotPassword(): void
    {
        $data = [
            'title' => 'Forgot Password - ' . setting('site_name', 'CouponHub'),
        ];

        $this->view('pages.auth.forgot-password', $data);
    }

    /**
     * Process forgot password request
     */
    public function forgotPassword(): void
    {
        if (!$this->validateCsrf()) {
            $this->jsonError('Invalid request', 403);
        }

        $email = filter_var($this->postInput('email'), FILTER_SANITIZE_EMAIL);

        if (!$this->validateEmail($email)) {
            $this->jsonError('Please enter a valid email address.');
        }

        $user = $this->userModel->findByEmail($email);

        // Always show success message to prevent email enumeration
        $message = 'If an account exists with that email, you will receive a password reset link shortly.';

        if ($user) {
            // Generate reset token
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $db = \App\Core\Database::getInstance()->getConnection();
            $stmt = $db->prepare(
                "INSERT INTO password_resets (user_id, token, expires_at, created_at) 
                 VALUES (:user_id, :token, :expires, NOW())"
            );
            $stmt->execute([
                'user_id' => $user['id'],
                'token' => $token,
                'expires' => $expiresAt,
            ]);

            // Send reset email (implement email sending)
            // $this->sendPasswordResetEmail($user, $token);

            log_activity('password_reset_requested', 'user', $user['id'], 'info');
        }

        $this->setFlash('success', $message);
        
        if ($this->isAjax()) {
            $this->jsonSuccess(null, $message);
        }
        
        $this->redirect('/forgot-password');
    }

    /**
     * Show reset password page
     */
    public function showResetPassword(string $token): void
    {
        // Verify token exists and is not expired
        $db = \App\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "SELECT pr.*, u.email FROM password_resets pr 
             JOIN users u ON pr.user_id = u.id 
             WHERE pr.token = :token AND pr.used = 0 AND pr.expires_at > NOW() LIMIT 1"
        );
        $stmt->execute(['token' => $token]);
        $reset = $stmt->fetch();

        if (!$reset) {
            $this->setFlash('error', 'Invalid or expired password reset token.');
            $this->redirect('/forgot-password');
        }

        $data = [
            'title' => 'Reset Password - ' . setting('site_name', 'CouponHub'),
            'token' => $token,
        ];

        $this->view('pages.auth.reset-password', $data);
    }

    /**
     * Process password reset
     */
    public function resetPassword(): void
    {
        if (!$this->validateCsrf()) {
            $this->jsonError('Invalid request', 403);
        }

        $token = $this->postInput('token');
        $password = $this->postInput('password');
        $passwordConfirm = $this->postInput('password_confirm');

        // Validate password
        $passwordValidation = Security::validatePasswordStrength($password);
        if (!$passwordValidation['valid']) {
            $this->jsonError(implode(' ', $passwordValidation['errors']));
        }

        if ($password !== $passwordConfirm) {
            $this->jsonError('Passwords do not match.');
        }

        $db = \App\Core\Database::getInstance()->getConnection();
        $db->beginTransaction();

        try {
            // Get reset record
            $stmt = $db->prepare(
                "SELECT * FROM password_resets 
                 WHERE token = :token AND used = 0 AND expires_at > NOW() LIMIT 1"
            );
            $stmt->execute(['token' => $token]);
            $reset = $stmt->fetch();

            if (!$reset) {
                throw new \Exception('Invalid or expired token.');
            }

            // Update password
            $stmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $stmt->execute([
                'hash' => hash_password($password),
                'id' => $reset['user_id'],
            ]);

            // Mark token as used
            $stmt = $db->prepare("UPDATE password_resets SET used = 1 WHERE id = :id");
            $stmt->execute(['id' => $reset['id']]);

            $db->commit();

            log_activity('password_reset_completed', 'user', $reset['user_id'], 'info');

            $this->setFlash('success', 'Password reset successful! You can now login with your new password.');
            $this->redirect('/login');

        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Password reset error: " . $e->getMessage());
            $this->jsonError('Password reset failed. Please try again.');
        }
    }

    /**
     * Verify email
     */
    public function verifyEmail(string $token): void
    {
        $db = \App\Core\Database::getInstance()->getConnection();

        try {
            // Find verification record
            $stmt = $db->prepare(
                "SELECT * FROM email_verifications 
                 WHERE token = :token AND verified = 0 AND expires_at > NOW() LIMIT 1"
            );
            $stmt->execute(['token' => $token]);
            $verification = $stmt->fetch();

            if (!$verification) {
                $this->setFlash('error', 'Invalid or expired verification token.');
                $this->redirect('/');
                return;
            }

            // Mark as verified
            $stmt = $db->prepare("UPDATE email_verifications SET verified = 1 WHERE id = :id");
            $stmt->execute(['id' => $verification['id']]);

            // Update user
            $stmt = $db->prepare("UPDATE users SET email_verified_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $verification['user_id']]);

            log_activity('email_verified', 'user', $verification['user_id'], 'info');

            $this->setFlash('success', 'Email verified successfully!');
            $this->redirect('/profile');

        } catch (\Exception $e) {
            error_log("Email verification error: " . $e->getMessage());
            $this->setFlash('error', 'Email verification failed.');
            $this->redirect('/');
        }
    }
}
