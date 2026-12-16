<?php
require_once __DIR__ . '/BaseModel.php';

class ActivityLog extends BaseModel {
    protected $table = 'tbl_activity_log';
    
    public function getRecent($limit = 10) {
        return $this->db->fetchAll(
            "SELECT al.*, u.name as user_name FROM {$this->table} al 
             LEFT JOIN users u ON al.user_id = u.id 
             ORDER BY al.created_at DESC LIMIT ?",
            [(int)$limit]
        );
    }
    
    public function getByUser($userId) {
        return $this->findWhere('user_id', $userId, 'created_at DESC');
    }
    
    public function log($userId, $action, $description) {
        return $this->create([
            'user_id' => $userId,
            'action' => $action,
            'description' => $description,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
    }
}
