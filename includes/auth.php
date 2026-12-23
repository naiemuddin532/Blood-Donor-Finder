<?php

function current_user($conn) {
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (isset($_SESSION["user_id"])) {
        $model = new User($conn);
        $row = $model->find($_SESSION["user_id"]);
        if ($row && $row["status"] === "active") {
            $user = $row;
        } else {
            session_unset();
            session_destroy();
        }
    }
    return $user;
}

function require_login($conn, $role = "") {
    $user = current_user($conn);
    if (!$user) {
        $to = url("auth/login", ["reason" => "login"]);
        if (is_ajax()) { json_out(["success" => false, "errors" => ["Please login first"], "redirect" => $to], 401); }
        header("Location: " . $to);
        exit;
    }
    if ($role !== "" && $user["role"] !== $role) {
        $to = url(home_page($user["role"]));
        if (is_ajax()) { json_out(["success" => false, "errors" => ["Not allowed"], "redirect" => $to], 403); }
        header("Location: " . $to);
        exit;
    }
    $requests = new BloodRequest($conn);
    $requests->expireOld();
    return $user;
}

function home_page($role) {
    $map = ["recipient" => "recipient/dashboard", "donor" => "donor/dashboard", "staff" => "hospital/dashboard", "admin" => "admin/dashboard"];
    return page_exists($map[$role] ?? "") ? $map[$role] : "profile/show";
}
function page_exists($route) {
    $c = explode("/", $route)[0];
    return $c !== "" && is_file(ROOT . "/controllers/" . ucfirst($c) . "Controller.php");
}
?>
