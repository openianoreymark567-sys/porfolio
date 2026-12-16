<?php
require_once __DIR__ . '/BaseModel.php';

class Achievement extends BaseModel {
    protected $table = 'tbl_achievements';
    
    public function getByType($type) {
        return $this->findWhere('achievement_type', $type, 'achievement_date DESC');
    }
}
