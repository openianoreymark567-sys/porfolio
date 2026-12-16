<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/ActivityLog.php';

$auth = new Auth();
$auth->requireAdminApi();

$db = Database::getInstance();

try {
    $stats = [
        'total_projects' => $db->count('tbl_projects'),
        'published_projects' => $db->count('tbl_projects', 'is_published = 1'),
        'total_skills' => $db->count('tbl_skills'),
        'total_services' => $db->count('tbl_services'),
        'total_certifications' => $db->count('tbl_certifications'),
        'total_education' => $db->count('tbl_education'),
        'total_experience' => $db->count('tbl_experience'),
        'total_testimonials' => $db->count('tbl_testimonials'),
        'total_gallery' => $db->count('tbl_gallery'),
        'total_achievements' => $db->count('tbl_achievements'),
        'total_contacts' => $db->count('tbl_contactus'),
        'unread_contacts' => $db->count('tbl_contactus', 'is_read = 0'),
        'total_resources' => $db->count('tbl_resources'),
        'total_users' => $db->count('users')
    ];

    $activityLog = new ActivityLog();
    $recentActivity = $activityLog->getRecent(10);

    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'recent_activity' => $recentActivity
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load dashboard data: ' . $e->getMessage()]);
}
