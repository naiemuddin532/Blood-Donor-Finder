<?php
date_default_timezone_set("Asia/Dhaka");

define("ROOT", dirname(__DIR__));

try {
    $conn = new mysqli("localhost", "root", "", "blood_donor_finder");
    $conn->set_charset("utf8mb4");
    $conn->query("SET time_zone = '+06:00'");
} catch (mysqli_sql_exception $e) {
    file_put_contents(ROOT . "/logs/error.log", date("Y-m-d H:i:s") . " | DB ERROR | " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    die("Database connection failed.");
}

const GROUPS        = ["A+", "A-", "B+", "B-", "O+", "O-", "AB+", "AB-"];
const AREAS         = ["Mirpur", "Dhanmondi", "Uttara", "Mohammadpur", "Gulshan"];
const MAX_PER_DAY   = 3;
const ADMIN_CODE    = "NNNT";
const REMEMBER_DAYS = 30;
?>
