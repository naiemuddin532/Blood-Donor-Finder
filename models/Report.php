<?php

class Report extends Model {
    public function create($reportedId, $byId, $reason) {
        $this->run("INSERT INTO reports (reported_id, reported_by, reason) VALUES (?, ?, ?)", "iis", [$reportedId, $byId, $reason]);

        $users = new User($this->conn);
        $notif = new Notification($this->conn);
        $reported = $users->find($reportedId);
        $notif->addToMany($users->idsByRole("admin"), "New report about " . ($reported["name"] ?? "a user"));
    }

    public function allWithNames() {
        return $this->all("SELECT r.*, u.name AS reported_name, u.role AS reported_role, b.name AS by_name
                           FROM reports r
                           JOIN users u ON u.id = r.reported_id
                           JOIN users b ON b.id = r.reported_by
                           ORDER BY (r.status = 'open') DESC, r.created_at DESC, r.id DESC");
    }
    public function find($id) {
        return $this->one("SELECT * FROM reports WHERE id = ?", "i", [$id]);
    }
    public function setStatus($id, $status) {
        $this->run("UPDATE reports SET status = ? WHERE id = ?", "si", [$status, $id]);
    }
    public function openCount() {
        return (int)$this->one("SELECT COUNT(*) AS c FROM reports WHERE status = 'open'")["c"];
    }
}
