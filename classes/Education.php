<?php
require_once __DIR__ . '/BaseModel.php';

class Education extends BaseModel {
    protected $table = 'tbl_education';
    
    public function getTimeline($userId = null) {
        $where = $userId ? "user_id = ?" : "1";
        $params = $userId ? [$userId] : [];
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$where} ORDER BY str_year DESC",
            $params
        );
    }
}
