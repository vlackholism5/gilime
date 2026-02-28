<?php
declare(strict_types=1);
/**
 * 관리자 이슈 관리 — 홈에 노출되는 이슈(app_alert_events) 목록·수정·발행/비공개·삭제
 * 목록/필터/수정 폼/발행·비공개·삭제 액션
 */
require_once __DIR__ . '/../../app/inc/auth/auth.php';
require_once __DIR__ . '/../../app/inc/admin/admin_header.php';
require_once __DIR__ . '/../../app/inc/design_system_css.php';
require_admin();

$pdo = pdo();
$base = APP_BASE . '/admin';
$userBase = APP_BASE . '/user';

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** 썸네일 업로드 저장 디렉터리(public/uploads/issue_thumb) 반환 */
function ensureIssueThumbDir(): string {
  $base = realpath(__DIR__ . '/../uploads');
  if ($base === false) {
    $base = __DIR__ . '/../uploads';
    if (!is_dir($base) && !mkdir($base, 0775, true) && !is_dir($base)) {
      throw new RuntimeException('uploads 디렉터리를 생성할 수 없습니다.');
    }
    $base = (string)realpath($base);
  }
  $dir = $base . DIRECTORY_SEPARATOR . 'issue_thumb';
  if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
    throw new RuntimeException('issue_thumb 디렉터리를 생성할 수 없습니다.');
  }
  return $dir;
}

/** 썸네일 표시 URL: 상대 경로면 APP_BASE/public/ 붙여서 반환, 절대 URL이면 그대로 */
function issueThumbDisplayUrl(?string $thumbnailUrl): ?string {
  if ($thumbnailUrl === null || $thumbnailUrl === '') return null;
  $u = trim($thumbnailUrl);
  if ($u === '') return null;
  if (strpos($u, 'http://') === 0 || strpos($u, 'https://') === 0) return $u;
  $base = rtrim((string)(defined('APP_BASE') ? APP_BASE : ''), '/');
  return $base . '/public/' . ltrim(str_replace('\\', '/', $u), '/');
}

$flash = null;
$focusId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editMode = isset($_GET['edit']) && $_GET['edit'] === '1' && $focusId > 0;

