<?php
declare(strict_types=1);
/**
 * 뉴스·이슈 크롤링 관리자 — 공지/이벤트(notices) 목록·편집·상태 전환
 * draft → published → 유저 공지/이벤트 페이지·v1/notices 노출
 */
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../app/inc/admin/admin_header.php';
require_once __DIR__ . '/../../app/inc/admin/state_transition.php';
require_once __DIR__ . '/../../app/inc/design_system_css.php';
require_admin();

$pdo = pdo();
$base = APP_BASE . '/admin';
$userBase = APP_BASE . '/user';

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$flash = null;
$focusId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editMode = isset($_GET['edit']) && $_GET['edit'] === '1' && $focusId > 0;

// POST: create (새 공지 draft)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = trim((string)($_POST['action'] ?? ''));
  if ($action === 'create') {
    $title = isset($_POST['title']) ? mb_substr(trim((string)$_POST['title']), 0, 200) : '';
    $category = isset($_POST['category']) && in_array($_POST['category'], ['notice', 'event'], true) ? $_POST['category'] : 'notice';
    if ($title !== '') {
      $pdo->prepare('INSERT INTO notices (category, label, status, title, body_md, is_pinned) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$category, $category === 'event' ? '이벤트' : '공지', 'draft', $title, null, 0]);
      $flash = 'created';
    } else {
      $flash = 'validation';
    }
    header('Location: ' . $base . '/notice_ops.php?flash=' . urlencode($flash ?? ''));
    exit;
  }
}

// POST: update / publish / unpublish / archive
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = trim((string)($_POST['action'] ?? ''));
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  if ($id <= 0) {
    $flash = $flash ?? 'invalid_id';
  } else {
    $stmt = $pdo->prepare('SELECT id, status FROM notices WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      $flash = 'not_found';
    } elseif ($action === 'update') {
      $title = isset($_POST['title']) ? trim((string)$_POST['title']) : '';
      $title = $title !== '' ? mb_substr($title, 0, 200) : '';
      $bodyMd = isset($_POST['body_md']) ? trim((string)$_POST['body_md']) : '';
      $bodyMd = $bodyMd !== '' ? mb_substr($bodyMd, 0, 50000) : null;
      $category = isset($_POST['category']) && in_array($_POST['category'], ['notice', 'event'], true) ? $_POST['category'] : 'notice';
      $label = isset($_POST['label']) ? mb_substr(trim((string)$_POST['label']), 0, 16) : '공지';
      $isPinned = isset($_POST['is_pinned']) && $_POST['is_pinned'] === '1' ? 1 : 0;
      $startsAt = isset($_POST['starts_at']) && $_POST['starts_at'] !== '' ? $_POST['starts_at'] : null;
      $endsAt = isset($_POST['ends_at']) && $_POST['ends_at'] !== '' ? $_POST['ends_at'] : null;
      if ($title !== '') {
        $pdo->prepare('UPDATE notices SET category=?, label=?, title=?, body_md=?, is_pinned=?, starts_at=?, ends_at=? WHERE id=?')
          ->execute([$category, $label, $title, $bodyMd, $isPinned, $startsAt, $endsAt, $id]);
        $flash = 'updated';
      } else {
        $flash = 'validation';
      }
      header('Location: ' . $base . '/notice_ops.php?flash=' . urlencode($flash ?? '') . '&id=' . $id);
      exit;
    } elseif ($action === 'publish') {
      try {
        assertTransition('notices', $row['status'], 'published');
      } catch (InvalidTransitionException $e) {
        $flash = 'transition_denied';
        header('Location: ' . $base . '/notice_ops.php?flash=' . $flash . '&id=' . $id);
        exit;
      }
      auditStatusChange('notices', $id, $row['status'], 'published', null, null);
      $pdo->prepare('UPDATE notices SET status = ?, published_at = COALESCE(published_at, NOW()) WHERE id = ?')->execute(['published', $id]);
      $flash = 'published';
      header('Location: ' . $base . '/notice_ops.php?flash=' . $flash . '&id=' . $id);
      exit;
    } elseif ($action === 'unpublish') {
      try {
        assertTransition('notices', $row['status'], 'draft');
      } catch (InvalidTransitionException $e) {
        $flash = 'transition_denied';
        header('Location: ' . $base . '/notice_ops.php?flash=' . $flash . '&id=' . $id);
        exit;
      }
      auditStatusChange('notices', $id, $row['status'], 'draft', null, null);
      $pdo->prepare('UPDATE notices SET status = ? WHERE id = ?')->execute(['draft', $id]);
      $flash = 'unpublished';
      header('Location: ' . $base . '/notice_ops.php?flash=' . $flash . '&id=' . $id);
      exit;
    } elseif ($action === 'archive') {
      try {
        assertTransition('notices', $row['status'], 'archived');
      } catch (InvalidTransitionException $e) {
        $flash = 'transition_denied';
        header('Location: ' . $base . '/notice_ops.php?flash=' . $flash . '&id=' . $id);
        exit;
      }
      auditStatusChange('notices', $id, $row['status'], 'archived', null, null);
      $pdo->prepare('UPDATE notices SET status = ? WHERE id = ?')->execute(['archived', $id]);
      $flash = 'archived';
      header('Location: ' . $base . '/notice_ops.php?flash=' . $flash . '&id=' . $id);
      exit;
    }
  }
}

