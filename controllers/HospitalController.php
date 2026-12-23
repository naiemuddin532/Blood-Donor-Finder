<?php
class HospitalController {
    private $conn;
    private $model;

    public function __construct($conn) {
        $this->conn = $conn;
        $this->model = new Hospital($conn);
    }

    private function jsonInput() {
        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            json_out(["error" => "Invalid JSON body"], 400);
        }
        return $data;
    }

    public function dashboard() {
        $staff = require_login($this->conn, "staff");
        $csrf = csrf_token();
        $this->model->writeLog($staff["name"] . " opened Hospital Staff Dashboard");
        render("hospital/dashboard", [
            "title" => "Hospital Staff Dashboard | Blood Donor Finder",
            "staff" => $staff,
            "csrf" => $csrf,
            "scripts" => ["app.js", "hospital-dashboard.js"],
        ]);
    }

    public function stock() {
        $staff = require_login($this->conn, "staff");

        if ($_SERVER["REQUEST_METHOD"] === "GET") {
            json_out($this->model->getStock(), 200);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $data = $this->jsonInput();
            check_csrf($data["csrf"] ?? "", true);

            $group = trim((string)($data["blood_group"] ?? ""));
            $units = $data["units"] ?? null;

            if (!in_array($group, GROUPS, true)) {
                json_out(["error" => "Please select a valid blood group"], 400);
            }
            if ($units === null || $units === "" || !is_numeric($units) || (int)$units < 0 || (int)$units != $units) {
                json_out(["error" => "Units must be a whole number (0 or more)"], 400);
            }

            $unitsInt = (int)$units;
            $this->model->updateStock($group, $unitsInt);
            $this->model->writeLog($staff["name"] . " updated " . $group . " stock to " . $unitsInt . " units");
            json_out(["blood_group" => $group, "units" => $unitsInt], 200);
        }

        json_out(["error" => "Method not allowed"], 405);
    }

    public function requests() {
        $staff = require_login($this->conn, "staff");

        if ($_SERVER["REQUEST_METHOD"] !== "GET") {
            json_out(["error" => "Method not allowed"], 405);
        }

        $urgency = trim((string)($_GET["urgency"] ?? "All"));
        if (!in_array($urgency, ["All", "high", "medium", "low"], true)) {
            json_out(["error" => "Invalid urgency filter"], 400);
        }

        $area = $staff["area"] ?: "Mirpur";
        $rows = $this->model->getAreaRequests($area, $urgency);
        foreach ($rows as &$r) {
            $r["needed_text"] = needed_text($r);
        }
        unset($r);
        json_out($rows, 200);
    }

    public function donations() {
        $staff = require_login($this->conn, "staff");

        if ($_SERVER["REQUEST_METHOD"] === "GET") {
            json_out($this->model->getDonations(), 200);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $data = $this->jsonInput();
            check_csrf($data["csrf"] ?? "", true);

            $id = (int)($data["id"] ?? 0);
            $action = trim((string)($data["action"] ?? ""));
            if ($id <= 0 || !in_array($action, ["verify", "reject"], true)) {
                json_out(["error" => "Invalid donation ID or action"], 400);
            }

            $donation = $this->model->findDonation($id);
            if (!$donation) {
                json_out(["error" => "Donation record not found"], 404);
            }
            if ($donation["status"] !== "pending") {
                json_out(["error" => "This donation was already processed"], 400);
            }

            if (!$this->model->processDonation($id, (int)$staff["id"], $staff["name"], $action, $donation)) {
                json_out(["error" => "Could not update donation"], 400);
            }

            $newStatus = $action === "verify" ? "verified" : "rejected";
            $this->model->writeLog($staff["name"] . " " . $newStatus . " donation #" . $id . " (" . $donation["donor_name"] . ", " . $donation["blood_group"] . ")");
            json_out(["id" => $id, "status" => $newStatus, "blood_group" => $donation["blood_group"]], 200);
        }

        json_out(["error" => "Method not allowed"], 405);
    }

    public function camps() {
        $staff = require_login($this->conn, "staff");

        if ($_SERVER["REQUEST_METHOD"] === "GET") {
            json_out($this->model->getCamps(), 200);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $data = $this->jsonInput();
            check_csrf($data["csrf"] ?? "", true);

            $title = trim((string)($data["title"] ?? ""));
            $campDate = trim((string)($data["camp_date"] ?? ""));
            $location = trim((string)($data["location"] ?? ""));
            $hospital = !empty($staff["hospital"]) ? $staff["hospital"] : $staff["name"];

            if (strlen($title) < 3 || strlen($title) > 100) {
                json_out(["error" => "Title must be 3 to 100 characters"], 400);
            }
            if ($campDate === "" || strlen($campDate) > 50) {
                json_out(["error" => "Please provide date and time"], 400);
            }
            if (strlen($location) < 3 || strlen($location) > 150) {
                json_out(["error" => "Location must be 3 to 150 characters"], 400);
            }

            $newId = $this->model->createCamp($title, $campDate, $location, $hospital);
            $this->model->writeLog($staff["name"] . " scheduled camp: " . $title . " at " . $location);
            json_out([
                "id" => $newId,
                "title" => $title,
                "camp_date" => $campDate,
                "location" => $location,
                "hospital" => $hospital,
            ], 201);
        }

        json_out(["error" => "Method not allowed"], 405);
    }

    public function activity() {
        require_login($this->conn, "staff");
        if ($_SERVER["REQUEST_METHOD"] !== "GET") {
            json_out(["error" => "Method not allowed"], 405);
        }
        json_out($this->model->readLog(10), 200);
    }
}
?>
