<?php
require_once __DIR__ . '/BaseModel.php';

class Settings extends BaseModel {
    protected $table = 'tbl_settings';
    
    public function get($key, $default = null) {
        $row = $this->db->fetch("SELECT setting_value FROM {$this->table} WHERE setting_key = ?", [$key]);
        return $row ? $row['setting_value'] : $default;
    }
    
    public function set($key, $value) {
        $existing = $this->db->fetch("SELECT id FROM {$this->table} WHERE setting_key = ?", [$key]);
        if ($existing) {
            $this->db->update($this->table, ['setting_value' => $value, 'updated_at' => date('Y-m-d H:i:s')], 'setting_key = ?', [$key]);
        } else {
            $this->db->insert($this->table, [
                'setting_key' => $key,
                'setting_value' => $value,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    public function getAll() {
        $rows = $this->db->fetchAll("SELECT setting_key, setting_value FROM {$this->table}");
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }
    
    public function setMultiple(array $settings) {
        foreach ($settings as $key => $value) {
            $this->set($key, $value);
        }
    }
}
