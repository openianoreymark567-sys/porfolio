<?php
require_once __DIR__ . '/BaseModel.php';

class Profile extends BaseModel {
    protected $table = 'tbl_aboutus';
    
    public function getProfile($userId = null) {
        if ($userId) {
            return $this->db->fetch("SELECT * FROM {$this->table} WHERE user_id = ?", [$userId]);
        }
        return $this->db->fetch("SELECT * FROM {$this->table} ORDER BY id ASC LIMIT 1");
    }
    
    public function updateOrCreate($data, $userId = null) {
        // Remove user_id - profile is global, not user-specific
        unset($data['user_id']);
        
        $existing = $this->getProfile();
        if ($existing) {
            return $this->updateById($existing['id'], $data);
        }
        $defaults = [
            'fullname' => '',
            'email' => '',
            'phone_num' => '',
            'address' => '',
            'description' => '',
            'tagline' => '',
            'year_experience' => 0
        ];
        $data = array_merge($defaults, $data);
        return $this->create($data);
    }
}
