<?php
declare(strict_types=1);
/**
 * 디자인 시스템 CSS 링크 (gilaime_ui.css 대체)
 * 로드 순서: 00_reset → 01_tokens → 02_typography → 03~08
 * @param bool $with_leaflet_guard HOME 등 Leaflet 사용 페이지에서 true
 */
function design_system_css_links(bool $with_leaflet_guard = false): string {
  $base = defined('APP_BASE') ? APP_BASE : '';
  $files = [
    '00_reset.css',
    '01_tokens.css',
    '02_typography.css',
    '03_shell_map.css',
    '04_shell_overlays.css',
    '05_components_core.css',
    '06_components_route.css',
    '07_components_issue.css',
    '08_adapter_home.css',
  ];
  $out = [];
  foreach ($files as $f) {
    $out[] = '<link rel="stylesheet" href="' . htmlspecialchars($base . '/public/assets/css/' . $f, ENT_QUOTES, 'UTF-8') . '" />';
  }
  if ($with_leaflet_guard) {
    $out[] = '<link rel="stylesheet" href="' . htmlspecialchars($base . '/public/assets/css/leaflet_guard.css', ENT_QUOTES, 'UTF-8') . '" />';
  }
  return implode("\n  ", $out);
}
