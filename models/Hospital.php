<?php
class Hospital extends Model {
    public function getStock() {
        return $this->all("SELECT blood_group, units FROM blood_stock ORDER BY blood_group");
    }

    public function updateStock($group, $units) {
        return $this->run("UPDATE blood_stock SET units = ? WHERE blood_group = ?", "is", [$units, $group]);
    }

    public function getAreaRequests($area, $urgency = "All") {
        if ($urgency === "All") {
            return $this->all(
                "SELECT r.id, r.blood_group, r.hospital, r.units, r.urgency, r.status, r.needed_by, u.name AS recipient_name
                 FROM requests r
                 LEFT JOIN users u ON r.recipient_id = u.id
                 WHERE r.status = 'open' AND r.area = ?
                 ORDER BY r.id DESC",
                "s",
                [$area]
            );
        }
        return $this->all(
            "SELECT r.id, r.blood_group, r.hospital, r.units, r.urgency, r.status, r.needed_by, u.name AS recipient_name
             FROM requests r
             LEFT JOIN users u ON r.recipient_id = u.id
             WHERE r.status = 'open' AND r.area = ? AND r.urgency = ?
             ORDER BY r.id DESC",
            "ss",
            [$area, $urgency]
        );
    }

    public function getDonations() {
        return $this->all(
            "SELECT d.id, d.donor_id, u.name AS donor_name, u.blood_group, d.donation_date, d.hospital, d.status, s.name AS verifier_name
             FROM donations d
             JOIN users u ON u.id = d.donor_id
             LEFT JOIN users s ON s.id = d.verified_by
             ORDER BY d.id DESC"
        );
    }

    public function findDonation($id) {
        return $this->one(
            "SELECT d.id, d.donor_id, u.name AS donor_name, u.blood_group, d.donation_date, d.hospital, d.status
             FROM donations d
             JOIN users u ON u.id = d.donor_id
             WHERE d.id = ?",
            "i",
            [$id]
        );
    }

    public function processDonation($id, $staffId, $staffName, $action, $donation) {
        $newStatus = $action === "verify" ? "verified" : "rejected";
        $changed = $this->run(
            "UPDATE donations SET status = ?, verified_by = ? WHERE id = ? AND status = 'pending'",
            "sii",
            [$newStatus, $staffId, $id]
        );
        if ($changed !== 1) {
            return false;
        }
        if ($action === "verify") {
            $this->run("UPDATE users SET last_donated = ? WHERE id = ?", "si", [$donation["donation_date"], (int)$donation["donor_id"]]);
            if (!empty($donation["blood_group"])) {
                $this->run("UPDATE blood_stock SET units = units + 1 WHERE blood_group = ?", "s", [$donation["blood_group"]]);
            }
            $msg = "Your donation at " . $donation["hospital"] . " on " . $donation["donation_date"] . " has been verified by " . $staffName . "!";
            $this->run("INSERT INTO notifications (user_id, message) VALUES (?, ?)", "is", [(int)$donation["donor_id"], $msg]);
        }
        return true;
    }

    public function getCamps() {
        return $this->all("SELECT id, title, camp_date, location, hospital FROM camps ORDER BY id DESC");
    }

    public function createCamp($title, $campDate, $location, $hospital) {
        $stmt = $this->conn->prepare("INSERT INTO camps (title, camp_date, location, hospital) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $title, $campDate, $location, $hospital);
        $stmt->execute();
        $newId = (int)$this->conn->insert_id;
        $stmt->close();

        $donors = $this->all("SELECT id FROM users WHERE role = 'donor' AND status = 'active'");
        $msg = "New blood donation camp announced: " . $title . " (" . $location . ")";
        foreach ($donors as $d) {
            $this->run("INSERT INTO notifications (user_id, message) VALUES (?, ?)", "is", [(int)$d["id"], $msg]);
        }
        return $newId;
    }

    public function writeLog($message) {
        $logFile = ROOT . "/logs/activity.log";
        $f = fopen($logFile, "a");
        if ($f) {
            fwrite($f, date("Y-m-d H:i:s") . " | " . $message . "\n");
            fclose($f);
        }
    }

    public function readLog($limit = 10) {
        $logFile = ROOT . "/logs/activity.log";
        $lines = [];
        if (file_exists($logFile)) {
            $f = fopen($logFile, "r");
            if ($f) {
                while (!feof($f)) {
                    $raw = fgets($f);
                    if ($raw !== false) {
                        $line = trim($raw);
                        if ($line !== "") {
                            $lines[] = $line;
                        }
                    }
                }
                fclose($f);
            }
        }
        return array_slice(array_reverse($lines), 0, $limit);
    }
}
?>
