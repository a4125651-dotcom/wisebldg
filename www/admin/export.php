<?php
/** 상담 내역 CSV 내려받기 (엑셀에서 한글이 깨지지 않도록 UTF-8 BOM 포함) */
require __DIR__ . '/../_boot.php';
require APP_DIR . '/lib/admin.php';
require_admin();
$pdo = db();
if (!$pdo) {
    exit('DB 연결 없음');
}

$where = [];
$args = [];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? ''))) { $where[] = 'created_at >= ?'; $args[] = $_GET['from'] . ' 00:00:00'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')))   { $where[] = 'created_at <= ?'; $args[] = $_GET['to'] . ' 23:59:59'; }
if (in_array($_GET['status'] ?? '', ['미확인', '연락완료', '보류'], true)) { $where[] = 'status = ?'; $args[] = $_GET['status']; }
$q = str_cut(trim((string) ($_GET['q'] ?? '')), 50);
if ($q !== '') {
    $digits = preg_replace('/\D/', '', $q);
    $where[] = "(name LIKE ? OR REPLACE(phone, '-', '') LIKE ?)";
    $args[] = '%' . $q . '%';
    $args[] = '%' . ($digits !== '' ? $digits : $q) . '%';
}
$sql = 'SELECT id, created_at, name, phone, status, is_duplicate, notified, memo FROM consults'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="consults-' . date('Ymd-His') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['번호', '신청 시각', '성함', '연락처', '상태', '중복', '알림', '메모']);
// 수식으로 해석될 수 있는 값은 앞에 ' 를 붙여 CSV 수식 주입을 막습니다.
$safe = function ($v) {
    $v = (string) $v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
};
foreach ($stmt as $r) {
    fputcsv($out, [
        $r['id'],
        $r['created_at'],
        $safe($r['name']),
        $safe($r['phone']),
        $r['status'],
        $r['is_duplicate'] ? '중복' : '',
        $r['notified'] ? '발송' : ($r['is_duplicate'] ? '' : '실패'),
        $safe($r['memo']),
    ]);
}
fclose($out);
