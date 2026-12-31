<?php
// This response only clears the requesting browser's cache, never its login or data.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['success' => false]);
    exit;
}
// A custom header requires a preflight for cross-origin callers; no CORS is enabled.
if (($_SERVER['HTTP_X_PROMOFLOW_CACHE_REFRESH'] ?? '') !== '1') {
    http_response_code(400);
    echo json_encode(['success' => false]);
    exit;
}
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (($_SESSION['is_logged'] ?? false) !== true) {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit;
}
session_write_close();
header('Clear-Site-Data: "cache"');
echo json_encode(['success' => true]);
