<?php

require_once 'Logger.php';

$logger = Logger::getInstance();

$uri = parse_url($_SERVER['REQUEST_URI'])['path'];

$routes = [
    '/' => 'controllers/index.php',
    '/about' => 'controllers/about.php',
    '/contact' => 'controllers/contact.php',
];

// Log request start with high-cardinality and high-dimensionality fields
$logger->enrich([
    'http' => [
        'method' => $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN',
        'path' => $uri,
        'query' => $_SERVER['QUERY_STRING'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'referer' => $_SERVER['HTTP_REFERER'] ?? null,
    ],
    'php' => [
        'version' => PHP_VERSION,
        'sapi' => PHP_SAPI,
    ],
]);

$logger->info('request_started');

$responseCode = 200;
$error = null;

try {
    routeToController($uri, $routes);
} catch (\Throwable $e) {
    $responseCode = 500;
    $error = $e;
    $logger->error('uncaught_exception', $e);
    http_response_code(500);
    require "views/404.php";
} finally {
    // Wide event emitted in finally block - fires on both success and failure
    $logger->logRequestCompletion($responseCode, $error);
}

function routeToController($uri, $routes) {
    $logger = Logger::getInstance();
    
    if (array_key_exists($uri, $routes)) {
        $controller = $routes[$uri];
        $logger->enrich([
            'route' => [
                'matched' => true,
                'controller' => $controller,
            ],
        ]);
        require $controller;
    } else {
        $logger->enrich([
            'route' => [
                'matched' => false,
            ],
        ]);
        throw new \Exception("Route not found: {$uri}");
    }
}

function abort($code = 404) {
    $logger = Logger::getInstance();
    $logger->enrich([
        'http' => [
            'status_code' => $code,
        ],
    ]);
    
    http_response_code($code);
    require "views/{$code}.php";
    
    // Log completion before dying
    $logger->logRequestCompletion($code);
    die();
}
