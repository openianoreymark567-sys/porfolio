<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Resource.php';
require_once __DIR__ . '/../classes/Auth.php';

$resource = new Resource();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        $isAdmin = (new Auth())->isAdmin();
        if ($id) {
            $data = $resource->findById($id);
            if ($data && !$isAdmin && empty($data['is_public'])) $data = null;
        } else if (isset($_GET['public'])) {
            $data = $resource->getPublic();
        } else {
            $data = $isAdmin ? $resource->findAll() : $resource->getPublic();
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $newId = $resource->create($input);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $resource->updateById($id, $input);
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $resource->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
