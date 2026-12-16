<?php
require_once __DIR__ . '/BaseModel.php';

class Resource extends BaseModel {
    protected $table = 'tbl_resources';
    
    public function getPublic() {
        return $this->findWhere('is_public', 1, 'created_at DESC');
    }
    
    public function incrementDownload($id) {
        $this->db->query(
            "UPDATE {$this->table} SET download_count = download_count + 1 WHERE id = ?",
            [$id]
        );
    }
}
