<?php
/**
 * DEBUG LOGGER for process-form.php
 * This file logs ALL requests to help debug form submission issues
 */

$logFile = __DIR__ . '/form-debug.log';
$timestamp = date('Y-m-d H:i:s');

$logData = [
    'timestamp' => $timestamp,
    'method' => $_SERVER['REQUEST_METHOD'],
    'url' => $_SERVER['REQUEST_URI'] ?? 'unknown',
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'post_data' => $_POST,
    'get_data' => $_GET,
    'headers' => getallheaders()
];

file_put_contents($logFile, json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n---\n", FILE_APPEND);
?>
