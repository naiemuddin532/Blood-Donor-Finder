<?php

function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}

function base_path() {
    return rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/");
}

function url($route, $params = []) {
    $query = $params ? "&" . http_build_query($params) : "";
    return base_path() . "/index.php?url=" . $route . $query;
}

function asset($path) {
    return base_path() . "/" . $path;
}

function render($view, $data = [], $showNavbar = true) {
    global $conn, $url;
    $route = $url;
    $user = current_user($conn);
    $data += ["title" => "Blood Donor Finder", "bodyClass" => "", "scripts" => []];
    $flash = take_flash();

    if ($showNavbar && $user) {
        $notif = new Notification($conn);
        $bellUnread = $notif->unreadCount($user["id"]);
        $items = $notif->latest($user["id"], 6);
    }
    extract($data);
    require ROOT . "/views/layouts/header.php";
    require ROOT . "/views/" . $view . ".php";
    require ROOT . "/views/layouts/footer.php";
}

function partial($view, $data = []) {
    extract($data);
    ob_start();
    require ROOT . "/views/" . $view . ".php";
    return ob_get_clean();
}
function redirect($route) {
    header("Location: " . url($route));
    exit;
}

function json_out($data, $code = 200) {
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data);
    exit;
}

function json_success($message = "", $extra = []) {
    json_out(["success" => true, "message" => $message] + $extra);
}
function json_errors($errors) {
    json_out(["success" => false, "errors" => (array)$errors]);
}
function is_ajax() {
    return ($_SERVER["HTTP_X_REQUESTED_WITH"] ?? "") === "XMLHttpRequest";
}
function is_post() {
    return $_SERVER["REQUEST_METHOD"] === "POST";
}

function input($key, $default = "") {
    $from = is_post() ? $_POST : $_GET;
    return trim((string)($from[$key] ?? $default));
}

function require_post() {
    if (!is_post()) { json_errors(["Wrong request."]); }
}

function set_flash($text, $type = "success") {
    $_SESSION["flash"] = ["text" => $text, "type" => $type];
}
function take_flash() {
    $f = $_SESSION["flash"] ?? null;
    unset($_SESSION["flash"]);
    return $f;
}

function csrf_token() {
    if (!isset($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function check_csrf($token, $isJson = false) {
    if (!hash_equals($_SESSION["csrf"] ?? "", (string)$token)) {
        if ($isJson) {
            json_out(["success" => false, "errors" => ["Invalid CSRF token."]], 403);
        }
        http_response_code(403);
        exit("Invalid CSRF token.");
    }
}

function initials($name) {
    $parts = explode(" ", trim($name));
    $a = strtoupper(substr($parts[0], 0, 1));
    $b = isset($parts[1]) ? strtoupper(substr($parts[1], 0, 1)) : "";
    return $a . $b;
}
function avatar_html($user) {
    if (!empty($user["photo"])) {
        return '<img src="' . e(asset("uploads/" . $user["photo"])) . '" alt="">';
    }
    return e(initials($user["name"]));
}
function time_ago($datetime) {
    $min = max(0, round((time() - strtotime($datetime)) / 60));
    if ($min < 60)   return $min . " min ago";
    if ($min < 1440) return round($min / 60) . " hr ago";
    return round($min / 1440) . " days ago";
}

function needed_text($r) {
    if ($r["status"] !== "open" && $r["status"] !== "accepted") {
        return "Needed " . $r["units"] . " unit(s)";
    }
    $h = round((strtotime($r["needed_by"]) - time()) / 3600);
    if ($h < 24) return "Needed within " . max($h, 1) . " hours";
    return "Needed within " . round($h / 24) . " days";
}

function is_eligible($lastDonated) {
    if (!$lastDonated) return true;
    return (time() - strtotime($lastDonated)) / 86400 >= 90;
}
function last_donated_text($lastDonated) {
    if (!$lastDonated) return "Never donated";
    $days = floor((time() - strtotime($lastDonated)) / 86400);
    if ($days < 30) return $days . " days ago";
    return floor($days / 30) . " months ago";
}

function urgency_from_hours($h) {
    if ($h <= 6)  return "high";
    if ($h <= 24) return "medium";
    return "low";
}
function urgency_chip($u) {
    return '<span class="chip chip-' . e($u) . '">' . e(ucfirst($u)) . '</span>';
}
function status_chip($s) {
    return '<span class="chip st-' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}

function options($list, $selected) {
    $html = "";
    foreach ($list as $item) {
        $sel = ($item === $selected) ? " selected" : "";
        $html .= '<option value="' . e($item) . '"' . $sel . '>' . e($item) . '</option>';
    }
    return $html;
}

function bar_chart($counts) {
    $max = max(1, max($counts ?: [0]));
    $html = '<div class="bars">';
    foreach ($counts as $label => $n) {
        $html .= '<div class="bar-col"><span>' . (int)$n . '</span><div class="bar" style="height:' . round($n / $max * 100) . '%"></div><small>' . e($label) . '</small></div>';
    }
    return $html . '</div>';
}

function donut_chart($counts, $colors) {
    $total = array_sum($counts);
    $parts = [];
    $legend = "";
    $start = 0;
    $i = 0;
    foreach ($counts as $label => $n) {
        $end = $start + ($total ? $n / $total * 100 : 0);
        $parts[] = $colors[$i] . " " . $start . "% " . $end . "%";
        $legend .= '<div><i style="background:' . $colors[$i] . '"></i>' . e($label) . ' <b>' . (int)$n . '</b></div>';
        $start = $end;
        $i++;
    }
    $bg = $total ? "conic-gradient(" . implode(",", $parts) . ")" : "#eceef4";
    return '<div class="donut-wrap"><div class="donut" style="background:' . $bg . '"><span>' . (int)$total . '</span></div><div class="legend">' . $legend . '</div></div>';
}

function hbar_chart($counts) {
    $max = max(1, max($counts ?: [0]));
    $html = "";
    foreach ($counts as $label => $n) {
        $html .= '<div class="hbar-row"><span>' . e($label) . '</span><div class="hbar"><i style="width:' . round($n / $max * 100) . '%"></i></div><b>' . (int)$n . '</b></div>';
    }
    return $html ?: '<p class="muted">No data.</p>';
}

function line_chart($counts) {
    $max = max(1, max($counts ?: [0]));
    $points = "";
    $dots = "";
    $index = 0;
    foreach ($counts as $label => $n) {
        $x = 30 + $index * 52;
        $y = 120 - ($n / $max) * 100;
        $points .= $x . "," . $y . " ";
        $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="4" fill="#c8102e"/>'
               . '<text x="' . $x . '" y="' . ($y - 9) . '" text-anchor="middle" font-size="11" fill="#6b7088">' . (int)$n . '</text>'
               . '<text x="' . $x . '" y="145" text-anchor="middle" font-size="11" fill="#6b7088">' . e($label) . '</text>';
        $index++;
    }
    return '<svg class="line-chart" viewBox="0 0 320 150"><polyline points="' . $points . '" fill="none" stroke="#c8102e" stroke-width="3"/>' . $dots . '</svg>';
}
?>