// POST: update / publish / unpublish / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = trim((string)($_POST['action'] ?? ''));
  $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
  if ($id <= 0) {
    $flash = 'invalid_id';
  } else {
    $stmt = $pdo->prepare('SELECT id FROM app_alert_events WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
      $flash = 'not_found';
    } elseif ($action === 'update') {
      $title = isset($_POST['title']) ? trim((string)$_POST['title']) : '';
      $title = $title !== '' ? mb_substr($title, 0, 255) : '';
      $body = isset($_POST['body']) ? trim((string)$_POST['body']) : '';
      $body = $body !== '' ? mb_substr($body, 0, 10000) : '';
      $eventType = isset($_POST['event_type']) ? trim((string)$_POST['event_type']) : 'update';
      if (!in_array($eventType, ['strike', 'event', 'update', 'e2e_test'], true)) {
        $eventType = 'update';
      }
      $refId = isset($_POST['ref_id']) ? (int)$_POST['ref_id'] : 0;
      $routeLabel = isset($_POST['route_label']) ? trim((string)$_POST['route_label']) : '';
      $routeLabel = $routeLabel !== '' ? mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $routeLabel), 0, 64) : '';

      // 썸네일: 제거 > 파일 업로드 > URL 입력 > 기존 유지 (추후 크롤링/RSS/API에서도 동일 필드 사용)
      $thumbnailUrl = null;
      try {
        $thumbStmt = $pdo->prepare('SELECT thumbnail_url FROM app_alert_events WHERE id = ?');
        $thumbStmt->execute([$id]);
        $currentThumb = $thumbStmt->fetch(PDO::FETCH_ASSOC);
        if (isset($currentThumb['thumbnail_url']) && $currentThumb['thumbnail_url'] !== '' && $currentThumb['thumbnail_url'] !== null) {
          $thumbnailUrl = $currentThumb['thumbnail_url'];
        }
      } catch (Throwable $e) {
        // thumbnail_url 컬럼 없음(마이그레이션 미적용) 시 무시
      }

      $thumbnailRemove = isset($_POST['thumbnail_remove']) && $_POST['thumbnail_remove'] === '1';
      if ($thumbnailRemove) {
        $thumbnailUrl = null;
      } else {
        $upload = $_FILES['thumbnail_file'] ?? null;
        if ($upload && !empty($upload['tmp_name']) && is_uploaded_file($upload['tmp_name'])) {
          $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
          $exts = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
          $type = $upload['type'] ?? '';
          if (in_array($type, $allowed, true) && $upload['size'] > 0 && $upload['size'] <= 2 * 1024 * 1024) {
            $ext = $exts[$type] ?? 'jpg';
            $dir = ensureIssueThumbDir();
            $safeName = 'issue_' . $id . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $path = $dir . DIRECTORY_SEPARATOR . $safeName;
            if (move_uploaded_file($upload['tmp_name'], $path)) {
              $thumbnailUrl = 'uploads/issue_thumb/' . $safeName;
            }
          }
        } else {
          $urlInput = isset($_POST['thumbnail_url']) ? trim((string)$_POST['thumbnail_url']) : '';
          if ($urlInput !== '') {
            $urlInput = mb_substr($urlInput, 0, 1024);
            if (preg_match('#^https?://#i', $urlInput) || preg_match('#^uploads/#', $urlInput)) {
              $thumbnailUrl = $urlInput;
            }
          }
        }
      }

      if ($title !== '') {
        try {
          $pdo->prepare('UPDATE app_alert_events SET event_type=?, title=?, body=?, ref_id=?, route_label=?, thumbnail_url=?, content_hash=NULL WHERE id=?')
            ->execute([$eventType, $title, $body ?: null, $refId ?: null, $routeLabel ?: null, $thumbnailUrl, $id]);
        } catch (Throwable $e) {
          if (strpos((string)$e->getMessage(), 'thumbnail_url') !== false) {
            $pdo->prepare('UPDATE app_alert_events SET event_type=?, title=?, body=?, ref_id=?, route_label=?, content_hash=NULL WHERE id=?')
              ->execute([$eventType, $title, $body ?: null, $refId ?: null, $routeLabel ?: null, $id]);
          } else {
            throw $e;
          }
        }
        $flash = 'updated';
      } else {
        $flash = 'validation';
      }
      header('Location: ' . $base . '/issue_ops.php?flash=' . urlencode($flash) . '&id=' . $id);
      exit;
    } elseif ($action === 'publish') {
      $pdo->prepare('UPDATE app_alert_events SET published_at = NOW() WHERE id = ?')->execute([$id]);
      $flash = 'published';
      header('Location: ' . $base . '/issue_ops.php?flash=' . $flash . '&id=' . $id);
      exit;
    } elseif ($action === 'unpublish') {
      $pdo->prepare('UPDATE app_alert_events SET published_at = NULL WHERE id = ?')->execute([$id]);
      $flash = 'unpublished';
      header('Location: ' . $base . '/issue_ops.php?flash=' . $flash . '&id=' . $id);
      exit;
    } elseif ($action === 'delete') {
      $pdo->prepare('DELETE FROM app_alert_events WHERE id = ?')->execute([$id]);
      $flash = 'deleted';
      header('Location: ' . $base . '/issue_ops.php?flash=' . $flash);
      exit;
    }
  }
}

$flash = $flash ?? (isset($_GET['flash']) ? trim((string)$_GET['flash']) : null);
$focusId = $focusId ?: (isset($_GET['id']) ? (int)$_GET['id'] : 0);

