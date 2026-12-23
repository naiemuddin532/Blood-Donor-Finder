<?php

class Notice extends Model {
    public function create($title, $message, $audience, $adminId) {
        $this->run("INSERT INTO notices (title, message, audience, created_by) VALUES (?, ?, ?, ?)", "sssi", [$title, $message, $audience, $adminId]);
    }
    public function listAll() {
        return $this->all("SELECT * FROM notices ORDER BY created_at DESC, id DESC");
    }
    public function delete($id) {
        $this->run("DELETE FROM notices WHERE id = ?", "i", [$id]);
    }

    public function forRole($role, $limit) {
        return $this->all("SELECT title, message, created_at FROM notices WHERE audience = 'all' OR audience = ?
                           ORDER BY created_at DESC, id DESC LIMIT " . (int)$limit, "s", [$role]);
    }
}
