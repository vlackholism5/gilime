<?php
declare(strict_types=1);
/**
 * Legacy redirect stub: issues.php -> home.php bottom-sheet issue_list.
 * Phase A2: 302 redirect. Preserve filter, sort, page (FACT: used in L17-19 of original).
 */
require_once __DIR__ . '/../../app/inc/config/config.php';

$userBase = (string)(defined('APP_BASE') ? APP_BASE : '') . '/user';
$userBase = rtrim($userBase, '/');
if ($userBase === '/user') {
  $userBase = '';
}
$userBase = $userBase ?: '/user';

$params = ['sheet' => 'issue_list'];
if (isset($_GET['filter']) && trim((string)$_GET['filter']) !== '') {
  $params['filter'] = trim((string)$_GET['filter']);
}
if (isset($_GET['sort']) && trim((string)$_GET['sort']) !== '') {
  $params['sort'] = trim((string)$_GET['sort']);
}
if (isset($_GET['page']) && (int)$_GET['page'] > 1) {
  $params['page'] = (int)$_GET['page'];
}

$query = http_build_query($params);
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$location = $scheme . '://' . $host . $userBase . '/home.php?' . $query;
header('Location: ' . $location, true, 302);
exit;