$flash = $flash ?? (isset($_GET['flash']) ? trim((string)$_GET['flash']) : null);
$focusId = $focusId ?: (isset($_GET['id']) ? (int)$_GET['id'] : 0);

$editRow = null;
if ($editMode && $focusId > 0) {
  $stmt = $pdo->prepare('SELECT id, category, label, title, body_md, is_pinned, status, starts_at, ends_at, published_at, created_at FROM notices WHERE id = ?');
  $stmt->execute([$focusId]);
  $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
}

$filterCategory = isset($_GET['category']) && in_array($_GET['category'], ['notice', 'event'], true) ? $_GET['category'] : null;
$filterStatus = isset($_GET['status']) && in_array($_GET['status'], ['draft', 'published', 'archived'], true) ? $_GET['status'] : null;

$sql = "SELECT id, category, label, title, status, is_pinned, starts_at, ends_at, published_at, created_at FROM notices WHERE 1=1";
$params = [];
if ($filterCategory !== null) {
  $sql .= " AND category = :cat";
  $params[':cat'] = $filterCategory;
}
if ($filterStatus !== null) {
  $sql .= " AND status = :st";
  $params[':st'] = $filterStatus;
}
$sql .= " ORDER BY is_pinned DESC, COALESCE(published_at, created_at) DESC, id DESC LIMIT 200";
$stmt = $params === [] ? $pdo->query($sql) : $pdo->prepare($sql);
if ($params !== []) $stmt->execute($params);
$list = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <title>관리자 - 공지/이벤트</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <?= design_system_css_links(false) ?>
</head>
<body class="gilaime-app">
  <main class="container-fluid py-4">
  <?php render_admin_nav(); ?>
  <?php render_admin_header([['label' => '공지/이벤트', 'url' => null]], false); ?>

  <div class="g-page-head">
    <h2 class="h3">공지/이벤트 (뉴스·크롤링 승인)</h2>
    <p class="helper mb-0">공지·이벤트 목록입니다. 발행 시 유저 공지/이벤트 페이지에 노출됩니다.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap mb-3">
    <button type="button" class="btn btn-gilaime-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#notice-create-form" aria-expanded="false">새 공지 작성</button>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($userBase) ?>/notices.php" target="_blank" rel="noopener">사용자 공지/이벤트 미리보기</a>
  </div>
  <div class="collapse mb-3" id="notice-create-form">
    <div class="card g-card">
      <div class="card-body">
        <form method="post" action="<?= h($base) ?>/notice_ops.php">
          <input type="hidden" name="action" value="create" />
          <div class="mb-2">
            <label class="form-label small">구분</label>
            <select class="form-select form-select-sm w-auto" name="category">
              <option value="notice">공지</option>
              <option value="event">이벤트</option>
            </select>
          </div>
          <div class="mb-2">
            <label class="form-label small">제목 (필수)</label>
            <input class="form-control" type="text" name="title" required maxlength="200" placeholder="제목" />
          </div>
          <button class="btn btn-gilaime-primary btn-sm" type="submit">초안으로 저장</button>
        </form>
      </div>
    </div>
  </div>

  <?php if ($flash !== null && $flash !== ''): ?>
  <div class="alert alert-info py-2 small" role="status">
    <?php
    $msg = $flash;
    if ($flash === 'updated') $msg = '수정되었습니다.';
    elseif ($flash === 'published') $msg = '발행되었습니다. 유저 공지/이벤트에 노출됩니다.';
    elseif ($flash === 'unpublished') $msg = '초안으로 전환되었습니다.';
    elseif ($flash === 'archived') $msg = '보관 처리되었습니다.';
    elseif ($flash === 'validation') $msg = '제목은 필수입니다.';
    elseif ($flash === 'created') $msg = '새 공지가 초안으로 저장되었습니다.';
    elseif ($flash === 'invalid_id' || $flash === 'not_found') $msg = '항목을 찾을 수 없습니다.';
    elseif ($flash === 'transition_denied') $msg = '허용되지 않은 상태 전환입니다. (발행=초안만, 초안 전환/보관=발행만)';
    echo h($msg);
    ?>
  </div>
  <?php endif; ?>

  <?php if ($editMode && $editRow !== null): ?>
  <div class="card g-card mb-4">
    <div class="card-body">
      <h3 class="h5 mb-3">공지/이벤트 수정 (id=<?= (int)$editRow['id'] ?>)</h3>
      <form method="post" action="<?= h($base) ?>/notice_ops.php">
        <input type="hidden" name="action" value="update" />
        <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>" />
        <div class="mb-2">
          <label class="form-label small">구분</label>
          <select class="form-select form-select-sm w-auto" name="category">
            <option value="notice" <?= ($editRow['category'] ?? '') === 'notice' ? 'selected' : '' ?>>공지(notice)</option>
            <option value="event" <?= ($editRow['category'] ?? '') === 'event' ? 'selected' : '' ?>>이벤트(event)</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small">라벨 (표시용)</label>
          <input class="form-control form-control-sm w-auto" type="text" name="label" maxlength="16" value="<?= h($editRow['label'] ?? '공지') ?>" />
        </div>
        <div class="mb-2">
          <label class="form-label small">제목 (필수)</label>
          <input class="form-control" type="text" name="title" required maxlength="200" value="<?= h($editRow['title'] ?? '') ?>" />
        </div>
        <div class="mb-2">
          <label class="form-label small">본문 (Markdown)</label>
          <textarea class="form-control" name="body_md" rows="4" maxlength="50000"><?= h($editRow['body_md'] ?? '') ?></textarea>
        </div>
        <div class="mb-2 d-flex gap-3 flex-wrap align-items-center">
          <div>
            <label class="form-label small">노출 시작</label>
            <input class="form-control form-control-sm" type="datetime-local" name="starts_at" value="<?= !empty($editRow['starts_at']) ? date('Y-m-d\TH:i', strtotime($editRow['starts_at'])) : '' ?>" />
          </div>
          <div>
            <label class="form-label small">노출 종료</label>
            <input class="form-control form-control-sm" type="datetime-local" name="ends_at" value="<?= !empty($editRow['ends_at']) ? date('Y-m-d\TH:i', strtotime($editRow['ends_at'])) : '' ?>" />
          </div>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="edit_pinned" <?= (int)($editRow['is_pinned'] ?? 0) === 1 ? 'checked' : '' ?> />
            <label class="form-check-label small" for="edit_pinned">상단 고정</label>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-gilaime-primary" type="submit">저장</button>
          <a class="btn btn-outline-secondary" href="<?= h($base) ?>/notice_ops.php">목록으로</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <div class="card g-card mb-3">
    <div class="card-body py-2">
      <?php
      $q = [];
      if ($filterCategory !== null) $q[] = 'category=' . rawurlencode($filterCategory);
      if ($filterStatus !== null) $q[] = 'status=' . rawurlencode($filterStatus);
      $qStr = $q === [] ? '' : '&' . implode('&', $q);
      ?>
      <a href="<?= h($base) ?>/notice_ops.php" class="btn btn-sm <?= $filterCategory === null && $filterStatus === null ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">전체</a>
      <a href="<?= h($base) ?>/notice_ops.php?category=notice<?= $filterStatus !== null ? '&status=' . rawurlencode($filterStatus) : '' ?>" class="btn btn-sm <?= $filterCategory === 'notice' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">공지</a>
      <a href="<?= h($base) ?>/notice_ops.php?category=event<?= $filterStatus !== null ? '&status=' . rawurlencode($filterStatus) : '' ?>" class="btn btn-sm <?= $filterCategory === 'event' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">이벤트</a>
      <span class="text-muted-g small ms-2">|</span>
      <a href="<?= h($base) ?>/notice_ops.php?status=draft<?= $filterCategory !== null ? '&category=' . rawurlencode($filterCategory) : '' ?>" class="btn btn-sm <?= $filterStatus === 'draft' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">초안</a>
      <a href="<?= h($base) ?>/notice_ops.php?status=published<?= $filterCategory !== null ? '&category=' . rawurlencode($filterCategory) : '' ?>" class="btn btn-sm <?= $filterStatus === 'published' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">발행</a>
      <a href="<?= h($base) ?>/notice_ops.php?status=archived<?= $filterCategory !== null ? '&category=' . rawurlencode($filterCategory) : '' ?>" class="btn btn-sm <?= $filterStatus === 'archived' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">보관</a>
    </div>
  </div>

  <div class="card g-card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle g-table g-table-dense mb-0">
          <thead>
            <tr>
              <th class="mono">id</th>
              <th>구분</th>
              <th>제목</th>
              <th>상태</th>
              <th>고정</th>
              <th>발행일시</th>
              <th>액션</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($list as $e):
              $eid = (int)($e['id'] ?? 0);
              $status = $e['status'] ?? 'draft';
              $titleShort = mb_substr(trim($e['title'] ?? ''), 0, 40);
              if (mb_strlen(trim($e['title'] ?? '')) > 40) $titleShort .= '…';
            ?>
              <tr<?= $focusId === $eid ? ' id="notice-' . $eid . '" class="table-warning"' : '' ?>>
                <td class="mono"><?= $eid ?></td>
                <td><?= h($e['category'] ?? '') ?></td>
                <td><?= h($titleShort) ?></td>
                <td>
                  <?php
                  if ($status === 'draft') echo '<span class="badge bg-secondary">초안</span>';
                  elseif ($status === 'published') echo '<span class="badge bg-success">발행</span>';
                  else echo '<span class="badge bg-dark">보관</span>';
                  ?>
                </td>
                <td><?= (int)($e['is_pinned'] ?? 0) === 1 ? '고정' : '—' ?></td>
                <td class="small"><?= h($e['published_at'] ?? '—') ?></td>
                <td class="d-flex flex-wrap gap-1">
                  <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/notice_ops.php?id=<?= $eid ?>&edit=1">수정</a>
                  <?php if ($status === 'draft'): ?>
                    <form method="post" action="<?= h($base) ?>/notice_ops.php" class="d-inline">
                      <input type="hidden" name="action" value="publish" />
                      <input type="hidden" name="id" value="<?= $eid ?>" />
                      <button class="btn btn-gilaime-primary btn-sm" type="submit">발행</button>
                    </form>
                  <?php elseif ($status === 'published'): ?>
                    <form method="post" action="<?= h($base) ?>/notice_ops.php" class="d-inline">
                      <input type="hidden" name="action" value="unpublish" />
                      <input type="hidden" name="id" value="<?= $eid ?>" />
                      <button class="btn btn-outline-warning btn-sm" type="submit">초안으로</button>
                    </form>
                    <form method="post" action="<?= h($base) ?>/notice_ops.php" class="d-inline">
                      <input type="hidden" name="action" value="archive" />
                      <input type="hidden" name="id" value="<?= $eid ?>" />
                      <button class="btn btn-outline-secondary btn-sm" type="submit">보관</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="text-muted-g small mt-2 mb-0">최근 200건. 유저는 status=published 이고 기간 내 항목만 공지/이벤트 페이지·API v1/notices에서 조회됩니다.</p>
    </div>
  </div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>
