<?php

class AdminController {
    private $conn;
    private $users;
    private $requests;
    private $reports;
    private $notices;
    private $notif;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->users = new User($conn);
        $this->requests = new BloodRequest($conn);
        $this->reports = new Report($conn);
        $this->notices = new Notice($conn);
        $this->notif = new Notification($conn);
    }

    public function dashboard() {
        require_login($this->conn, "admin");
        $counts = $this->users->adminCounts();
        $pendingList = $this->users->pendingList();
        $openReports = $this->reports->openCount();

        render("admin/dashboard", [
            "title" => "Admin Overview | Blood Donor Finder", "scripts" => ["app.js", "admin-dashboard.js"],
            "totalUsers" => $counts["all"], "donors" => $this->users->activeDonorCount(),
            "openRequests" => $this->requests->openCount(),
            "pendingCount" => count($pendingList) + $openReports, "pendingSub" => count($pendingList) . " approvals · " . $openReports . " reports",
            "groups" => $this->users->donorsPerGroup(), "status" => $this->requests->statusCounts(),
            "pendingList" => $pendingList,
        ]);
    }

    public function pending() {
        require_login($this->conn, "admin");
        $list = $this->users->pendingList();
        $reports = $this->reports->openCount();
        json_success("", [
            "html" => partial("admin/_pending_rows", ["pendingList" => $list]),
            "pending" => count($list) + $reports,
            "sub" => count($list) . " approvals · " . $reports . " reports",
        ]);
    }

    public function users() {
        require_login($this->conn, "admin");
        $filter = input("filter", "all");
        if (!in_array($filter, ["all", "donor", "recipient", "staff", "pending"])) { $filter = "all"; }
        $q = input("q");

        $data = ["users" => $this->users->adminList($filter, $q), "counts" => $this->users->adminCounts(), "filter" => $filter];
        if (is_ajax()) {
            json_success("", ["tabs" => partial("admin/_user_tabs", $data), "rows" => partial("admin/_user_rows", $data)]);
        }
        render("admin/users", $data + ["title" => "Users | Blood Donor Finder", "scripts" => ["app.js", "admin-users.js"]]);
    }

    public function userAction() {
        require_post();
        require_login($this->conn, "admin");
        $errors = [];

        $target = $this->users->find((int)input("id"));
        $act = input("act");
        if (!$target) {
            $errors[] = "User not found.";
        } elseif ($target["role"] === "admin") {
            $errors[] = "Admin accounts cannot be changed here.";
        }
        if (!in_array($act, ["approve", "block", "unblock", "delete"])) {
            $errors[] = "Unknown action.";
        }
        if (count($errors) > 0) { json_errors($errors); }

        $name = $target["name"];
        if ($act === "approve") {
            $this->users->setStatus($target["id"], "active");
            $this->notif->add($target["id"], "Your account was approved. You can sign in.");
            json_success($name . " approved");
        }
        if ($act === "block") {
            $this->users->setStatus($target["id"], "blocked");
            json_success($name . " blocked");
        }
        if ($act === "unblock") {
            $this->users->setStatus($target["id"], "active");
            $this->notif->add($target["id"], "Your account was unblocked.");
            json_success($name . " unblocked");
        }

        if ($target["photo"] && is_file(ROOT . "/uploads/" . $target["photo"])) { unlink(ROOT . "/uploads/" . $target["photo"]); }
        $this->users->delete($target["id"]);
        json_success($name . " deleted");
    }

    public function reports() {
        require_login($this->conn, "admin");
        $all = $this->reports->allWithNames();

        $selected = null;
        foreach ($all as $r) { if ($r["id"] == (int)input("id")) { $selected = $r; } }
        if (!$selected) {
            foreach ($all as $r) { if (!$selected && $r["status"] === "open") { $selected = $r; } }
        }
        if (!$selected && $all) { $selected = $all[0]; }

        $data = ["reports" => $all, "selected" => $selected];
        if (is_ajax()) {
            json_success("", ["list" => partial("admin/_report_rows", $data), "detail" => partial("admin/_report_detail", $data)]);
        }
        render("admin/reports", $data + ["title" => "Reports | Blood Donor Finder", "scripts" => ["app.js", "admin-reports.js"]]);
    }

    public function reportAction() {
        require_post();
        require_login($this->conn, "admin");
        $errors = [];

        $report = $this->reports->find((int)input("id"));
        $act = input("act");
        if (!$report) {
            $errors[] = "Report not found.";
        } elseif ($report["status"] !== "open") {
            $errors[] = "This report is already closed.";
        }
        if (!in_array($act, ["block", "warn", "dismiss"])) {
            $errors[] = "Unknown action.";
        }
        if (count($errors) > 0) { json_errors($errors); }

        $target = $this->users->find($report["reported_id"]);
        if ($act === "block") {
            if ($target["role"] === "admin") { json_errors(["Admin accounts cannot be blocked."]); }
            $this->users->setStatus($target["id"], "blocked");
            $this->reports->setStatus($report["id"], "blocked");
            json_success($target["name"] . " blocked");
        }
        if ($act === "warn") {
            $this->notif->add($target["id"], "Warning from admin: please follow our community guidelines.");
            $this->reports->setStatus($report["id"], "warned");
            json_success("Warning sent to " . $target["name"]);
        }
        $this->reports->setStatus($report["id"], "dismissed");
        json_success("Report dismissed");
    }

    public function notices() {
        require_login($this->conn, "admin");
        render("admin/notices", [
            "title" => "Notices | Blood Donor Finder", "scripts" => ["app.js", "admin-notices.js"],
            "notices" => $this->notices->listAll(),
        ]);
    }

    public function publishNotice() {
        require_post();
        $admin = require_login($this->conn, "admin");
        $errors = [];

        $title    = input("title");
        $message  = input("message");
        $audience = input("audience");

        if (empty($title)) {
            $errors[] = "Title is required.";
        } elseif (strlen($title) < 3) {
            $errors[] = "Title must contain at least 3 characters.";
        } elseif (strlen($title) > 100) {
            $errors[] = "Title can have 100 characters at most.";
        }
        if (empty($message)) {
            $errors[] = "Message is required.";
        } elseif (strlen($message) < 5) {
            $errors[] = "Message must contain at least 5 characters.";
        } elseif (strlen($message) > 500) {
            $errors[] = "Message can have 500 characters at most.";
        }
        if (!in_array($audience, ["all", "donor", "recipient", "staff"])) {
            $errors[] = "Choose who will read the notice.";
        }
        if (count($errors) > 0) { json_errors($errors); }

        $this->notices->create($title, $message, $audience, $admin["id"]);
        $ids = $this->users->idsForAudience($audience);
        $this->notif->addToMany($ids, "Notice: " . $title);

        json_success("Notice published. " . count($ids) . " user" . (count($ids) == 1 ? "" : "s") . " notified.",
                     ["html" => partial("admin/_notice_list", ["notices" => $this->notices->listAll()])]);
    }

    public function deleteNotice() {
        require_post();
        require_login($this->conn, "admin");
        $this->notices->delete((int)input("id"));
        json_success("Notice deleted", ["html" => partial("admin/_notice_list", ["notices" => $this->notices->listAll()])]);
    }

    public function analytics() {
        require_login($this->conn, "admin");
        render("admin/analytics", [
            "title" => "Analytics | Blood Donor Finder",
            "groups" => $this->users->donorsPerGroup(), "months" => $this->requests->perMonth(),
            "urgency" => $this->requests->urgencyCounts(), "areas" => $this->requests->areaCounts(),
        ]);
    }
}
