<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Gallery.php';
require_once __DIR__ . '/../classes/Auth.php';

$gallery = new Gallery();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            $data = $gallery->findById($id);
        } else if (isset($_GET['type'])) {
            $data = $gallery->getByType($_GET['type']);
        } else if (isset($_GET['category'])) {
            $data = $gallery->getByCategory($_GET['category']);
        } else {
            $data = $gallery->findAll();
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $newId = $gallery->create($input);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $gallery->updateById($id, $input);
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $gallery->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
