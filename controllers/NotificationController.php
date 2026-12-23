<?php

class NotificationController {
    private $conn;
    private $notif;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->notif = new Notification($conn);
    }

    public function latest() {
        $user = require_login($this->conn);
        json_success("", [
            "unread" => $this->notif->unreadCount($user["id"]),
            "html"   => partial("partials/_bell_items", ["items" => $this->notif->latest($user["id"], 6)]),
        ]);
    }

    public function markRead() {
        require_post();
        $user = require_login($this->conn);
        $this->notif->markAllRead($user["id"]);
        json_success("");
    }
}
