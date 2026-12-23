<?php

class User extends Model {

    const ELIGIBLE = "role = 'donor' AND status = 'active' AND available = 1
                      AND (last_donated IS NULL OR last_donated <= DATE_SUB(CURDATE(), INTERVAL 90 DAY))";

    public function find($id) {
        return $this->one("SELECT * FROM users WHERE id = ?", "i", [$id]);
    }
    public function findByEmail($email) {
        return $this->one("SELECT * FROM users WHERE email = ?", "s", [$email]);
    }
    public function emailTaken($email, $exceptId = 0) {
        return (bool)$this->one("SELECT id FROM users WHERE email = ? AND id <> ?", "si", [$email, $exceptId]);
    }

    public function findByContact($email, $phone) {
        return $this->one("SELECT id FROM users WHERE email = ? AND phone = ?", "ss", [$email, $phone]);
    }

    public function create($d) {
        $this->run(
            "INSERT INTO users (name, email, phone, password, role, blood_group, area, hospital, last_donated, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            "ssssssssss",
            [$d["name"], $d["email"], $d["phone"], $d["password"], $d["role"], $d["blood_group"],
             $d["area"], $d["hospital"], $d["last_donated"], $d["status"]]);
        return $this->conn->insert_id;
    }
    public function updateInfo($id, $name, $email, $phone, $area, $hospital) {
        $this->run("UPDATE users SET name = ?, email = ?, phone = ?, area = ?, hospital = ? WHERE id = ?",
                   "sssssi", [$name, $email, $phone, $area, $hospital, $id]);
    }
    public function updatePassword($id, $hash) {
        $this->run("UPDATE users SET password = ? WHERE id = ?", "si", [$hash, $id]);
    }
    public function updatePhoto($id, $file) {
        $this->run("UPDATE users SET photo = ? WHERE id = ?", "si", [$file, $id]);
    }
    public function delete($id) {
        $this->run("DELETE FROM users WHERE id = ?", "i", [$id]);
    }

    public function findActiveDonor($id) {
        return $this->one("SELECT id, name, blood_group, area FROM users WHERE id = ? AND role = 'donor' AND status = 'active'", "i", [$id]);
    }
    public function searchDonors($group, $area, $onlyAvailable) {
        $sql = "SELECT id, name, blood_group, area, available, last_donated FROM users
                WHERE role = 'donor' AND status = 'active' AND blood_group = ? AND area = ?";
        if ($onlyAvailable) {
            $sql .= " AND available = 1 AND (last_donated IS NULL OR last_donated <= DATE_SUB(CURDATE(), INTERVAL 90 DAY))";
        }
        $sql .= " ORDER BY last_donated ASC, name ASC";
        return $this->all($sql, "ss", [$group, $area]);
    }
    public function eligibleDonorIds($group, $area) {
        $rows = $this->all("SELECT id FROM users WHERE " . self::ELIGIBLE . " AND blood_group = ? AND area = ?", "ss", [$group, $area]);
        return array_column($rows, "id");
    }
    public function bloodBankIds($area) {
        $rows = $this->all("SELECT id FROM users WHERE role = 'staff' AND status = 'active' AND area = ?", "s", [$area]);
        return array_column($rows, "id");
    }
    public function idsByRole($role) {
        $rows = $this->all("SELECT id FROM users WHERE role = ? AND status = 'active'", "s", [$role]);
        return array_column($rows, "id");
    }

    public function donorCounts() {
        $map = [];
        foreach ($this->all("SELECT blood_group, area, COUNT(*) AS c FROM users WHERE " . self::ELIGIBLE . " GROUP BY blood_group, area") as $r) {
            $map[$r["blood_group"] . "|" . $r["area"]] = (int)$r["c"];
        }
        return $map;
    }
    public function bankCounts() {
        $map = [];
        foreach ($this->all("SELECT area, COUNT(*) AS c FROM users WHERE role = 'staff' AND status = 'active' GROUP BY area") as $r) {
            $map[$r["area"]] = (int)$r["c"];
        }
        return $map;
    }

    public function adminList($filter, $q) {
        $sql = "SELECT id, name, email, role, area, hospital, status, photo FROM users WHERE role <> 'admin'";
        $types = "";
        $params = [];
        if (in_array($filter, ["donor", "recipient", "staff"])) {
            $sql .= " AND role = ?";
            $types .= "s";
            $params[] = $filter;
        } elseif ($filter === "pending") {
            $sql .= " AND status = 'pending'";
        }
        if ($q !== "") {
            $sql .= " AND (name LIKE ? OR email LIKE ?)";
            $types .= "ss";
            $params[] = "%" . $q . "%";
            $params[] = "%" . $q . "%";
        }
        $sql .= " ORDER BY created_at DESC, id DESC";
        return $this->all($sql, $types, $params);
    }

    public function adminCounts() {
        $row = $this->one("SELECT COUNT(*) AS total,
                                  SUM(role = 'donor') AS donor, SUM(role = 'recipient') AS recipient,
                                  SUM(role = 'staff') AS staff, SUM(status = 'pending') AS pending
                           FROM users WHERE role <> 'admin'");
        return ["all" => (int)$row["total"], "donor" => (int)$row["donor"], "recipient" => (int)$row["recipient"],
                "staff" => (int)$row["staff"], "pending" => (int)$row["pending"]];
    }
    public function setStatus($id, $status) {
        $this->run("UPDATE users SET status = ? WHERE id = ?", "si", [$status, $id]);
    }
    public function pendingList() {
        return $this->all("SELECT id, name, role, area, hospital FROM users WHERE status = 'pending' AND role <> 'admin' ORDER BY created_at ASC");
    }
    public function activeDonorCount() {
        return (int)$this->one("SELECT COUNT(*) AS c FROM users WHERE role = 'donor' AND status = 'active'")["c"];
    }

    public function donorsPerGroup() {
        $map = array_fill_keys(GROUPS, 0);
        foreach ($this->all("SELECT blood_group, COUNT(*) AS c FROM users WHERE role = 'donor' AND status = 'active' AND blood_group IS NOT NULL GROUP BY blood_group") as $r) {
            $map[$r["blood_group"]] = (int)$r["c"];
        }
        return $map;
    }

    public function idsForAudience($audience) {
        if ($audience === "all") {
            $rows = $this->all("SELECT id FROM users WHERE status = 'active' AND role <> 'admin'");
        } else {
            $rows = $this->all("SELECT id FROM users WHERE status = 'active' AND role = ?", "s", [$audience]);
        }
        return array_column($rows, "id");
    }
}
