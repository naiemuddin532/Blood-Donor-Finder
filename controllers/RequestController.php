<?php

class RequestController {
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

    public function create() {
        $user = require_login($this->conn, "recipient");

        if (is_post()) {
            $errors = [];
            $group    = input("group");
            $area     = input("area");
            $hospital = input("hospital");
            $units    = (int)input("units");
            $hours    = (int)input("hours");

            if (!in_array($group, GROUPS)) { $errors[] = "Please select a blood group."; }
            if (!in_array($area, AREAS))   { $errors[] = "Please select an area."; }
            if (empty($hospital)) {
                $errors[] = "Hospital name is required.";
            } elseif (strlen($hospital) < 3) {
                $errors[] = "Hospital name must contain at least 3 characters.";
            }
            if ($units < 1 || $units > 10) { $errors[] = "Units must be between 1 and 10."; }
            if (!in_array($hours, [6, 24, 72])) { $errors[] = "Please choose when the blood is needed."; }
            if (count($errors) > 0) { json_errors($errors); }

            $problem = $this->requests->createFor($user, [
                "group" => $group, "area" => $area, "hospital" => $hospital,
                "units" => $units, "hours" => $hours, "target" => null]);
            if ($problem) { json_errors([$problem]); }

            set_flash("Request sent! Matching donors and blood banks were alerted.");
            json_success("Request sent!", ["redirect" => url("request/mine")]);
        }

        render("requests/create", [
            "title" => "Post Request | Blood Donor Finder", "scripts" => ["app.js", "post-request.js"],
            "donorCount" => $this->users->donorCounts(), "bankCount" => $this->users->bankCounts(),
        ]);
    }

    public function mine() {
        $user = require_login($this->conn, "recipient");

        $filter = input("filter", "all");
        if (!in_array($filter, ["all", "open", "accepted", "fulfilled", "expired"])) { $filter = "all"; }

        $all  = $this->requests->ofUser($user["id"]);
        $tabs = ["all" => count($all), "open" => 0, "accepted" => 0, "fulfilled" => 0, "expired" => 0];
        $rows = [];
        foreach ($all as $r) {
            if (isset($tabs[$r["status"]])) { $tabs[$r["status"]]++; }
            if ($filter == "all" || $r["status"] == $filter) { $rows[] = $r; }
        }

        if (is_ajax()) {
            json_success("", [
                "tabs" => partial("requests/_tabs", ["tabs" => $tabs, "filter" => $filter]),
                "rows" => partial("requests/_rows", ["rows" => $rows]),
            ]);
        }
        render("requests/mine", [
            "title" => "My Requests | Blood Donor Finder", "scripts" => ["app.js", "my-requests.js"],
            "tabs" => $tabs, "filter" => $filter, "rows" => $rows,
        ]);
    }

    public function cancel() {
        $req = $this->myRequest();
        if ($req["status"] != "open") { json_errors(["Only an open request can be cancelled."]); }
        $this->requests->setStatus($req["id"], "cancelled");
        json_success("Request cancelled");
    }

    public function fulfill() {
        $req = $this->myRequest();
        if ($req["status"] != "accepted") { json_errors(["This request is not accepted yet."]); }
        $this->requests->setStatus($req["id"], "fulfilled");
        if ($req["accepted_by"]) {
            $user = current_user($this->conn);
            $this->notif->add($req["accepted_by"], $user["name"] . " marked the request as fulfilled. Thank you!");
        }
        json_success("Marked as fulfilled");
    }

    public function repost() {
        $req = $this->myRequest();
        if ($req["status"] != "expired") { json_errors(["Only an expired request can be posted again."]); }
        $problem = $this->requests->createFor(current_user($this->conn), [
            "group" => $req["blood_group"], "area" => $req["area"], "hospital" => $req["hospital"],
            "units" => $req["units"], "hours" => $req["hours"], "target" => null]);
        if ($problem) { json_errors([$problem]); }
        json_success("Request posted again");
    }

    public function rate() {
        $req = $this->myRequest();
        $stars = (int)input("rating");
        if ($req["status"] != "fulfilled" || $req["rating"]) { json_errors(["You cannot rate this request."]); }
        if ($stars < 1 || $stars > 5) { json_errors(["Choose 1 to 5 stars."]); }
        $this->requests->setRating($req["id"], $stars);
        json_success("Thanks for rating!");
    }

    private function myRequest() {
        $user = require_login($this->conn, "recipient");
        if (!is_post()) { json_errors(["Wrong request."]); }
        $req = $this->requests->findMine((int)input("id"), $user["id"]);
        if (!$req) { json_errors(["Request not found."]); }
        return $req;
    }
}
