<?php

class Model {
    protected $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    protected function all($sql, $types = "", $params = []) {
        $stmt = $this->conn->prepare($sql);
        if ($types !== "") { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    protected function one($sql, $types = "", $params = []) {
        $rows = $this->all($sql, $types, $params);
        return $rows ? $rows[0] : null;
    }

    protected function run($sql, $types = "", $params = []) {
        $stmt = $this->conn->prepare($sql);
        if ($types !== "") { $stmt->bind_param($types, ...$params); }
        $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();
        return $changed;
    }
}
