<?php
class DonorController {
    private $conn;
    private $model;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->model = new Donor($conn);
    }

    public function dashboard() {
        $donor = require_login($this->conn, "donor");
        $requests = $this->model->getOpenRequests($donor);
        $donations = $this->model->getDonations($donor["id"]);
        $status = $this->model->getNextDate($donor);
        $answered = $this->model->countAnswered($donor["id"]);
        $csrf = csrf_token();

        render("donor/dashboard", [
            "title" => "Donor Dashboard | Blood Donor Finder",
            "donor" => $donor,
            "requests" => $requests,
            "donations" => $donations,
            "status" => $status,
            "answered" => $answered,
            "csrf" => $csrf,
            "scripts" => ["app.js", "donor.js"],
        ]);
    }

    public function requests() {
        $donor = require_login($this->conn, "donor");
        $requests = $this->model->getOpenRequests($donor);
        $accepted = $this->model->getAcceptedRequests($donor["id"]);
        $tab = input("tab", "all");
        if (!in_array($tab, ["all", "direct", "area"], true)) {
            $tab = "all";
        }
        $csrf = csrf_token();

        render("donor/requests", [
            "title" => "Blood Requests | Blood Donor Finder",
            "donor" => $donor,
            "requests" => $requests,
            "accepted" => $accepted,
            "tab" => $tab,
            "csrf" => $csrf,
            "scripts" => ["app.js", "donor.js"],
        ]);
    }

    public function history() {
        $donor = require_login($this->conn, "donor");
        $donations = $this->model->getDonations($donor["id"]);
        $status = $this->model->getNextDate($donor);
        $lastHospital = $_COOKIE["last_hospital"] ?? "";
        $csrf = csrf_token();

        render("donor/history", [
            "title" => "Donation History | Blood Donor Finder",
            "donor" => $donor,
            "donations" => $donations,
            "status" => $status,
            "lastHospital" => $lastHospital,
            "hospitals" => Donor::hospitalList(),
            "csrf" => $csrf,
            "scripts" => ["app.js", "donor.js"],
        ]);
    }

    public function availability() {
        $donor = require_login($this->conn, "donor");
        if (!is_post()) {
            json_out(["ok" => false, "message" => "Method not allowed"], 405);
        }
        check_csrf(input("csrf"), true);
        $available = input("available") === "1" ? 1 : 0;
        $this->model->updateAvailability($donor["id"], $available);
        json_out([
            "ok" => true,
            "message" => $available ? "You are now available" : "You are now not available",
        ]);
    }

    public function respond() {
        $donor = require_login($this->conn, "donor");
        if (!is_post()) {
            json_out(["ok" => false, "message" => "Method not allowed"], 405);
        }
        check_csrf(input("csrf"), true);

        $action = input("action");
        $id = (int)input("id");
        if ($id <= 0 || !in_array($action, ["accept", "decline"], true)) {
            json_out(["ok" => false, "message" => "Invalid request"], 400);
        }

        $request = null;
        foreach ($this->model->getOpenRequests($donor) as $r) {
            if ((int)$r["id"] === $id) {
                $request = $r;
                break;
            }
        }
        if (!$request) {
            json_out(["ok" => false, "message" => "This request is no longer available"], 404);
        }

        if ($action === "decline") {
            $this->model->declineRequest($id, $donor["id"]);
            json_out(["ok" => true, "message" => "Request declined"]);
        }

        if (!(int)$donor["available"]) {
            json_out(["ok" => false, "message" => "Turn on availability first"], 400);
        }
        if (!$this->model->getNextDate($donor)["eligible"]) {
            json_out(["ok" => false, "message" => "You are not eligible to donate yet"], 400);
        }
        if (!$this->model->acceptRequest($donor, $request)) {
            json_out(["ok" => false, "message" => "Another donor already accepted it"], 409);
        }
        json_out(["ok" => true, "message" => "Request accepted"]);
    }

    public function addDonation() {
        $donor = require_login($this->conn, "donor");
        if (!is_post()) {
            redirect("donor/history");
        }
        check_csrf(input("csrf"));

        $date = input("donation_date");
        $hospital = input("hospital");

        if ($date === "") {
            set_flash("Donation date cannot be empty.", "error");
        } elseif (!preg_match("/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/", $date, $p) || !checkdate((int)$p[2], (int)$p[3], (int)$p[1])) {
            set_flash("Enter a valid date.", "error");
        } elseif ($date > date("Y-m-d")) {
            set_flash("Date cannot be in the future.", "error");
        } elseif ($this->model->donationExists($donor["id"], $date)) {
            set_flash("A donation on this date already exists.", "error");
        } elseif (!in_array($hospital, Donor::hospitalList(), true)) {
            set_flash("Please select a hospital or camp.", "error");
        } elseif ($this->model->addDonation($donor, $date, $hospital)) {
            setcookie("last_hospital", $hospital, [
                "expires" => time() + (7 * 86400),
                "path" => base_path() . "/",
                "httponly" => true,
                "samesite" => "Lax",
            ]);
            set_flash("Donation added successfully!", "success");
        } else {
            set_flash("Could not save the donation.", "error");
        }

        redirect("donor/history");
    }
}
?>
