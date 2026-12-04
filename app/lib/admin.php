<?php
/** 관리자 세션·로그인·화면 틀 */

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('wb_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/admin/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function current_admin(): ?array
{
    admin_session_start();
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    // 30분 이상 아무 동작이 없으면 로그아웃
    if (time() - (int) ($_SESSION['last_seen'] ?? 0) > 1800) {
        admin_logout();
        return null;
    }
    $_SESSION['last_seen'] = time();
    return ['id' => (int) $_SESSION['admin_id'], 'login_id' => (string) ($_SESSION['admin_login'] ?? '')];
}

function require_admin(): array
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    $admin = current_admin();
    if (!$admin) {
        header('Location: login.php');
        exit;
    }
    return $admin;
}

function admin_logout(): void
{
    admin_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $p['path'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

/** 로그인 시도. 같은 IP에서 5회 연속 실패하면 10분 잠금. 반환: 오류 문구 또는 '' */
function admin_login(string $loginId, string $password): string
{
    $pdo = db();
    if (!$pdo) {
        return 'DB에 연결할 수 없습니다. 배포 설정(DB_PASSWORD)을 확인해 주세요.';
    }
    $ip = client_ip();
    $row = $pdo->prepare('SELECT fails, locked_until FROM login_attempts WHERE ip = ?');
    $row->execute([$ip]);
    $attempt = $row->fetch();
    if ($attempt && $attempt['locked_until'] && strtotime($attempt['locked_until']) > time()) {
        $left = (int) ceil((strtotime($attempt['locked_until']) - time()) / 60);
        return "로그인을 5회 실패해 잠겼습니다. {$left}분 뒤에 다시 시도해 주세요.";
    }

    $stmt = $pdo->prepare('SELECT id, login_id, password_hash FROM admins WHERE login_id = ?');
    $stmt->execute([$loginId]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
        $pdo->prepare('UPDATE admins SET last_login_at = ? WHERE id = ?')->execute([now(), $admin['id']]);
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
        }
        admin_session_start();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_login'] = $admin['login_id'];
        $_SESSION['last_seen'] = time();
        return '';
    }

    $fails = ($attempt ? (int) $attempt['fails'] : 0) + 1;
    $locked = $fails >= 5 ? date('Y-m-d H:i:s', time() + 600) : null;
    $pdo->prepare('INSERT INTO login_attempts (ip, fails, locked_until, updated_at) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE fails = VALUES(fails), locked_until = VALUES(locked_until), updated_at = VALUES(updated_at)')
        ->execute([$ip, $locked ? 0 : $fails, $locked, now()]);
    if ($locked) {
        return '로그인을 5회 실패해 10분 동안 잠겼습니다.';
    }
    return '아이디 또는 비밀번호가 맞지 않습니다. (' . $fails . '/5)';
}

/* ---------- 관리자 CSRF ---------- */

function csrf_token(): string
{
    admin_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('요청이 만료되었습니다. 페이지를 새로고침한 뒤 다시 시도해 주세요.');
    }
}

function flash(?string $message = null): ?string
{
    admin_session_start();
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

/* ---------- 화면 틀 ---------- */

function admin_header(string $title, string $active, ?array $admin): void
{
    $nav = ['index.php' => '상담 내역', 'media.php' => '미디어 출연', 'settings.php' => '설정'];
    ?><!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> · 지혜로운빌딩 관리자</title>
<link rel="stylesheet" href="admin.css?v=<?= e((string) @filemtime(__DIR__ . '/../../www/admin/admin.css')) ?>">
</head>
<body>
<?php if ($admin): ?>
<header class="top">
  <a class="brand" href="index.php">지혜로운빌딩 <small>관리자</small></a>
  <nav>
    <?php foreach ($nav as $href => $label): ?>
      <a href="<?= e($href) ?>"<?= $active === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="me"><a href="../" target="_blank" rel="noopener">사이트 보기</a><a href="logout.php">로그아웃</a></div>
</header>
<?php endif; ?>
<main class="wrap">
<?php
    $f = $admin ? flash() : null;
    if ($f) {
        echo '<p class="flash" role="status">' . e($f) . '</p>';
    }
}

function admin_footer(): void
{
    echo "</main>\n</body>\n</html>\n";
}
