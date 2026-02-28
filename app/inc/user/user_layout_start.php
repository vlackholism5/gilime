<?php
if (!defined('APP_BASE')) require_once __DIR__ . '/../../app/inc/config/config.php';

// 페이지별 설정 기본값
$pageTitle = $pageTitle ?? 'GILIME';
$mainClass = $mainClass ?? '';
$currentScript = basename($_SERVER['SCRIPT_NAME']);

// 페이지에서 주입하는 head 추가분(문자열)
$extraHeadHtml = $extraHeadHtml ?? '';
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?= htmlspecialchars((string)$pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

  <!-- Vendor -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />

  <?php
    // HOME에서만 Leaflet CSS
    if ($currentScript === 'home.php') :
  ?>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <?php endif; ?>

  <!-- Page-injected head -->
  <?= $extraHeadHtml ?>

  <!-- User app shell (mobile-web frame); load only for user layout, not admin -->
  <link rel="stylesheet" href="<?= (defined('APP_BASE') ? APP_BASE : '') ?>/public/assets/css/09_user_shell.css" />

</head>
<body class="gilaime-app is-user">
  <div class="g-app-shell">
    <div class="g-app-viewport">
  <main class="<?= htmlspecialchars((string)$mainClass, ENT_QUOTES, 'UTF-8') ?>">