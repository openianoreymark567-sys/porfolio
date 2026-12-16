<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$base = Config::getInstance()->getBasePath();

function json_out($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) $data = $_POST;

    switch ($action) {
        case 'login':
            if (empty($data['email']) || empty($data['password'])) {
                json_out(['success' => false, 'error' => 'Email and password are required'], 422);
            }
            $result = $auth->login($data['email'], $data['password'], !empty($data['remember']));
            if ($result['success']) $result['csrf_token'] = Auth::csrfToken();
            json_out($result, $result['success'] ? 200 : 401);

        case 'register':
            // Public self-registration is disabled: only an admin can create accounts.
            $auth->requireAdminApi();
            if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
                json_out(['success' => false, 'error' => 'Name, email and password are required'], 422);
            }
            json_out($auth->register($data['name'], $data['email'], $data['password'], $data['username'] ?? null));

        case 'logout':
            $isForm = !empty($_POST);
            if ($auth->isLoggedIn() && !Auth::verifyCsrf()) {
                if ($isForm) { header('Location: ' . $base . '/dashboard/'); exit; }
                json_out(['success' => false, 'error' => 'Invalid CSRF token'], 419);
            }
            $auth->logout();
            if ($isForm) {
                header('Location: ' . $base . '/dashboard/login.php?logged_out=1');
                exit;
            }
            json_out(['success' => true]);

        default:
            json_out(['success' => false, 'error' => 'Invalid action'], 400);
    }
}

if ($method === 'GET') {
    if ($action === 'check') {
        json_out([
            'logged_in' => $auth->isLoggedIn(),
            'is_admin' => $auth->isAdmin(),
            'user' => $auth->getUser()
        ]);
    }
    if ($action === 'logout') {
        // Logging out must be a POST (protects against cross-site logout links).
        header('Location: ' . $base . '/dashboard/');
        exit;
    }
    json_out(['success' => false, 'error' => 'Invalid action'], 400);
}

json_out(['success' => false, 'error' => 'Method not allowed'], 405);
