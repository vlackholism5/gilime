<?php
declare(strict_types=1);
/**
 * Legacy redirect stub: issue.php -> home.php bottom-sheet issue_detail.
 * Phase A1: 302 redirect. Preserve id only.
 */
require_once __DIR__ . '/../../app/inc/config/config.php';

$userBase = (string)(defined('APP_BASE') ? APP_BASE : '') . '/user';
$userBase = rtrim($userBase, '/');
if ($userBase === '/user') {
  $userBase = '';
}
$userBase = $userBase ?: '/user';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $target = $userBase . '/home.php?sheet=issue_detail&id=' . $id;
} else {
    $target = $userBase . '/home.php?sheet=issue_list';
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$location = $scheme . '://' . $host . $target;
header('Location: ' . $location, true, 302);
exit;
