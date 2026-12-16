<?php
require_once __DIR__ . '/BaseModel.php';

class Project extends BaseModel {
    protected $table = 'tbl_projects';
    
    public function getPublished() {
        return $this->findWhere('is_published', 1, 'completion_date DESC');
    }
    
    public function findBySlug($slug) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE slug = ?", [$slug]);
    }
    
    public function getByTag($tag) {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE JSON_CONTAINS(tags, ?) AND is_published = 1",
            [json_encode($tag)]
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
}
