<?php
require_once __DIR__ . '/BaseModel.php';

class Blog extends BaseModel {
    protected $table = 'tbl_blog';
    
    public function getPublished() {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE is_published = 1 ORDER BY published_at DESC"
        );
    }
    
    public function findBySlug($slug) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE slug = ?", [$slug]);
    }
    
    public function incrementViews($id) {
        $this->db->query(
            "UPDATE {$this->table} SET views_count = views_count + 1 WHERE id = ?",
            [$id]
        );
    }
    
    public function generateSlug($title) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $original = $slug;
        $count = 1;
        while ($this->findBySlug($slug)) {
            $slug = $original . '-' . $count++;
        }
        return $slug;
    }
    
    public function getByCategory($category) {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE category = ? AND is_published = 1",
            [$category]
        );
    }
}
