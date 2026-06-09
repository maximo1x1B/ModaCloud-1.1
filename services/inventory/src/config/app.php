<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
define("BASE_URL", "");
spl_autoload_register(function ($class) {
    $path = __DIR__ . "/../controllers/" . $class . ".php";
    if (file_exists($path)) require_once $path;
});