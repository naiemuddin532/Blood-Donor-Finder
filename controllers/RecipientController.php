<?php

class RecipientController {
    private $conn;
    private $users;
    private $requests;
    private $notif;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->users = new User($conn);
        $this->requests = new BloodRequest($conn);
        $this->notif = new Notification($conn);
    }

    public function dashboard() {
        $user = require_login($this->conn, "recipient");
        render("recipient/dashboard", [
            "title" => "Dashboard | Blood Donor Finder", "scripts" => ["app.js", "recipient-dashboard.js"],
            "count"  => $this->requests->countsByStatus($user["id"]),
            "recent" => $this->requests->ofUser($user["id"], 3),
            "notifs" => $this->notif->latest($user["id"], 4),
            "unread" => $this->notif->unreadCount($user["id"]),
            "notices" => (new Notice($this->conn))->forRole("recipient", 2),
        ]);
    }

    public function findDonors() {
        $user = require_login($this->conn, "recipient");

        $group = input("group", $user["blood_group"]);
        $area  = input("area", $user["area"]);
        if (!in_array($group, GROUPS)) { $group = GROUPS[0]; }
        if (!in_array($area, AREAS))   { $area = AREAS[0]; }

        $onlyAvailable = isset($_GET["searched"]) ? isset($_GET["only"]) : true;

        $donors = $this->users->searchDonors($group, $area, $onlyAvailable);
        $title  = count($donors) . " donor" . (count($donors) == 1 ? "" : "s") . " found in " . $area;

        if (is_ajax()) {
            json_success("", ["title" => $title, "html" => partial("recipient/_donor_cards", ["donors" => $donors])]);
        }
        render("recipient/find_donors", [
            "title" => "Find Donors | Blood Donor Finder", "scripts" => ["app.js", "find-donors.js"],
            "group" => $group, "area" => $area, "onlyAvailable" => $onlyAvailable,
            "donors" => $donors, "resultTitle" => $title,
        ]);
    }

    public function directRequest() {
        require_post();
        $user = require_login($this->conn, "recipient");
        $errors = [];

        $donor    = $this->users->findActiveDonor((int)input("donor_id"));
        $hospital = input("hospital");
        $units    = (int)input("units");
        $hours    = (int)input("hours");

        if (!$donor) { $errors[] = "Donor not found."; }
        if (strlen($hospital) < 3) { $errors[] = "Hospital name is required."; }
        if ($units < 1 || $units > 10 || !in_array($hours, [6, 24, 72])) { $errors[] = "Choose units and time again."; }
        if (count($errors) > 0) { json_errors($errors); }

        $problem = $this->requests->createFor($user, [
            "group" => $donor["blood_group"], "area" => $donor["area"], "hospital" => $hospital,
            "units" => $units, "hours" => $hours, "target" => $donor["id"]]);
        if ($problem) { json_errors([$problem]); }
        json_success("Request sent to " . $donor["name"]);
    }

    public function report() {
        require_post();
        $user = require_login($this->conn, "recipient");
        $errors = [];

        $donor  = $this->users->findActiveDonor((int)input("donor_id"));
        $reason = input("reason");

        if (!$donor) { $errors[] = "Donor not found."; }
        if (empty($reason)) {
            $errors[] = "Reason is required.";
        } elseif (strlen($reason) < 10) {
            $errors[] = "Write at least 10 letters so the admin can understand.";
        }
        if (count($errors) > 0) { json_errors($errors); }

        $report = new Report($this->conn);
        $report->create($donor["id"], $user["id"], $reason);
        json_success("Report sent to the admin");
    }
}
