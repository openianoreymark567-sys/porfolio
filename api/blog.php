<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Blog.php';
require_once __DIR__ . '/../classes/Auth.php';

$blog = new Blog();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        if ($id) {
            $data = $blog->findById($id);
        } else if (isset($_GET['published'])) {
            $data = $blog->getPublished();
        } else if (isset($_GET['slug'])) {
            $data = $blog->findBySlug($_GET['slug']);
        } else {
            $data = $blog->findAll();
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        if (empty($input['slug'])) {
            $input['slug'] = $blog->generateSlug($input['title']);
        }
        if ($input['is_published']) {
            $input['published_at'] = date('Y-m-d H:i:s');
        }
        $newId = $blog->create($input);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $blog->updateById($id, $input);
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $blog->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
