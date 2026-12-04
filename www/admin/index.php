<?php
require __DIR__ . '/../_boot.php';
require APP_DIR . '/lib/admin.php';
enforce_https();
$admin = require_admin();
$pdo = db();
if (!$pdo) {
    admin_header('상담 내역', 'index.php', $admin);
    echo '<p class="warn">DB에 연결할 수 없습니다.</p>';
    admin_footer();
    exit;
}
run_daily_maintenance();

const STATUSES = ['미확인', '연락완료', '보류'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    check_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $status = (string) ($_POST['status'] ?? '');
    $memo = str_cut(trim((string) ($_POST['memo'] ?? '')), 2000);
    if ($id > 0 && in_array($status, STATUSES, true)) {
        $pdo->prepare('UPDATE consults SET status = ?, memo = ? WHERE id = ?')->execute([$status, $memo, $id]);
        flash('저장했습니다.');
    }
    redirect('index.php?' . http_build_query(array_filter([
        'from' => $_POST['from'] ?? '', 'to' => $_POST['to'] ?? '', 'status' => $_POST['f_status'] ?? '', 'q' => $_POST['q'] ?? '', 'page' => $_POST['page'] ?? '',
    ])) . '#c' . $id);
}

/* 검색 조건 */
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? $_GET['from'] : '';
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? $_GET['to'] : '';
$fStatus = in_array($_GET['status'] ?? '', STATUSES, true) ? $_GET['status'] : '';
$q = str_cut(trim((string) ($_GET['q'] ?? '')), 50);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 30;

$where = [];
$args = [];
if ($from !== '') { $where[] = 'created_at >= ?'; $args[] = $from . ' 00:00:00'; }
if ($to !== '')   { $where[] = 'created_at <= ?'; $args[] = $to . ' 23:59:59'; }
if ($fStatus !== '') { $where[] = 'status = ?'; $args[] = $fStatus; }
if ($q !== '') {
    $digits = preg_replace('/\D/', '', $q);
    $where[] = "(name LIKE ? OR REPLACE(phone, '-', '') LIKE ?)";
    $args[] = '%' . $q . '%';
    $args[] = '%' . ($digits !== '' ? $digits : $q) . '%';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM consults $sqlWhere");
$stmt->execute($args);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);

$stmt = $pdo->prepare("SELECT * FROM consults $sqlWhere ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage));
$stmt->execute($args);
$rows = $stmt->fetchAll();

$unread = (int) $pdo->query("SELECT COUNT(*) FROM consults WHERE status = '미확인'")->fetchColumn();
$failed = (int) $pdo->query("SELECT COUNT(*) FROM consults WHERE notified = 0 AND is_duplicate = 0 AND status = '미확인'")->fetchColumn();

$filterQs = array_filter(['from' => $from, 'to' => $to, 'status' => $fStatus, 'q' => $q]);

admin_header('상담 내역', 'index.php', $admin);
?>
<div class="head">
  <h1>상담 내역</h1>
  <p class="sub">미확인 <b><?= $unread ?></b>건<?php if ($failed): ?> · <span class="bad">알림 실패 <?= $failed ?>건</span><?php endif; ?></p>
</div>

<form class="filters panel" method="get">
  <label>시작일<input type="date" name="from" value="<?= e($from) ?>"></label>
  <label>종료일<input type="date" name="to" value="<?= e($to) ?>"></label>
  <label>상태
    <select name="status">
      <option value="">전체</option>
      <?php foreach (STATUSES as $s): ?><option<?= $fStatus === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>성함·연락처<input name="q" value="<?= e($q) ?>" placeholder="검색어"></label>
  <div class="actions">
    <button class="btn" type="submit">검색</button>
    <a class="btn ghost" href="index.php">초기화</a>
    <a class="btn ghost" href="export.php?<?= e(http_build_query($filterQs)) ?>">CSV 내려받기</a>
  </div>
</form>

<p class="count">총 <?= $total ?>건</p>

<?php if (!$rows): ?>
  <p class="empty">상담 신청이 없습니다.</p>
<?php endif; ?>

<div class="list">
<?php foreach ($rows as $r): ?>
  <article class="item status-<?= e($r['status']) ?>" id="c<?= (int) $r['id'] ?>">
    <div class="meta">
      <time><?= e(date('Y.m.d H:i', strtotime($r['created_at']))) ?></time>
      <span class="badge s-<?= e($r['status']) ?>"><?= e($r['status']) ?></span>
      <?php if ((int) $r['is_duplicate']): ?><span class="badge dup">중복</span><?php endif; ?>
      <?php if (!(int) $r['notified'] && !(int) $r['is_duplicate']): ?><span class="badge bad" title="<?= e((string) $r['notify_error']) ?>">알림 실패</span><?php endif; ?>
    </div>
    <div class="who">
      <b><?= e($r['name']) ?></b>
      <a class="tel" href="<?= e(tel_href($r['phone'])) ?>"><?= e($r['phone']) ?></a>
    </div>
    <?php if (!(int) $r['notified'] && !(int) $r['is_duplicate'] && $r['notify_error']): ?>
      <p class="hint">알림 오류: <?= e($r['notify_error']) ?></p>
    <?php endif; ?>
    <form method="post" class="edit">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
      <input type="hidden" name="from" value="<?= e($from) ?>"><input type="hidden" name="to" value="<?= e($to) ?>">
      <input type="hidden" name="f_status" value="<?= e($fStatus) ?>"><input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="page" value="<?= $page ?>">
      <select name="status" aria-label="상태">
        <?php foreach (STATUSES as $s): ?><option<?= $r['status'] === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select>
      <textarea name="memo" rows="2" placeholder="메모" aria-label="메모"><?= e((string) $r['memo']) ?></textarea>
      <button class="btn small" type="submit">저장</button>
    </form>
  </article>
<?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<nav class="pager">
  <?php for ($p = 1; $p <= $pages; $p++): ?>
    <a href="?<?= e(http_build_query($filterQs + ['page' => $p])) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
  <?php endfor; ?>
</nav>
<?php endif; ?>
<?php admin_footer(); ?>