// 편집용 단건 로드
$editRow = null;
$hasThumbColumn = false;
if ($editMode && $focusId > 0) {
  try {
    $stmt = $pdo->prepare('SELECT id, event_type, title, body, ref_type, ref_id, route_label, thumbnail_url, published_at, created_at FROM app_alert_events WHERE id = ?');
    $stmt->execute([$focusId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $hasThumbColumn = true;
  } catch (Throwable $e) {
    $stmt = $pdo->prepare('SELECT id, event_type, title, body, ref_type, ref_id, route_label, published_at, created_at FROM app_alert_events WHERE id = ?');
    $stmt->execute([$focusId]);
    $editRow = $stmt->fetch(PDO::FETCH_ASSOC);
  }
}

// 목록 필터
$filterType = isset($_GET['event_type']) && trim((string)$_GET['event_type']) !== '' ? trim((string)$_GET['event_type']) : null;
$filterDraftOnly = isset($_GET['draft_only']) && $_GET['draft_only'] === '1';
$filterPublishedOnly = isset($_GET['published_only']) && $_GET['published_only'] === '1';

$sql = "SELECT id, event_type, title, body, ref_type, ref_id, route_label, published_at, created_at FROM app_alert_events WHERE 1=1";
try {
  $pdo->query('SELECT thumbnail_url FROM app_alert_events LIMIT 0');
  $sql = "SELECT id, event_type, title, body, ref_type, ref_id, route_label, thumbnail_url, published_at, created_at FROM app_alert_events WHERE 1=1";
} catch (Throwable $e) { /* 컬럼 없음 */ }
$params = [];
if ($filterType !== null) {
  $sql .= " AND event_type = :etype";
  $params[':etype'] = $filterType;
}
if ($filterDraftOnly) {
  $sql .= " AND published_at IS NULL";
}
if ($filterPublishedOnly) {
  $sql .= " AND published_at IS NOT NULL";
}
$sql .= " ORDER BY published_at IS NULL DESC, COALESCE(published_at, created_at) DESC, id DESC LIMIT 200";
$stmt = $params === [] ? $pdo->query($sql) : $pdo->prepare($sql);
if ($params !== []) {
  $stmt->execute($params);
}
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8" />
  <title>관리자 - 이슈 관리</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <?= design_system_css_links(false) ?>
</head>
<body class="gilaime-app">
  <main class="container-fluid py-4">
  <?php render_admin_nav(); ?>
  <?php render_admin_header([['label' => '이슈 관리', 'url' => null]], false); ?>

  <div class="g-page-head">
    <h2 class="h3">이슈 관리</h2>
    <p class="helper mb-0">홈 화면에 노출되는 이슈 목록입니다. 수정·발행/비공개·삭제할 수 있습니다.</p>
  </div>
  <div class="d-flex gap-2 flex-wrap mb-3">
    <a class="btn btn-gilaime-primary btn-sm" href="<?= h($base) ?>/alert_ops.php">새 이슈 작성</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($userBase) ?>/home.php" target="_blank" rel="noopener">사용자 홈 미리보기</a>
    <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/alert_ops.php">알림 운영</a>
  </div>

  <?php if ($flash !== null && $flash !== ''): ?>
  <div class="alert alert-info py-2 small" role="status">
    <?php
    $msg = $flash;
    if ($flash === 'updated') { $msg = '수정되었습니다.'; }
    elseif ($flash === 'published') { $msg = '발행되었습니다. 홈에 노출됩니다.'; }
    elseif ($flash === 'unpublished') { $msg = '비공개로 전환되었습니다. 홈에서 숨겨집니다.'; }
    elseif ($flash === 'deleted') { $msg = '삭제되었습니다.'; }
    elseif ($flash === 'validation') { $msg = '제목은 필수입니다.'; }
    elseif ($flash === 'invalid_id' || $flash === 'not_found') { $msg = '항목을 찾을 수 없습니다.'; }
    echo h($msg);
    ?>
  </div>
  <?php endif; ?>

  <?php if ($editMode && $editRow !== null): ?>
  <!-- 수정 폼 -->
  <div class="card g-card mb-4">
    <div class="card-body">
      <h3 class="h5 mb-3">이슈 수정 (id=<?= (int)$editRow['id'] ?>)</h3>
      <form method="post" action="<?= h($base) ?>/issue_ops.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="update" />
        <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>" />
        <div class="mb-2">
          <label class="form-label small">event_type</label>
          <select class="form-select form-select-sm w-auto" name="event_type">
            <option value="strike" <?= ($editRow['event_type'] ?? '') === 'strike' ? 'selected' : '' ?>>strike (파업)</option>
            <option value="event" <?= ($editRow['event_type'] ?? '') === 'event' ? 'selected' : '' ?>>event (행사)</option>
            <option value="update" <?= ($editRow['event_type'] ?? '') === 'update' ? 'selected' : '' ?>>update (업데이트)</option>
            <option value="e2e_test" <?= ($editRow['event_type'] ?? '') === 'e2e_test' ? 'selected' : '' ?>>e2e_test</option>
          </select>
        </div>
        <div class="mb-2">
          <label class="form-label small">제목 (필수)</label>
          <input class="form-control" type="text" name="title" required maxlength="255" value="<?= h($editRow['title'] ?? '') ?>" />
        </div>
        <div class="mb-2">
          <label class="form-label small">본문</label>
          <textarea class="form-control" name="body" rows="4" maxlength="10000"><?= h($editRow['body'] ?? '') ?></textarea>
        </div>
        <div class="mb-2 d-flex gap-3 flex-wrap">
          <div>
            <label class="form-label small">ref_id</label>
            <input class="form-control form-control-sm w-auto" type="number" name="ref_id" min="0" value="<?= (int)($editRow['ref_id'] ?? 0) ?>" />
          </div>
          <div>
            <label class="form-label small">route_label</label>
            <input class="form-control form-control-sm w-auto" type="text" name="route_label" maxlength="64" value="<?= h($editRow['route_label'] ?? '') ?>" />
          </div>
        </div>
        <?php if (!$hasThumbColumn): ?>
        <div class="alert alert-warning small py-2 mb-3">썸네일 기능을 사용하려면 DB 마이그레이션 <code>sql/migrations/v1.8-01_issue_thumbnail.sql</code>을 적용해 주세요.</div>
        <?php endif; ?>
        <div class="mb-3 border rounded p-3 bg-light">
          <label class="form-label small fw-semibold">썸네일 (카드/목록 노출용)</label>
          <p class="helper small text-muted mb-2">이미지 업로드 또는 URL 입력. 추후 크롤링·RSS·API 연동 시 동일 필드로 자동/수동 관리 가능.</p>
          <?php
          $currentThumbUrl = isset($editRow['thumbnail_url']) && (string)$editRow['thumbnail_url'] !== '' ? issueThumbDisplayUrl((string)$editRow['thumbnail_url']) : null;
          ?>
          <?php if ($currentThumbUrl): ?>
          <div class="mb-2">
            <img src="<?= h($currentThumbUrl) ?>" alt="썸네일" class="img-thumbnail" style="max-height:120px; max-width:200px; object-fit:contain;" />
            <label class="d-inline-block ms-2 small">
              <input type="checkbox" name="thumbnail_remove" value="1" /> 썸네일 제거
            </label>
          </div>
          <?php endif; ?>
          <div class="mb-2">
            <label class="form-label small">이미지 파일 업로드</label>
            <input class="form-control form-control-sm" type="file" name="thumbnail_file" accept="image/jpeg,image/png,image/gif,image/webp" />
            <span class="small text-muted">JPEG/PNG/GIF/WebP, 최대 2MB</span>
          </div>
          <div>
            <label class="form-label small">또는 썸네일 URL</label>
            <input class="form-control form-control-sm" type="text" name="thumbnail_url" placeholder="https://… 또는 uploads/issue_thumb/…" maxlength="1024" value="<?= h($editRow['thumbnail_url'] ?? '') ?>" />
            <span class="small text-muted">외부 URL 또는 업로드 경로. API/크롤링 연동 시 여기에 넣을 수 있습니다.</span>
          </div>
        </div>
        <div class="d-flex gap-2">
          <button class="btn btn-gilaime-primary" type="submit">저장</button>
          <a class="btn btn-outline-secondary" href="<?= h($base) ?>/issue_ops.php">목록으로</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- 필터 -->
  <div class="card g-card mb-3">
    <div class="card-body py-2">
      <?php
      $noFilter = !$filterDraftOnly && !$filterPublishedOnly && $filterType === null;
      $q = [];
      if ($filterDraftOnly) $q[] = 'draft_only=1';
      if ($filterPublishedOnly) $q[] = 'published_only=1';
      if ($filterType !== null) $q[] = 'event_type=' . rawurlencode($filterType);
      $qStr = $q === [] ? '' : '&' . implode('&', $q);
      ?>
      <a href="<?= h($base) ?>/issue_ops.php" class="btn btn-sm <?= $noFilter ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">전체</a>
      <a href="<?= h($base) ?>/issue_ops.php?draft_only=1<?= $filterType !== null ? '&event_type=' . rawurlencode($filterType) : '' ?>" class="btn btn-sm <?= $filterDraftOnly ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">초안만</a>
      <a href="<?= h($base) ?>/issue_ops.php?published_only=1<?= $filterType !== null ? '&event_type=' . rawurlencode($filterType) : '' ?>" class="btn btn-sm <?= $filterPublishedOnly ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">발행만</a>
      <a href="<?= h($base) ?>/issue_ops.php?event_type=strike<?= $qStr ?>" class="btn btn-sm <?= $filterType === 'strike' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">파업</a>
      <a href="<?= h($base) ?>/issue_ops.php?event_type=event<?= $qStr ?>" class="btn btn-sm <?= $filterType === 'event' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">행사</a>
      <a href="<?= h($base) ?>/issue_ops.php?event_type=update<?= $qStr ?>" class="btn btn-sm <?= $filterType === 'update' ? 'btn-gilaime-primary' : 'btn-outline-secondary' ?>">업데이트</a>
    </div>
  </div>

  <!-- 목록 -->
  <div class="card g-card">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle g-table g-table-dense mb-0">
          <thead>
            <tr>
              <th class="mono">id</th>
              <th>유형</th>
              <th>제목</th>
              <th class="text-center">썸네일</th>
              <th>route_label</th>
              <th>발행일시</th>
              <th>상태</th>
              <th>액션</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($events as $e):
              $eid = (int)($e['id'] ?? 0);
              $publishedAt = $e['published_at'] ?? null;
              $isDraft = $publishedAt === null || $publishedAt === '';
              $titleShort = mb_substr(trim($e['title'] ?? ''), 0, 40);
              if (mb_strlen(trim($e['title'] ?? '')) > 40) $titleShort .= '…';
            ?>
              <tr<?= $focusId === $eid ? ' id="issue-' . $eid . '" class="table-warning"' : '' ?>>
                <td class="mono"><?= $eid ?></td>
                <td><?= h($e['event_type'] ?? '') ?></td>
                <td><?= h($titleShort) ?></td>
                <td class="text-center">
                  <?php
                  $t = $e['thumbnail_url'] ?? null;
                  if ($t !== null && trim((string)$t) !== '') {
                    $disp = issueThumbDisplayUrl((string)$t);
                    if ($disp) {
                      echo '<img src="' . h($disp) . '" alt="" style="max-width:48px;max-height:48px;object-fit:cover;border-radius:4px;" />';
                    } else {
                      echo '—';
                    }
                  } else {
                    echo '—';
                  }
                  ?>
                </td>
                <td><?= h($e['route_label'] ?? '') ?></td>
                <td class="small"><?= h($publishedAt ?? '—') ?></td>
                <td>
                  <?php if ($isDraft): ?>
                    <span class="badge bg-secondary">초안</span>
                  <?php else: ?>
                    <span class="badge bg-success">발행</span>
                  <?php endif; ?>
                </td>
                <td class="d-flex flex-wrap gap-1">
                  <a class="btn btn-outline-secondary btn-sm" href="<?= h($base) ?>/issue_ops.php?id=<?= $eid ?>&edit=1">수정</a>
                  <?php if ($isDraft): ?>
                    <form method="post" action="<?= h($base) ?>/issue_ops.php" class="d-inline">
                      <input type="hidden" name="action" value="publish" />
                      <input type="hidden" name="id" value="<?= $eid ?>" />
                      <button class="btn btn-gilaime-primary btn-sm" type="submit">발행</button>
                    </form>
                  <?php else: ?>
                    <form method="post" action="<?= h($base) ?>/issue_ops.php" class="d-inline">
                      <input type="hidden" name="action" value="unpublish" />
                      <input type="hidden" name="id" value="<?= $eid ?>" />
                      <button class="btn btn-outline-warning btn-sm" type="submit">비공개</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" action="<?= h($base) ?>/issue_ops.php" class="d-inline" onsubmit="return confirm('이 이슈를 삭제할까요?');">
                    <input type="hidden" name="action" value="delete" />
                    <input type="hidden" name="id" value="<?= $eid ?>" />
                    <button class="btn btn-outline-danger btn-sm" type="submit">삭제</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <p class="text-muted small mt-2 mb-0">최근 200건. 새 이슈는 「새 이슈 작성」으로 알림 운영 화면에서 만듭니다.</p>
    </div>
  </div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
</body>
</html>
