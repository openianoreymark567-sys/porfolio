<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Contact.php';
require_once __DIR__ . '/../classes/Auth.php';

$contact = new Contact();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

switch ($method) {
    case 'GET':
        $auth = new Auth();
        if (!$auth->isLoggedIn()) {
            echo json_encode(['error' => 'Unauthorized']);
            break;
        }
        if ($id) {
            $data = $contact->findById($id);
        } else if (isset($_GET['stats'])) {
            $data = $contact->getStats();
        } else if (isset($_GET['unread'])) {
            $data = $contact->getUnread();
        } else {
            $data = $contact->findAll();
        }
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    case 'POST':
        $input = json_decode(file_get_contents('php://input'), true);
        if (empty($input['name']) || empty($input['email']) || empty($input['subject']) || empty($input['body'])) {
            echo json_encode(['error' => 'Name, email, subject and message are required']);
            break;
        }
        if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['error' => 'Invalid email format']);
            break;
        }
        // Store plain text (escaping happens when it is displayed) and only known fields
        $newId = $contact->create([
            'name' => mb_substr(strip_tags(trim($input['name'])), 0, 255),
            'email' => mb_substr(trim($input['email']), 0, 255),
            'subject' => mb_substr(strip_tags(trim($input['subject'])), 0, 255),
            'body' => mb_substr(trim($input['body']), 0, 5000),
            'is_read' => 0,
        ]);
        echo json_encode(['success' => true, 'id' => $newId]);
        break;
    case 'PUT':
        $auth = new Auth();
        $auth->requireAdminApi();
        $input = json_decode(file_get_contents('php://input'), true);
        $contact->updateById($id, array_intersect_key($input ?: [], ['is_read' => 1]));
        echo json_encode(['success' => true]);
        break;
    case 'DELETE':
        $auth = new Auth();
        $auth->requireAdminApi();
        $contact->deleteById($id);
        echo json_encode(['success' => true]);
        break;
}
