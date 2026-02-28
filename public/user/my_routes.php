<?php
declare(strict_types=1);
/**
 * Legacy redirect stub: my_routes.php -> home.php bottom-sheet saved.
 * Phase B1: 302 redirect.
 */
require_once __DIR__ . '/../../app/inc/config/config.php';

$userBase = (string)(defined('APP_BASE') ? APP_BASE : '') . '/user';
$userBase = rtrim($userBase, '/');
if ($userBase === '/user') {
  $userBase = '';
}
$userBase = $userBase ?: '/user';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$location = $scheme . '://' . $host . $userBase . '/home.php?sheet=saved';

header('Location: ' . $location, true, 302);
exit;
