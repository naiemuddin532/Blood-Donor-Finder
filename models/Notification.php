<?php

class Notification extends Model {
    public function add($userId, $message) {
        $this->run("INSERT INTO notifications (user_id, message) VALUES (?, ?)", "is", [$userId, $message]);
    }
    public function addToMany($userIds, $message) {
        foreach ($userIds as $id) { $this->add($id, $message); }
    }
    public function latest($userId, $limit) {
        return $this->all("SELECT message, is_read, created_at FROM notifications WHERE user_id = ?
                           ORDER BY created_at DESC, id DESC LIMIT " . (int)$limit, "i", [$userId]);
    }
    public function unreadCount($userId) {
        return (int)$this->one("SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0", "i", [$userId])["c"];
    }
    public function markAllRead($userId) {
        $this->run("UPDATE notifications SET is_read = 1 WHERE user_id = ?", "i", [$userId]);
    }
}
