<?php

require_once __DIR__ . "/config/config.php";
require_once __DIR__ . "/includes/helpers.php";

session_set_cookie_params(["httponly" => true, "samesite" => "Lax", "path" => base_path() . "/"]);
session_start();
require_once __DIR__ . "/includes/auth.php";

spl_autoload_register(function ($class) {
    foreach (["models", "controllers"] as $folder) {
        $file = ROOT . "/" . $folder . "/" . $class . ".php";
        if (is_file($file)) { require_once $file; return; }
    }
});

$url    = trim($_GET["url"] ?? "", "/");
if ($url === "") { $url = "auth/login"; }
$parts  = explode("/", $url);
$page   = $parts[0];
$action = $parts[1] ?? "index";

if (!preg_match('/^[a-zA-Z]+$/', $page) || !preg_match('/^[a-zA-Z]+$/', $action) || !page_exists($page)) {
    http_response_code(404);
    echo "<h2>404 - Page not found</h2><a href='" . e(url("auth/login")) . "'>Go to login</a>";
    exit;
}

$class = ucfirst($page) . "Controller";
$controller = new $class($conn);
if (!is_callable([$controller, $action])) {
    http_response_code(404);
    echo "<h2>404 - Page not found</h2><a href='" . e(url("auth/login")) . "'>Go to login</a>";
    exit;
}
$controller->$action();
?>
