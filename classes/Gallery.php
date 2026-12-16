<?php
require_once __DIR__ . '/BaseModel.php';

class Gallery extends BaseModel {
    protected $table = 'tbl_gallery';
    
    public function __construct() {
        parent::__construct();
        $this->migrateColumns();
    }
    
    private function migrateColumns() {
        try {
            $result = $this->db->fetchAll("SHOW COLUMNS FROM `tbl_gallery` LIKE 'tags'");
            if (empty($result)) {
                $this->db->query("ALTER TABLE `tbl_gallery` ADD COLUMN `tags` text DEFAULT NULL AFTER `category`", []);
            }
        } catch (Exception $e) {
            // Ignore - column may already exist
        }
    }
    
    public function getByType($type) {
        return $this->findWhere('file_type', $type, 'sort_order ASC');
    }
    
    public function getFeatured() {
        return $this->findWhere('is_featured', 1, 'sort_order ASC');
    }
    
    public function getByCategory($category) {
        return $this->findWhere('category', $category, 'sort_order ASC');
    }
}
