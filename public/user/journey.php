<?php
declare(strict_types=1);
/**
 * Legacy redirect stub: journey.php -> home.php bottom-sheet journey.
 * Phase B3: 302 redirect preserving doc_id/route_label/route_key.
 */
require_once __DIR__ . '/../../app/inc/config/config.php';

$userBase = (string)(defined('APP_BASE') ? APP_BASE : '') . '/user';
$userBase = rtrim($userBase, '/');
if ($userBase === '/user') {
  $userBase = '';
}
$userBase = $userBase ?: '/user';

$docId = isset($_GET['doc_id']) ? (int)$_GET['doc_id'] : 0;
$routeLabel = isset($_GET['route_label']) ? trim((string)$_GET['route_label']) : '';
$routeKey = isset($_GET['route_key']) ? (string)$_GET['route_key'] : '';

if (($docId <= 0 || $routeLabel === '') && $routeKey !== '') {
  $parts = explode('|', $routeKey, 2);
  $parsedDoc = isset($parts[0]) ? (int)$parts[0] : 0;
  $parsedRl = (string)($parts[1] ?? '');
  if ($parsedDoc > 0 && $parsedRl !== '') {
    $docId = $parsedDoc;
    $routeLabel = $parsedRl;
  }
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

if ($docId > 0 && $routeLabel !== '') {
  $location = $scheme . '://' . $host . $userBase . '/home.php?sheet=journey&doc_id=' . $docId . '&route_label=' . urlencode($routeLabel);
} else {
  $location = $scheme . '://' . $host . $userBase . '/home.php?sheet=saved';
}

header('Location: ' . $location, true, 302);
exit;
