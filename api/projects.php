<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Project.php';
require_once __DIR__ . '/../classes/Auth.php';

$project = new Project();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        $isAdmin = (new Auth())->isAdmin();
        if ($id) {
            $data = $project->findById($id);
            if ($data && !$isAdmin && empty($data['is_published'])) $data = null;
        } else if (isset($_GET['published'])) {
            $data = $project->getPublished();
        } else if (isset($_GET['slug'])) {
            $data = $project->findBySlug($_GET['slug']);
        } else {
            $data = $isAdmin ? $project->findAll() : $project->getPublished();
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (empty($input['slug'])) {
            $input['slug'] = $project->generateSlug($input['title']);
        }
        if (isset($input['tags']) && is_array($input['tags'])) {
            $input['tags'] = json_encode($input['tags']);
        }
        if (isset($input['gallery_images']) && is_array($input['gallery_images'])) {
            $input['gallery_images'] = json_encode($input['gallery_images']);
        }
        $newId = $project->create($input);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (isset($input['tags']) && is_array($input['tags'])) {
            $input['tags'] = json_encode($input['tags']);
        }
        $project->updateById($id, $input);
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $project->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
