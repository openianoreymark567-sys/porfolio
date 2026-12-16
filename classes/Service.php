<?php
require_once __DIR__ . '/BaseModel.php';

class Service extends BaseModel {
    protected $table = 'tbl_services';
    
    public function getOrdered() {
        return $this->findAll('sort_order ASC, created_at DESC');
    }
}
