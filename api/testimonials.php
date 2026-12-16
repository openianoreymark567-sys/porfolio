<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Testimonial.php';
require_once __DIR__ . '/../classes/Auth.php';

$test = new Testimonial();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        $data = $id ? $test->findById($id) : $test->findAll();
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $newId = $test->create($input);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $test->updateById($id, $input);
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $test->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
