<?php
require_once __DIR__ . '/Database.php';

class Auth {
    const MAX_ATTEMPTS = 5;       // failed logins allowed...
    const LOCKOUT_MINUTES = 10;   // ...within this window, per IP

    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
        self::startSession();
    }

    public static function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            ]);
            session_start();
        }
    }

    // ------------------------------------------------------------------
    // Login / logout
    // ------------------------------------------------------------------

    public function login($email, $password, $remember = false) {
        $email = trim((string)$email);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $wait = $this->lockoutSecondsRemaining($ip);
        if ($wait > 0) {
            return [
                'success' => false,
                'locked' => true,
                'message' => 'Too many failed attempts. Please try again in ' . ceil($wait / 60) . ' minute(s).'
            ];
        }

        $user = $this->db->fetch("SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1", [$email, $email]);

        if ($user && password_verify((string)$password, $user['password'])) {
            if (!(int)$user['is_active']) {
                return ['success' => false, 'message' => 'This account is disabled. Contact the administrator.'];
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['last_activity'] = time();
            unset($_SESSION['csrf_token']);

            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $this->db->query("UPDATE users SET password = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }

            if ($remember) {
                // Keep the session cookie for 30 days
                $params = session_get_cookie_params();
                setcookie(session_name(), session_id(), [
                    'expires' => time() + 60 * 60 * 24 * 30,
                    'path' => $params['path'],
                    'httponly' => true,
                    'samesite' => 'Lax',
                    'secure' => $params['secure'],
                ]);
                $_SESSION['remember'] = true;
            }

            $this->db->query("UPDATE users SET last_login_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $user['id']]);
            $this->logActivity($user['id'], 'login', 'Signed in from ' . $ip);

            unset($user['password'], $user['remember_token']);
            return ['success' => true, 'user' => $user];
        }

        $this->logActivity($user['id'] ?? null, 'login_failed', 'Failed sign-in attempt for "' . mb_substr($email, 0, 100) . '"');
        $left = self::MAX_ATTEMPTS - $this->recentFailures($ip);
        $msg = 'Incorrect email or password.';
        if ($left > 0 && $left <= 2) {
            $msg .= " {$left} attempt" . ($left === 1 ? '' : 's') . ' left before a temporary lockout.';
        }
        return ['success' => false, 'message' => $msg];
    }

    private function recentFailures($ip) {
        try {
            $row = $this->db->fetch(
                "SELECT COUNT(*) AS c FROM tbl_activity_log
                 WHERE action = 'login_failed' AND ip_address = ?
                   AND created_at > ?
                   AND created_at > COALESCE((SELECT MAX(created_at) FROM tbl_activity_log WHERE action = 'login' AND ip_address = ?), '1970-01-01')",
                [$ip, date('Y-m-d H:i:s', time() - self::LOCKOUT_MINUTES * 60), $ip]
            );
            return (int)($row['c'] ?? 0);
        } catch (Exception $e) {
            return 0;
        }
    }

    private function lockoutSecondsRemaining($ip) {
        if ($this->recentFailures($ip) < self::MAX_ATTEMPTS) return 0;
        $row = $this->db->fetch(
            "SELECT MAX(created_at) AS last FROM tbl_activity_log WHERE action = 'login_failed' AND ip_address = ?",
            [$ip]
        );
        $last = strtotime($row['last'] ?? 'now');
        return max(0, $last + self::LOCKOUT_MINUTES * 60 - time());
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->logActivity($_SESSION['user_id'], 'logout', 'Signed out');
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        return ['success' => true];
    }

    public function register($name, $email, $password, $username = null) {
        $existing = $this->db->fetch("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            return ['success' => false, 'message' => 'Email already registered'];
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $userId = $this->db->insert('users', [
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => $hashedPassword,
            'role' => 'user',
            'is_active' => 1
        ]);

        return ['success' => true, 'user_id' => $userId];
    }

    // ------------------------------------------------------------------
    // State
    // ------------------------------------------------------------------

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function isAdmin() {
        return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
    }

    public function getUser() {
        if (!$this->isLoggedIn()) return null;
        $user = $this->db->fetch("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
        if ($user) unset($user['password'], $user['remember_token']);
        return $user;
    }

    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    // ------------------------------------------------------------------
    // CSRF protection
    // ------------------------------------------------------------------

    public static function csrfToken() {
        self::startSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function csrfField() {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(self::csrfToken()) . '">';
    }

    public static function verifyCsrf() {
        $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($sent) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
    }

    // ------------------------------------------------------------------
    // Guards
    // ------------------------------------------------------------------

    private function basePath() {
        return Config::getInstance()->getBasePath();
    }

    private function isAjax() {
        return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
    }

    /**
     * Dashboard guard: redirects to the login page when signed out, and rejects
     * POST requests that do not carry a valid CSRF token.
     */
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            if ($this->isAjax()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Your session has expired. Please sign in again.']);
                exit;
            }
            $redirect = $_SERVER['REQUEST_METHOD'] === 'GET' ? '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '') : '?expired=1';
            header('Location: ' . $this->basePath() . '/dashboard/login.php' . $redirect);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !self::verifyCsrf()) {
            if ($this->isAjax()) {
                http_response_code(419);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Security token expired. Please reload the page and try again.']);
                exit;
            }
            $back = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
            header('Location: ' . $back . '?error=csrf');
            exit;
        }
    }

    public function requireAdmin() {
        $this->requireAuth();
        if (!$this->isAdmin()) {
            if ($this->isAjax()) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Admin access required.']);
                exit;
            }
            header('Location: ' . $this->basePath() . '/dashboard/?error=forbidden');
            exit;
        }
    }

    /** Guard for JSON API endpoints: always answers with JSON, never a redirect. */
    public function requireAdminApi() {
        $fail = function ($code, $msg) {
            http_response_code($code);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => $msg]);
            exit;
        };
        if (!$this->isLoggedIn()) $fail(401, 'Unauthorized');
        if (!$this->isAdmin()) $fail(403, 'Admin access required');
        if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD', 'OPTIONS'], true) && !self::verifyCsrf()) {
            $fail(419, 'Invalid or missing CSRF token');
        }
    }

    public function logActivity($userId, $action, $description) {
        try {
            $this->db->insert('tbl_activity_log', [
                'user_id' => $userId,
                'action' => $action,
                'description' => $description,
                'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (Exception $e) {
            // Activity logging is non-critical
        }
    }
}
