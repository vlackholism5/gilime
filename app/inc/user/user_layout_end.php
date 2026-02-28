<?php
$currentScript = basename($_SERVER['SCRIPT_NAME']);
$base = APP_BASE . '/user';
?>
    <!-- 공통 하단 내비게이션: 메뉴 · 발견 · 이슈 · 저장 (대중교통 제거, 네이버 지도 참고) -->
    <nav class="g-bottom-nav g-home-bottom-nav" aria-label="하단 내비게이션">
      <button type="button" id="g-nav-drawer-trigger" class="g-nav-item g-nav-item-menu" aria-label="메뉴" aria-expanded="false">
        <span class="g-nav-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" class="g-nav-icon-svg"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-list"></use></svg>
        </span>
        <span class="g-nav-label">메뉴</span>
      </button>
      <a class="g-nav-item <?= $currentScript === 'home.php' ? 'active' : '' ?>" href="<?= $base ?>/home.php">
        <span class="g-nav-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" class="g-nav-icon-svg"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-place"></use></svg>
        </span>
        <span class="g-nav-label">홈</span>
      </a>
      <a class="g-nav-item <?= $currentScript === 'issues.php' ? 'active' : '' ?>" href="<?= $base ?>/home.php?sheet=issue_list">
        <span class="g-nav-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" class="g-nav-icon-svg"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-issue"></use></svg>
        </span>
        <span class="g-nav-label">이슈</span>
      </a>
      <a class="g-nav-item <?= $currentScript === 'my_routes.php' ? 'active' : '' ?>" href="<?= $base ?>/home.php?sheet=saved">
        <span class="g-nav-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" class="g-nav-icon-svg"><use href="<?= APP_BASE ?>/public/assets/icons/gilaime_nav.svg#icon-star"></use></svg>
        </span>
        <span class="g-nav-label">저장</span>
      </a>
    </nav>

    <!-- Side Drawer: 메뉴에서 열림 (모든 페이지 공통) -->
    <div id="g-side-drawer" class="g-side-drawer" aria-hidden="true">
      <div class="g-side-drawer-backdrop" id="g-drawer-backdrop" aria-hidden="true"></div>
      <div class="g-side-drawer-panel">
        <button type="button" id="g-drawer-close" class="g-drawer-close" aria-label="닫기">닫기</button>
        <nav class="g-drawer-nav" aria-label="메뉴">
          <a href="<?= $base ?>/home.php?sheet=saved" class="g-drawer-link">마이노선</a>
          <a href="<?= $base ?>/settings.php" class="g-drawer-link">설정</a>
        </nav>
        <div class="g-drawer-section" aria-label="배경 스타일">
          <span class="g-drawer-section-title">배경 스타일</span>
          <div class="g-drawer-bg-options" role="group">
            <button type="button" class="g-drawer-bg-opt" data-shell-bg="lime" aria-pressed="true">라임</button>
            <button type="button" class="g-drawer-bg-opt" data-shell-bg="ios" aria-pressed="false">iOS</button>
          </div>
        </div>
      </div>
    </div>
  </main>
  </div>
  </div>
  <script>
  (function(){
    var drawer = document.getElementById('g-side-drawer');
    var trigger = document.getElementById('g-nav-drawer-trigger');
    var closeBtn = document.getElementById('g-drawer-close');
    var backdrop = document.getElementById('g-drawer-backdrop');
    if (!drawer || !trigger) return;
    function openDrawer() { drawer.setAttribute('aria-hidden', 'false'); trigger.setAttribute('aria-expanded', 'true'); document.body.classList.add('is-drawer-open'); }
    function closeDrawer() { drawer.setAttribute('aria-hidden', 'true'); trigger.setAttribute('aria-expanded', 'false'); document.body.classList.remove('is-drawer-open'); }
    trigger.addEventListener('click', function(e) { e.preventDefault(); openDrawer(); });
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    /* 배경 스타일: localStorage gilaime_shell_bg = "lime" | "ios" */
    var STORAGE_KEY = 'gilaime_shell_bg';
    function getShellBg() { try { return localStorage.getItem(STORAGE_KEY) || 'lime'; } catch (e) { return 'lime'; } }
    function setShellBg(val) {
      try { localStorage.setItem(STORAGE_KEY, val); } catch (e) {}
      document.body.setAttribute('data-shell-bg', val);
      var opts = drawer.querySelectorAll('.g-drawer-bg-opt');
      opts.forEach(function(btn) {
        var isActive = (btn.getAttribute('data-shell-bg') === val);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        btn.classList.toggle('active', isActive);
      });
    }
    document.body.setAttribute('data-shell-bg', getShellBg());
    drawer.querySelectorAll('.g-drawer-bg-opt').forEach(function(btn) {
      btn.addEventListener('click', function() { setShellBg(btn.getAttribute('data-shell-bg')); });
    });
    setShellBg(getShellBg()); /* 버튼 active 상태 동기화 */
  })();
  </script>
  <?php if ($currentScript === 'home.php'): ?>
  <script>
    window.GILAIME_API_BASE = <?= json_encode(APP_BASE, JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  <!-- 홈 화면 지도 연동 스크립트 -->
  <script src="<?= APP_BASE ?>/public/assets/js/home_map.js"></script>
  <!-- 자동완성 스크립트 -->
  <script src="<?= APP_BASE ?>/public/assets/js/route_autocomplete.js"></script>
  <?php endif; ?>
</body>
</html>