<?php
/** 상담 신청 접수 (POST, JSON 응답) */
require __DIR__ . '/_boot.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_out(['ok' => false, 'message' => '잘못된 요청입니다.'], 405);
}

$phoneMain = setting('phone');
$fallbackMsg = '일시적인 오류로 접수하지 못했어요. ' . $phoneMain . '으로 전화 주세요.';

// 스팸 방지 숨김 칸: 사람이 볼 수 없는 칸이 채워졌으면 저장하지 않고 성공처럼 응답
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    json_out(['ok' => true]);
}

if (!verify_form_token((string) ($_POST['token'] ?? ''))) {
    json_out(['ok' => false, 'message' => '페이지를 새로고침한 뒤 다시 신청해 주세요.'], 400);
}

$name  = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'] ?? '')));
$phone = trim((string) ($_POST['phone'] ?? ''));
$agree = (string) ($_POST['agree'] ?? '') === '1';

$errors = [];
if ($name === '') {
    $errors['name'] = '성함을 입력해 주세요.';
} elseif (str_len($name) > 50) {
    $errors['name'] = '성함은 50자 이내로 입력해 주세요.';
}
if ($phone === '') {
    $errors['phone'] = '연락처를 입력해 주세요.';
} elseif (!valid_phone($phone)) {
    $errors['phone'] = '연락처를 다시 확인해 주세요.';
}
if (!$agree) {
    $errors['agree'] = '개인정보 수집·이용에 동의해 주세요.';
}
if ($errors) {
    json_out(['ok' => false, 'errors' => $errors], 422);
}

$phone = format_phone($phone);
$ip = client_ip();
$createdAt = now();
$okMsg = '신청이 접수됐어요. 곧 연락드리겠습니다.';

$pdo = db();
if (!$pdo) {
    // DB를 쓸 수 없을 때: 담당자에게 바로 알리고, 웹에서 열리지 않는 곳에 백업 기록을 남깁니다.
    $r = notify_consult(['id' => 'DB미연결', 'name' => $name, 'phone' => $phone, 'created_at' => $createdAt]);
    $dir = STORAGE_DIR . '/pending';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
        @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    $line = json_encode([
        'created_at' => $createdAt, 'name' => $name, 'phone' => $phone, 'ip' => $ip,
        'notified' => $r['ok'], 'error' => $r['error'],
    ], JSON_UNESCAPED_UNICODE) . "\n";
    $saved = @file_put_contents($dir . '/consults-' . date('Y-m') . '.jsonl', $line, FILE_APPEND | LOCK_EX) !== false;
    if (!$saved) {
        log_error('consult', 'DB 미연결 백업 기록 실패');
    }
    if ($r['ok']) {
        json_out(['ok' => true, 'message' => $okMsg]);
    }
    json_out(['ok' => false, 'message' => $fallbackMsg], 503);
}

try {
    // 같은 IP 1분 3회 제한
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM consults WHERE ip = ? AND created_at >= ?');
    $stmt->execute([$ip, date('Y-m-d H:i:s', time() - 60)]);
    if ((int) $stmt->fetchColumn() >= 3) {
        json_out(['ok' => false, 'message' => '잠시 후 다시 신청해 주세요.'], 429);
    }

    // 같은 연락처 10분 안 재신청은 중복 표시, 알림 생략
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM consults WHERE phone = ? AND created_at >= ?');
    $stmt->execute([$phone, date('Y-m-d H:i:s', time() - 600)]);
    $isDuplicate = (int) $stmt->fetchColumn() > 0;

    $stmt = $pdo->prepare('INSERT INTO consults (name, phone, agree_privacy, status, is_duplicate, notified, ip, user_agent, created_at)
                           VALUES (?, ?, 1, ?, ?, 0, ?, ?, ?)');
    $stmt->execute([
        $name,
        $phone,
        '미확인',
        $isDuplicate ? 1 : 0,
        $ip,
        str_cut((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 255),
        $createdAt,
    ]);
    $id = (int) $pdo->lastInsertId();
} catch (Throwable $e) {
    log_error('consult', $e->getMessage());
    json_out(['ok' => false, 'message' => $fallbackMsg], 500);
}

if (!$isDuplicate) {
    // 알림이 실패해도 신청은 이미 저장되어 있음
    try {
        $r = notify_consult(['id' => $id, 'name' => $name, 'phone' => $phone, 'created_at' => $createdAt]);
        $pdo->prepare('UPDATE consults SET notified = ?, notify_error = ? WHERE id = ?')
            ->execute([$r['ok'] ? 1 : 0, $r['ok'] ? null : $r['error'], $id]);
    } catch (Throwable $e) {
        log_error('notify', $e->getMessage());
    }
}

run_daily_maintenance();

json_out(['ok' => true, 'message' => $okMsg]);
