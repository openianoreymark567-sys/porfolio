<?php
require_once __DIR__ . '/BaseModel.php';

class Experience extends BaseModel {
    protected $table = 'tbl_experience';
    
    public function getTimeline($userId = null) {
        $where = $userId ? "user_id = ?" : "1";
        $params = $userId ? [$userId] : [];
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$where} ORDER BY str_date DESC",
            $params
        );
    }
    
    public function getCurrent($userId = null) {
        $where = $userId ? "user_id = ? AND is_current = 1" : "is_current = 1";
        $params = $userId ? [$userId] : [];
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE {$where}", $params);
    }
}
