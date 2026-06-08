<?php
ob_start();
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$routes = [
    '/'                   => ['ProductController', 'index'],
    '/productos'          => ['ProductController', 'index'],
    '/productos/crear'    => ['ProductController', 'create'],
    '/productos/editar'   => ['ProductController', 'edit'],
    '/productos/eliminar' => ['ProductController', 'delete'],
    '/api/producto'       => ['ProductController', 'api'],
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