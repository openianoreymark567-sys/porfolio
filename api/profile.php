<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Profile.php';
require_once __DIR__ . '/../classes/Auth.php';

$profile = new Profile();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $data = $profile->getProfile();
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $result = $profile->updateOrCreate($input, $input['user_id'] ?? null);
        echo json_encode(['success' => true, 'id' => $result]);
        break;
    default:
        echo json_encode(['error' => 'Method not allowed']);
}
