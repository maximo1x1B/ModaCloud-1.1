<?php
ob_start();
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$routes = [
    '/'         => ['AuthController', 'login'],
    '/login'    => ['AuthController', 'login'],
    '/register' => ['AuthController', 'register'],
    '/logout'   => ['AuthController', 'logout'],
];

function resolve($routes) {
    $request = strtok($_SERVER['REQUEST_URI'], '?');
    $request = rtrim($request, '/') ?: '/';
    if (array_key_exists($request, $routes)) {
        [$class, $method] = $routes[$request];
        $controller = new $class();
        $controller->$method();
    } else {
        http_response_code(404);
        echo '<h1>404 - No encontrado</h1>';
    }
}
resolve($routes);