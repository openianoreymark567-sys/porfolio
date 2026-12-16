<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Auth.php';

$db = Database::getInstance();
$auth = new Auth();
$auth->requireAdminApi();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    $projectId = $input['project_id'] ?? 0;

    if (!$projectId) {
        echo json_encode(['success' => false, 'error' => 'Project ID required']);
        exit;
    }

    if ($action === 'add') {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'No image uploaded']);
            exit;
        }

        $file = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024;

        if (!in_array($file['type'], $allowedTypes)) {
            echo json_encode(['success' => false, 'error' => 'Invalid file type']);
            exit;
        }
        if ($file['size'] > $maxSize) {
            echo json_encode(['success' => false, 'error' => 'File too large (max 5MB)']);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/projects/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'gallery_' . uniqid() . '.' . $ext;

        if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
            $imagePath = 'uploads/projects/' . $filename;

            $project = $db->fetch("SELECT gallery_images FROM tbl_projects WHERE id = ?", [$projectId]);
            $gallery = [];
            if ($project && !empty($project['gallery_images'])) {
                $gallery = json_decode($project['gallery_images'], true) ?: [];
            }
            $gallery[] = $imagePath;
            $db->update("tbl_projects", ['gallery_images' => json_encode($gallery)], 'id = ?', [$projectId]);

            echo json_encode(['success' => true, 'image' => $imagePath, 'gallery' => $gallery]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save file']);
        }
        exit;
    }

    if ($action === 'remove') {
        $imagePath = $input['image'] ?? '';
        if (!$imagePath) {
            echo json_encode(['success' => false, 'error' => 'Image path required']);
            exit;
        }

        $project = $db->fetch("SELECT gallery_images FROM tbl_projects WHERE id = ?", [$projectId]);
        if ($project && !empty($project['gallery_images'])) {
            $gallery = json_decode($project['gallery_images'], true) ?: [];
            $gallery = array_values(array_filter($gallery, fn($img) => $img !== $imagePath));
            $db->update("tbl_projects", ['gallery_images' => json_encode($gallery)], 'id = ?', [$projectId]);

            $fullPath = __DIR__ . '/../' . $imagePath;
            if (file_exists($fullPath)) unlink($fullPath);

            echo json_encode(['success' => true, 'gallery' => $gallery]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Project not found']);
        }
        exit;
    }

    if ($action === 'reorder') {
        $gallery = $input['gallery'] ?? [];
        $db->update("tbl_projects", ['gallery_images' => json_encode($gallery)], 'id = ?', [$projectId]);
        echo json_encode(['success' => true, 'gallery' => $gallery]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Method not allowed']);
