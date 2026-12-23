<?php

class BloodRequest extends Model {

    public function expireOld() {
        $this->run("UPDATE requests SET status = 'expired' WHERE status = 'open' AND needed_by < NOW()");
    }

    public function createFor($user, $d) {
        $row = $this->one("SELECT COUNT(*) AS c FROM requests WHERE recipient_id = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)", "i", [$user["id"]]);
        if ($row["c"] >= MAX_PER_DAY) {
            return "You can post only " . MAX_PER_DAY . " requests in 24 hours";
        }

        $this->run(
            "INSERT INTO requests (recipient_id, blood_group, area, hospital, units, hours, urgency, needed_by, target_donor_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), ?)",
            "isssiisii",
            [$user["id"], $d["group"], $d["area"], $d["hospital"], $d["units"], $d["hours"],
             urgency_from_hours($d["hours"]), $d["hours"], $d["target"]]);

        $users = new User($this->conn);
        $notif = new Notification($this->conn);
        $msg = $d["group"] . " blood needed at " . $d["hospital"] . " (" . $d["area"] . ")";
        if ($d["target"]) {
            $notif->add($d["target"], "Direct request: " . $msg);
        } else {
            $notif->addToMany($users->eligibleDonorIds($d["group"], $d["area"]), "Urgent: " . $msg);
            $notif->addToMany($users->bloodBankIds($d["area"]), "New area request: " . $msg);
        }
        return "";
    }

    public function findMine($id, $userId) {
        return $this->one("SELECT * FROM requests WHERE id = ? AND recipient_id = ?", "ii", [$id, $userId]);
    }
    public function setStatus($id, $status) {
        $this->run("UPDATE requests SET status = ? WHERE id = ?", "si", [$status, $id]);
    }
    public function setRating($id, $stars) {
        $this->run("UPDATE requests SET rating = ? WHERE id = ?", "ii", [$stars, $id]);
    }

    public function countsByStatus($userId) {
        $count = ["open" => 0, "accepted" => 0, "fulfilled" => 0, "expired" => 0, "cancelled" => 0];
        foreach ($this->all("SELECT status, COUNT(*) AS c FROM requests WHERE recipient_id = ? GROUP BY status", "i", [$userId]) as $r) {
            $count[$r["status"]] = (int)$r["c"];
        }
        return $count;
    }

    public function ofUser($userId, $limit = 0) {
        $sql = "SELECT r.*, d.name AS donor_name, d.phone AS donor_phone FROM requests r
                LEFT JOIN users d ON d.id = r.accepted_by
                WHERE r.recipient_id = ? ORDER BY r.created_at DESC, r.id DESC";
        if ($limit > 0) { $sql .= " LIMIT " . (int)$limit; }
        return $this->all($sql, "i", [$userId]);
    }

    public function openCount() {
        return (int)$this->one("SELECT COUNT(*) AS c FROM requests WHERE status = 'open'")["c"];
    }

    public function statusCounts() {
        $map = ["Open" => 0, "Accepted" => 0, "Fulfilled" => 0, "Expired" => 0, "Cancelled" => 0];
        foreach ($this->all("SELECT status, COUNT(*) AS c FROM requests GROUP BY status") as $r) {
            $map[ucfirst($r["status"])] = (int)$r["c"];
        }
        return $map;
    }
    public function urgencyCounts() {
        $map = ["High" => 0, "Medium" => 0, "Low" => 0];
        foreach ($this->all("SELECT urgency, COUNT(*) AS c FROM requests GROUP BY urgency") as $r) {
            $map[ucfirst($r["urgency"])] = (int)$r["c"];
        }
        return $map;
    }
    public function areaCounts() {
        $map = array_fill_keys(AREAS, 0);
        foreach ($this->all("SELECT area, COUNT(*) AS c FROM requests GROUP BY area") as $r) {
            $map[$r["area"]] = (int)$r["c"];
        }
        return $map;
    }

    public function perMonth() {
        $map = [];
        for ($i = 5; $i >= 0; $i--) {
            $first = strtotime("first day of -" . $i . " month");
            $map[date("Y-m", $first)] = ["label" => date("M", $first), "count" => 0];
        }
        $from = date("Y-m-01", strtotime("first day of -5 month"));
        foreach ($this->all("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM requests WHERE created_at >= ? GROUP BY ym", "s", [$from]) as $r) {
            if (isset($map[$r["ym"]])) { $map[$r["ym"]]["count"] = (int)$r["c"]; }
        }
        $out = [];
        foreach ($map as $m) { $out[$m["label"]] = $m["count"]; }
        return $out;
    }
}
