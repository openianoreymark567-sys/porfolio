<?php
require_once __DIR__ . '/BaseModel.php';

class Contact extends BaseModel {
    protected $table = 'tbl_contactus';
    
    public function getUnread() {
        return $this->findWhere('is_read', 0, 'created_at DESC');
    }
    
    public function markAsRead($id) {
        return $this->updateById($id, ['is_read' => 1]);
    }
    
    public function getStats() {
        $total = $this->countAll();
        $unread = $this->countAll('is_read = 0');
        return ['total' => $total, 'unread' => $unread];
    }
}
