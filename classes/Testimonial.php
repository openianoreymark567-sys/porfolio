<?php
require_once __DIR__ . '/BaseModel.php';

class Testimonial extends BaseModel {
    protected $table = 'tbl_testimonials';
    
    public function getFeatured() {
        return $this->findWhere('is_featured', 1, 'created_at DESC');
    }
    
    public function getWithRating($minRating = 4) {
        return $this->db->fetchAll(
            "SELECT * FROM {$this->table} WHERE rating >= ? ORDER BY rating DESC",
            [$minRating]
        );
    }
}
