<?php
declare(strict_types=1);
/**
 * 공지/이벤트 — Console State Panel (좌 목록, 우 패널)
 * 항목 선택 시 페이지 이동 없이 우측 패널에 상세/수정/상태 변경/변경 이력 표시.
 */
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../app/inc/admin/admin_header.php';
require_once __DIR__ . '/../../app/inc/design_system_css.php';
require_admin();

$base = APP_BASE . '/admin';
$apiBase = $base . '/api';
$userBase = APP_BASE . '/user';

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>관리자 - 공지/이벤트 (콘솔)</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <?= design_system_css_links(false) ?>
  <style>
    .g-admin-console { display: flex; flex-wrap: wrap; gap: 1rem; min-height: 60vh; }
    .g-admin-console-list { flex: 1 1 400px; min-width: 0; }
    .g-admin-console-panel { flex: 0 1 420px; min-width: 280px; border: 1px solid var(--bs-border-color); border-radius: 0.375rem; background: #fff; }
    .g-admin-console-panel.empty { display: flex; align-items: center; justify-content: center; color: var(--bs-secondary); }
    .g-admin-console-panel .nav-tabs { flex-wrap: nowrap; }
    .g-admin-console-panel .nav-link { font-size: 0.875rem; padding: 0.35rem 0.5rem; }
    .g-state-btn { margin-right: 0.25rem; margin-bottom: 0.25rem; }
    .g-mutation-result { font-size: 0.8rem; margin-top: 0.5rem; }
    .g-mutation-result.success { color: var(--bs-success); }
    .g-mutation-result.fail { color: var(--bs-danger); }
    .g-list-row { cursor: pointer; }
    .g-list-row.selected { background-color: rgba(var(--bs-primary-rgb), 0.1); }
  </style>
</head>
<body class="gilaime-app">
  <main class="container-fluid py-4">
  <?php render_admin_nav(); ?>
  <?php render_admin_header([['label' => '공지/이벤트 (콘솔)', 'url' => null]], false); ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
      <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/notice_ops.php">기존 페이지 보기</a>
      <a class="btn btn-outline-secondary btn-sm" href="<?= h($userBase) ?>/notices.php" target="_blank" rel="noopener">사용자 미리보기</a>
    </div>
    <div id="g-bulk-actions" class="d-none">
      <span class="small text-muted me-2">선택 <strong id="g-bulk-count">0</strong>건</span>
      <button type="button" class="btn btn-gilaime-primary btn-sm" id="g-bulk-publish">일괄 발행</button>
      <button type="button" class="btn btn-outline-secondary btn-sm" id="g-bulk-archive">일괄 보관</button>
    </div>
  </div>

  <div class="g-admin-console">
    <div class="g-admin-console-list card g-card">
      <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
          <a href="#" class="btn btn-sm btn-outline-secondary g-filter" data-status="">전체</a>
          <a href="#" class="btn btn-sm btn-outline-secondary g-filter" data-status="draft">초안</a>
          <a href="#" class="btn btn-sm btn-outline-secondary g-filter" data-status="published">발행</a>
          <a href="#" class="btn btn-sm btn-outline-secondary g-filter" data-status="archived">보관</a>
          <span class="text-muted small">|</span>
          <a href="#" class="btn btn-sm btn-outline-secondary g-filter" data-category="notice">공지</a>
          <a href="#" class="btn btn-sm btn-outline-secondary g-filter" data-category="event">이벤트</a>
          <input type="search" class="form-control form-control-sm" id="g-search-q" placeholder="검색…" style="max-width: 120px;" />
        </div>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle g-table g-table-dense mb-0">
          <thead>
            <tr>
              <th><input type="checkbox" id="g-select-all" aria-label="전체 선택" /></th>
              <th class="mono">번호</th>
              <th>구분</th>
              <th>제목</th>
              <th>상태</th>
              <th>발행일시</th>
            </tr>
          </thead>
          <tbody id="g-list-tbody">
            <tr><td colspan="6" class="text-muted text-center py-4">로딩 중…</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="g-admin-console-panel card g-card" id="g-state-panel">
      <div class="card-body g-admin-console-panel empty" id="g-panel-empty">
        <p class="mb-0 small">목록에서 항목을 선택하세요.</p>
      </div>
      <div id="g-panel-content" class="d-none">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#g-tab-detail" type="button">상세</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#g-tab-edit" type="button">수정</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#g-tab-transition" type="button">상태 변경</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#g-tab-audit" type="button">변경 이력</button></li>
        </ul>
        <div class="card-body tab-content">
          <div class="tab-pane fade show active" id="g-tab-detail">
            <div id="g-detail-body"></div>
          </div>
          <div class="tab-pane fade" id="g-tab-edit">
            <form id="g-edit-form">
              <input type="hidden" name="id" id="g-edit-id" />
              <div class="mb-2">
                <label class="form-label small">구분</label>
                <select class="form-select form-select-sm" name="category" id="g-edit-category">
                  <option value="notice">공지</option>
                  <option value="event">이벤트</option>
                </select>
              </div>
              <div class="mb-2">
                <label class="form-label small">제목</label>
                <input class="form-control form-control-sm" type="text" name="title" id="g-edit-title" required maxlength="200" />
              </div>
              <div class="mb-2">
                <label class="form-label small">본문 (Markdown)</label>
                <textarea class="form-control form-control-sm" name="body_md" id="g-edit-body_md" rows="4" maxlength="50000"></textarea>
              </div>
              <div class="mb-2 form-check">
                <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="g-edit-is_pinned" />
                <label class="form-check-label small" for="g-edit-is_pinned">상단 고정</label>
              </div>
              <button type="submit" class="btn btn-gilaime-primary btn-sm">저장</button>
            </form>
            <div id="g-edit-result" class="g-mutation-result"></div>
          </div>
          <div class="tab-pane fade" id="g-tab-transition">
            <p class="small text-muted mb-2">현재 상태에 따라 허용된 전이만 표시됩니다.</p>
            <div id="g-transition-buttons"></div>
            <div id="g-transition-result" class="g-mutation-result"></div>
          </div>
          <div class="tab-pane fade" id="g-tab-audit">
            <p class="small text-muted mb-0">상태 전이는 서버 로그에 기록됩니다. 추적 ID로 검색할 수 있습니다.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script>
  (function() {
    var API = '<?= h($apiBase) ?>/notices.php';
    var state = { status: '', category: '', q: '', page: 1, selectedId: null, items: [], selectedIds: {} };

    function labelStatus(v) {
      if (v === 'draft') return '초안';
      if (v === 'published') return '발행';
      if (v === 'archived') return '보관';
      return '—';
    }
    function labelCategory(v) {
      if (v === 'notice') return '공지';
      if (v === 'event') return '이벤트';
      return '—';
    }

    function parseQuery() {
      var params = new URLSearchParams(window.location.search);
      state.status = params.get('status') || '';
      state.category = params.get('category') || '';
      state.q = params.get('q') || '';
      state.page = parseInt(params.get('page') || '1', 10);
      state.selectedId = params.get('id') ? parseInt(params.get('id'), 10) : null;
    }
    function pushState() {
      var params = new URLSearchParams();
      if (state.status) params.set('status', state.status);
      if (state.category) params.set('category', state.category);
      if (state.q) params.set('q', state.q);
      if (state.page > 1) params.set('page', String(state.page));
      if (state.selectedId) params.set('id', String(state.selectedId));
      var qs = params.toString();
      var url = qs ? '?'.concat(qs) : window.location.pathname;
      window.history.replaceState(state, '', url);
    }

    function fetchList() {
      var params = new URLSearchParams();
      if (state.status) params.set('status', state.status);
      if (state.category) params.set('category', state.category);
      if (state.q) params.set('q', state.q);
      params.set('page', String(state.page));
      params.set('per_page', '50');
      return fetch(API + '?' + params).then(function(r) { return r.json(); });
    }
    function fetchItem(id) {
      return fetch(API + '?id=' + id).then(function(r) { return r.json(); });
    }

    function renderList(data) {
      state.items = data.items || [];
      var tbody = document.getElementById('g-list-tbody');
      if (!tbody) return;
      if (state.items.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center py-4">항목이 없습니다.</td></tr>';
        updateFilterButtons();
        return;
      }
      tbody.innerHTML = state.items.map(function(item) {
        var id = item.id;
        var statusLabel = labelStatus(item.status);
        var statusClass = item.status === 'draft' ? 'bg-secondary' : item.status === 'published' ? 'bg-success' : 'bg-dark';
        var titleShort = (item.title || '').substring(0, 36);
        if ((item.title || '').length > 36) titleShort += '…';
        var selected = state.selectedId === id ? ' selected' : '';
        var checked = state.selectedIds[id] ? ' checked' : '';
        return '<tr class="g-list-row' + selected + '" data-id="' + id + '">' +
          '<td onclick="event.stopPropagation()"><input type="checkbox" class="g-row-cb" value="' + id + '"' + checked + ' aria-label="선택" /></td>' +
          '<td class="mono">' + id + '</td>' +
          '<td>' + escapeHtml(labelCategory(item.category)) + '</td>' +
          '<td>' + escapeHtml(titleShort) + '</td>' +
          '<td><span class="badge ' + statusClass + '">' + escapeHtml(statusLabel) + '</span></td>' +
          '<td class="small">' + (item.published_at || '—') + '</td></tr>';
      }).join('');
      tbody.querySelectorAll('.g-list-row').forEach(function(tr) {
        tr.addEventListener('click', function() {
          var id = parseInt(tr.getAttribute('data-id'), 10);
          state.selectedId = id;
          state.selectedIds[id] = false;
          pushState();
          renderListSelection();
          loadPanel(id);
        });
      });
      tbody.querySelectorAll('.g-row-cb').forEach(function(cb) {
        cb.addEventListener('change', function() {
          var id = parseInt(this.value, 10);
          state.selectedIds[id] = this.checked;
          updateBulkUi();
        });
      });
      updateFilterButtons();
    }
    function updateFilterButtons() {
      document.querySelectorAll('.g-filter').forEach(function(btn) {
        btn.classList.remove('btn-gilaime-primary');
        btn.classList.add('btn-outline-secondary');
        var s = btn.getAttribute('data-status');
        var c = btn.getAttribute('data-category');
        if (s !== null && s === state.status) btn.classList.add('btn-gilaime-primary');
        if (c !== null && c === state.category) btn.classList.add('btn-gilaime-primary');
      });
    }
    function escapeHtml(s) {
      if (s == null) return '';
      var d = document.createElement('div');
      d.textContent = s;
      return d.innerHTML;
    }
    function renderListSelection() {
      document.querySelectorAll('#g-list-tbody .g-list-row').forEach(function(tr) {
        var id = parseInt(tr.getAttribute('data-id'), 10);
        tr.classList.toggle('selected', state.selectedId === id);
      });
      document.querySelectorAll('#g-list-tbody .g-row-cb').forEach(function(cb) {
        var id = parseInt(cb.value, 10);
        cb.checked = !!state.selectedIds[id];
      });
    }
    function updateBulkUi() {
      var count = Object.keys(state.selectedIds).filter(function(k) { return state.selectedIds[k]; }).length;
      var el = document.getElementById('g-bulk-actions');
      var countEl = document.getElementById('g-bulk-count');
      if (el && countEl) {
        countEl.textContent = count;
        el.classList.toggle('d-none', count === 0);
      }
    }
    document.getElementById('g-select-all').addEventListener('change', function() {
      var checked = this.checked;
      state.items.forEach(function(item) { state.selectedIds[item.id] = checked; });
      renderListSelection();
      updateBulkUi();
    });

    function loadPanel(id) {
      var empty = document.getElementById('g-panel-empty');
      var content = document.getElementById('g-panel-content');
      if (!id) {
        if (empty) empty.classList.remove('d-none');
        if (content) content.classList.add('d-none');
        return;
      }
      if (empty) empty.classList.add('d-none');
      if (content) content.classList.remove('d-none');
      fetchItem(id).then(function(res) {
        if (!res.ok || !res.item) return;
        var item = res.item;
        document.getElementById('g-detail-body').innerHTML =
          '<p class="small mb-1"><strong>번호</strong> ' + item.id + ' · ' + escapeHtml(labelCategory(item.category)) + ' · <span class="badge bg-secondary">' + escapeHtml(labelStatus(item.status)) + '</span></p>' +
          '<h3 class="h6">' + escapeHtml(item.title || '') + '</h3>' +
          '<p class="small text-muted">발행일시: ' + (item.published_at || '—') + '</p>' +
          '<div class="small">' + (item.body_md ? escapeHtml(item.body_md).replace(/\n/g, '<br>').substring(0, 500) + (item.body_md.length > 500 ? '…' : '') : '—') + '</div>';
        document.getElementById('g-edit-id').value = item.id;
        document.getElementById('g-edit-title').value = item.title || '';
        document.getElementById('g-edit-body_md').value = item.body_md || '';
        document.getElementById('g-edit-category').value = item.category || 'notice';
        document.getElementById('g-edit-is_pinned').checked = !!item.is_pinned;
        var allowed = { draft: ['published'], published: ['draft', 'archived'], archived: [] };
        var tos = allowed[item.status] || [];
        var toLabels = { published: '발행', draft: '초안으로 변경', archived: '보관' };
        document.getElementById('g-transition-buttons').innerHTML = tos.map(function(to) {
          return '<button type="button" class="btn btn-sm btn-outline-secondary g-state-btn" data-to="' + to + '">' + escapeHtml(toLabels[to] || '—') + '</button>';
        }).join('') || '<span class="small text-muted">전이할 수 있는 상태가 없습니다.</span>';
        document.getElementById('g-transition-result').textContent = '';
        document.getElementById('g-transition-buttons').querySelectorAll('[data-to]').forEach(function(btn) {
          btn.addEventListener('click', function() {
            var to = this.getAttribute('data-to');
            fetch(API, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ action: 'transition', id: item.id, to: to })
            }).then(function(r) { return r.json();             }).then(function(res) {
              var el = document.getElementById('g-transition-result');
              el.textContent = res.success ? '성공 (추적 ID: ' + res.trace_id + ')' : (res.reason || '실패');
              el.className = 'g-mutation-result ' + (res.success ? 'success' : 'fail');
              if (res.success) { fetchList().then(renderList); loadPanel(item.id); }
            });
          });
        });
      });
    }

    document.getElementById('g-edit-form').addEventListener('submit', function(e) {
      e.preventDefault();
      var id = document.getElementById('g-edit-id').value;
      var payload = {
        action: 'update',
        id: parseInt(id, 10),
        title: document.getElementById('g-edit-title').value,
        body_md: document.getElementById('g-edit-body_md').value,
        category: document.getElementById('g-edit-category').value,
        is_pinned: document.getElementById('g-edit-is_pinned').checked ? 1 : 0
      };
      fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }).then(function(r) { return r.json(); }).then(function(res) {
        var el = document.getElementById('g-edit-result');
        el.textContent = res.success ? '저장됨 (추적 ID: ' + res.trace_id + ')' : (res.reason || '실패');
        el.className = 'g-mutation-result ' + (res.success ? 'success' : 'fail');
        if (res.success) { fetchList().then(renderList); loadPanel(parseInt(id, 10)); }
      });
    });

    function doBulkTransition(to) {
      var ids = Object.keys(state.selectedIds).filter(function(k) { return state.selectedIds[k]; }).map(Number);
      if (ids.length === 0) return;
      fetch(API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'bulk_transition', ids: ids, to: to })
      }).then(function(r) { return r.json(); }).then(function(res) {
        var msg = res.success ? '처리 완료' : (res.reason || '일부 실패');
        if (res.results) {
          var failed = res.results.filter(function(r) { return !r.success; });
          if (failed.length) msg += ' — ' + failed.map(function(r) { return 'id ' + r.id + ': ' + (r.reason || '실패'); }).join('; ');
        }
        alert(msg + ' (추적 ID: ' + res.trace_id + ')');
        state.selectedIds = {};
        updateBulkUi();
        fetchList().then(renderList);
        if (state.selectedId) loadPanel(state.selectedId);
      });
    }
    document.getElementById('g-bulk-publish').addEventListener('click', function() { doBulkTransition('published'); });
    document.getElementById('g-bulk-archive').addEventListener('click', function() { doBulkTransition('archived'); });

    document.querySelectorAll('.g-filter').forEach(function(btn) {
      btn.addEventListener('click', function(e) {
        e.preventDefault();
        var s = btn.getAttribute('data-status');
        var c = btn.getAttribute('data-category');
        if (s !== null) state.status = s;
        if (c !== null) state.category = c;
        state.page = 1;
        pushState();
        fetchList().then(renderList);
      });
    });
    var searchQ = document.getElementById('g-search-q');
    var searchTimer;
    if (searchQ) {
      searchQ.value = state.q;
      searchQ.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
          state.q = searchQ.value.trim();
          state.page = 1;
          pushState();
          fetchList().then(renderList);
        }, 300);
      });
    }

    parseQuery();
    pushState();
    fetchList().then(function(data) {
      renderList(data);
      if (state.selectedId) loadPanel(state.selectedId);
      updateBulkUi();
    });
  })();
  </script>
</body>
</html>
