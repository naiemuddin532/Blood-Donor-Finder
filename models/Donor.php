<?php
class Donor extends Model {
    public function updateAvailability($id, $available) {
        return $this->run("UPDATE users SET available = ? WHERE id = ? AND role = 'donor'", "ii", [$available, $id]);
    }

    public function getOpenRequests($donor) {
        return $this->all(
            "SELECT id, recipient_id, blood_group, area, hospital, units, urgency, needed_by, target_donor_id
             FROM requests
             WHERE status = 'open' AND blood_group = ?
               AND (target_donor_id = ? OR (target_donor_id IS NULL AND area = ?))
               AND id NOT IN (SELECT request_id FROM declined_requests WHERE donor_id = ?)
             ORDER BY FIELD(urgency, 'high', 'medium', 'low'), needed_by",
            "sisi",
            [$donor["blood_group"], $donor["id"], $donor["area"], $donor["id"]]
        );
    }

    public function getAcceptedRequests($id) {
        return $this->all(
            "SELECT r.id, r.blood_group, r.hospital, r.units, u.name, u.phone
             FROM requests r
             JOIN users u ON u.id = r.recipient_id
             WHERE r.accepted_by = ? AND r.status = 'accepted'
             ORDER BY r.id DESC",
            "i",
            [$id]
        );
    }

    public function countAnswered($id) {
        $row = $this->one("SELECT COUNT(*) AS total FROM requests WHERE accepted_by = ?", "i", [$id]);
        return (int)($row["total"] ?? 0);
    }

    public function acceptRequest($donor, $request) {
        $changed = $this->run(
            "UPDATE requests SET status = 'accepted', accepted_by = ? WHERE id = ? AND status = 'open'",
            "ii",
            [$donor["id"], $request["id"]]
        );
        if ($changed !== 1) {
            return false;
        }
        $msg = $donor["name"] . " accepted your " . $request["blood_group"] . " blood request";
        $this->run("INSERT INTO notifications (user_id, message) VALUES (?, ?)", "is", [$request["recipient_id"], $msg]);
        return true;
    }

    public function declineRequest($requestId, $donorId) {
        return $this->run(
            "INSERT IGNORE INTO declined_requests (request_id, donor_id) VALUES (?, ?)",
            "ii",
            [$requestId, $donorId]
        );
    }

    public function getDonations($id) {
        return $this->all(
            "SELECT d.id, d.donation_date, d.hospital, d.status, s.name AS verifier
             FROM donations d
             LEFT JOIN users s ON s.id = d.verified_by
             WHERE d.donor_id = ?
             ORDER BY d.donation_date DESC, d.id DESC",
            "i",
            [$id]
        );
    }

    public function donationExists($id, $date) {
        $row = $this->one(
            "SELECT id FROM donations WHERE donor_id = ? AND donation_date = ? AND status <> 'rejected'",
            "is",
            [$id, $date]
        );
        return $row !== null;
    }

    public function addDonation($donor, $date, $hospital) {
        $changed = $this->run(
            "INSERT INTO donations (donor_id, donation_date, hospital, status) VALUES (?, ?, ?, 'pending')",
            "iss",
            [$donor["id"], $date, $hospital]
        );
        if ($changed === 1) {
            $staffList = $this->all("SELECT id FROM users WHERE role = 'staff' AND status = 'active'");
            $msg = "New donation from " . $donor["name"] . " is waiting for verification";
            foreach ($staffList as $s) {
                $this->run("INSERT INTO notifications (user_id, message) VALUES (?, ?)", "is", [(int)$s["id"], $msg]);
            }
            return true;
        }
        return false;
    }

    public function getNextDate($donor) {
        $last = $donor["last_donated"];
        foreach ($this->getDonations($donor["id"]) as $d) {
            if ($d["status"] === "verified" && (!$last || $d["donation_date"] > $last)) {
                $last = $d["donation_date"];
            }
        }
        $next = $last ? date("Y-m-d", strtotime($last . " +3 months")) : date("Y-m-d");
        return [
            "last" => $last,
            "next" => $next,
            "eligible" => $next <= date("Y-m-d"),
        ];
    }

    public static function hospitalList() {
        return [
            "City Care Hospital",
            "Green Life Clinic",
            "Popular Diagnostic",
            "Square Hospital",
            "Mirpur General Hospital",
            "Community Blood Camp, Mirpur",
        ];
    }
}
?>
