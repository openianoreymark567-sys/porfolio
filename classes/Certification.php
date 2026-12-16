<?php
require_once __DIR__ . '/BaseModel.php';

class Certification extends BaseModel {
    protected $table = 'tbl_certifications';
    
    public function getActive($userId = null) {
        $where = $userId ? "user_id = ?" : "1";
        $params = $userId ? [$userId] : [];
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE {$where} ORDER BY issue_date DESC",
            $params
        );
    }
}
