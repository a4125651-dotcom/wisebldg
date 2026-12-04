<?php
require __DIR__ . '/../_boot.php';
require APP_DIR . '/lib/admin.php';
enforce_https();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if (current_admin()) {
    redirect('index.php');
}

$error = '';
$loginId = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    check_csrf();
    $loginId = trim((string) ($_POST['login_id'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($loginId === '' || $password === '') {
        $error = '아이디와 비밀번호를 입력해 주세요.';
    } else {
        $error = admin_login($loginId, $password);
        if ($error === '') {
            run_daily_maintenance();
            redirect('index.php');
        }
    }
}

$noAdminYet = false;
$pdo = db();
if ($pdo) {
    $noAdminYet = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0;
}

admin_header('로그인', '', null);
?>
<section class="login">
  <h1>지혜로운빌딩 <small>관리자</small></h1>
  <?php if (!$pdo): ?>
    <p class="warn">DB에 연결되지 않았습니다. GitHub 저장소 Secrets 의 <code>DB_PASSWORD</code> 등을 확인한 뒤 다시 배포해 주세요.</p>
  <?php elseif ($noAdminYet): ?>
    <p class="warn">관리자 계정이 아직 없습니다. GitHub 저장소 Secrets 에 <code>ADMIN_PASSWORD</code> 를 등록하고 다시 배포하면 <code>admin</code> 계정이 만들어집니다.</p>
  <?php endif; ?>
  <form method="post" class="panel">
    <?= csrf_field() ?>
    <label>아이디<input name="login_id" value="<?= e($loginId) ?>" autocomplete="username" required autofocus></label>
    <label>비밀번호<input name="password" type="password" autocomplete="current-password" required></label>
    <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
    <button class="btn" type="submit">로그인</button>
  </form>
</section>
<?php admin_footer(); ?>
