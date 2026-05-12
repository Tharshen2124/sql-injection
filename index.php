<?php

// Define request start time for duration tracking
define('REQUEST_START_TIME', microtime(true));

require 'functions.php';
require 'Logger.php';
//require 'router.php';
require 'Database.php';

$config = require('config.php');

// Initialize logger early
$logger = logger();

// Log request start
$logger->log('request_started', [
    'route' => 'index',
    'handler' => 'index.php',
]);

try {
    $db = new Database($config['database']);
    $logger->enrich(['db_connected' => true]);
} catch (PDOException $e) {
    $logger->error('db_connection_failed', $e);
    http_response_code(500);
    exit('Internal Server Error');
}

// FIXED: Use prepared statement to prevent SQL injection
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// Enrich with user input context (high-cardinality)
$logger->enrich([
    'requested_id' => $id,
    'get_params' => array_keys($_GET),
]);

if ($id === null || $id < 1) {
    $logger->log('validation_failed', [
        'reason' => 'invalid_id',
        'provided_id' => $_GET['id'] ?? null,
    ]);
    http_response_code(400);
    $logger->finalize(400);
    exit('Invalid ID parameter');
}

$logger->log('db_query_start', ['query_type' => 'select_by_id']);

try {
    // Use prepared statement instead of string interpolation
    $statement = $db->connection->prepare("SELECT * FROM posts WHERE id = :id");
    $statement->execute(['id' => $id]);
    $posts = $statement->fetch();

    $logger->log('db_query_complete', [
        'rows_found' => $posts ? 1 : 0,
        'query_type' => 'select_by_id',
    ]);

    // Return structured response with logging
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'data' => $posts,
        'request_id' => $logger->getRequestId(),
    ]);

    $logger->finalize(200, ['response_size' => strlen(json_encode($posts))]);

} catch (PDOException $e) {
    $logger->error('db_query_failed', $e, [
        'query_type' => 'select_by_id',
        'requested_id' => $id,
    ]);
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
    $logger->finalize(500);
}
