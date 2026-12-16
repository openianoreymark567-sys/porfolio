<?php
require_once __DIR__ . '/BaseModel.php';

class User extends BaseModel {
    protected $table = 'users';
    
    public function findByEmail($email) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE email = ?", [$email]);
    }
    
    public function findByUsername($username) {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE username = ?", [$username]);
    }
    
    public function updateProfile($id, $data) {
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return $this->updateById($id, $data);
    }
    
    public function getAdminUser() {
        return $this->db->fetch("SELECT * FROM {$this->table} WHERE role = 'admin' LIMIT 1");
    }
}
