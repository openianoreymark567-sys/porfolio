<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Skill.php';
require_once __DIR__ . '/../classes/Auth.php';

$skill = new Skill();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            $data = $skill->findById($id);
        } else if (isset($_GET['grouped'])) {
            $data = $skill->getGroupedByCategory();
        } else if (isset($_GET['proficiency'])) {
            $data = $skill->getByProficiency($_GET['proficiency']);
        } else {
            $data = $skill->findAll();
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $newId = $skill->create($input);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $skill->updateById($id, $input);
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $skill->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
