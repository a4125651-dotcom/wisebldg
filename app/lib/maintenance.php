<?php
/**
 * 하루 한 번 실행되는 관리 작업.
 * 공유 호스팅은 cron 을 쓸 수 없는 경우가 많아, 그날 처음 들어온 요청(방문·상담 신청·관리자 접속)이 실행합니다.
 *  - 보관 기간이 지난 상담 신청 자동 삭제
 *  - DB 백업(app/storage/backups, 7일 보관)
 */
function run_daily_maintenance(): void
{
    $pdo = db();
    if (!$pdo) {
        return;
    }
    $today = date('Y-m-d');
    if ((settings()['last_maintenance'] ?? '') === $today) {
        return;
    }
    // 동시에 여러 요청이 실행하지 않도록 먼저 날짜를 기록
    try {
        $stmt = $pdo->prepare("UPDATE settings SET `value` = ?, updated_at = ? WHERE `key` = 'last_maintenance' AND `value` <> ?");
        $stmt->execute([$today, now(), $today]);
        if ($stmt->rowCount() === 0) {
            $ins = $pdo->prepare("INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES ('last_maintenance', ?, ?)");
            $ins->execute([$today, now()]);
            if ($ins->rowCount() === 0) {
                return; // 다른 요청이 이미 실행함
            }
        }
    } catch (Throwable $e) {
        log_error('maintenance', $e->getMessage());
        return;
    }

    try {
        $cut = date('Y-m-d H:i:s', time() - retention_days() * 86400);
        $pdo->prepare('DELETE FROM consults WHERE created_at < ?')->execute([$cut]);
    } catch (Throwable $e) {
        log_error('retention', $e->getMessage());
    }

    try {
        backup_database($pdo);
    } catch (Throwable $e) {
        log_error('backup', $e->getMessage());
    }
}

function backup_database(PDO $pdo): void
{
    $dir = STORAGE_DIR . '/backups';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
        throw new RuntimeException('백업 폴더를 만들 수 없음');
    }
    @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");

    $out = "-- wisebldg backup " . now() . "\nSET NAMES utf8mb4;\n";
    foreach (['consults', 'media_items', 'settings', 'admins'] as $table) {
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_NUM);
        $out .= "\nDROP TABLE IF EXISTS `$table`;\n" . $create[1] . ";\n";
        foreach ($pdo->query("SELECT * FROM `$table`") as $row) {
            $vals = array_map(function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string) $v);
            }, array_values($row));
            $out .= "INSERT INTO `$table` VALUES (" . implode(',', $vals) . ");\n";
        }
    }
    $file = $dir . '/backup-' . date('Ymd') . '.sql' . (function_exists('gzencode') ? '.gz' : '');
    $data = function_exists('gzencode') ? gzencode($out, 6) : $out;
    file_put_contents($file, $data, LOCK_EX);
    @chmod($file, 0600);

    // 7일 지난 백업 삭제
    foreach (glob($dir . '/backup-*.sql*') ?: [] as $f) {
        if (filemtime($f) < time() - 7 * 86400) {
            @unlink($f);
        }
    }
}
