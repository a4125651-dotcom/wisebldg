<?php
require __DIR__ . '/../_boot.php';
require APP_DIR . '/lib/admin.php';
enforce_https();
$admin = require_admin();
$pdo = db();
if (!$pdo) {
    admin_header('설정', 'settings.php', $admin);
    echo '<p class="warn">DB에 연결할 수 없습니다.</p>';
    admin_footer();
    exit;
}

$errors = [];
$values = settings();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    check_csrf();
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'password') {
        $cur = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        $new2 = (string) ($_POST['new2'] ?? '');
        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$admin['id']]);
        $hash = (string) $stmt->fetchColumn();
        if (!password_verify($cur, $hash)) {
            $errors['current'] = '현재 비밀번호가 맞지 않습니다.';
        } elseif (strlen($new) < 10) {
            $errors['new'] = '새 비밀번호는 10자 이상으로 정해 주세요.';
        } elseif ($new !== $new2) {
            $errors['new2'] = '새 비밀번호가 서로 다릅니다.';
        } else {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            flash('비밀번호를 바꿨습니다.');
            redirect('settings.php');
        }
    } else {
        $in = [];
        foreach (['phone', 'youtube_url', 'sns_youtube', 'sns_instagram', 'sns_blog', 'sns_threads', 'notify_phone', 'notify_email',
                  'retention_days', 'office_name', 'office_address', 'office_reg_no', 'office_ceo', 'naver_verify', 'google_verify'] as $k) {
            $in[$k] = str_cut(trim((string) ($_POST[$k] ?? '')), 500);
        }
        $in['force_https'] = isset($_POST['force_https']) ? '1' : '0';

        if (!valid_phone($in['phone'])) {
            $errors['phone'] = '전화번호를 확인해 주세요. (숫자와 하이픈만)';
        } else {
            $in['phone'] = format_phone($in['phone']);
        }
        $yid = youtube_id($in['youtube_url']);
        if ($yid === '') {
            $errors['youtube_url'] = '유튜브 영상 주소에서 영상 ID를 찾지 못했습니다.';
        } else {
            $in['youtube_url'] = 'https://youtu.be/' . $yid;
        }
        foreach (['sns_youtube', 'sns_instagram', 'sns_blog', 'sns_threads'] as $k) {
            if (!valid_url($in[$k])) {
                $errors[$k] = 'https:// 로 시작하는 주소를 입력해 주세요.';
            }
        }
        if ($in['notify_phone'] !== '') {
            if (!valid_phone($in['notify_phone'])) {
                $errors['notify_phone'] = '알림 받을 번호를 확인해 주세요.';
            } else {
                $in['notify_phone'] = format_phone($in['notify_phone']);
            }
        }
        if ($in['notify_email'] !== '' && !filter_var($in['notify_email'], FILTER_VALIDATE_EMAIL)) {
            $errors['notify_email'] = '이메일 주소를 확인해 주세요.';
        }
        $days = (int) $in['retention_days'];
        if ($days < 30 || $days > 3650) {
            $errors['retention_days'] = '30일에서 3650일 사이로 정해 주세요.';
        } else {
            $in['retention_days'] = (string) $days;
        }
        if ($in['force_https'] === '1' && !is_https() && setting('force_https') !== '1') {
            $errors['force_https'] = 'https:// 주소로 관리자에 접속한 상태에서만 켤 수 있습니다. (SSL 적용 확인용)';
        }
        // 소유 확인 메타태그: content 값만 (태그 전체를 붙여넣어도 값만 뽑음)
        foreach (['naver_verify', 'google_verify'] as $k) {
            if (preg_match('/content=["\']([^"\']+)["\']/', $in[$k], $mm)) {
                $in[$k] = $mm[1];
            }
            $in[$k] = preg_replace('/[^A-Za-z0-9_,\-]/', '', $in[$k]);
        }

        if (!$errors) {
            foreach ($in as $k => $v) {
                save_setting($k, $v);
            }
            flash('저장했습니다. 사이트에 바로 반영됩니다.');
            redirect('settings.php');
        }
        $values = array_merge($values, $in);
    }
}

function field(string $key, string $label, array $values, array $errors, string $type = 'text', string $help = ''): void
{
    ?>
    <label><?= e($label) ?>
      <input name="<?= e($key) ?>" type="<?= e($type) ?>" value="<?= e((string) ($values[$key] ?? '')) ?>"<?= isset($errors[$key]) ? ' aria-invalid="true"' : '' ?>>
      <?php if ($help): ?><small class="help"><?= e($help) ?></small><?php endif; ?>
      <?php if (isset($errors[$key])): ?><span class="err"><?= e($errors[$key]) ?></span><?php endif; ?>
    </label>
    <?php
}

$lastNotifyFail = $pdo->query("SELECT created_at, notify_error FROM consults WHERE notified = 0 AND is_duplicate = 0 ORDER BY id DESC LIMIT 1")->fetch();
$smsReady = cfg('aligo_key') && cfg('aligo_user_id') && cfg('aligo_sender');

admin_header('설정', 'settings.php', $admin);
?>
<div class="head"><h1>설정</h1></div>

<?php if ($errors && !isset($errors['current']) && !isset($errors['new']) && !isset($errors['new2'])): ?>
  <p class="warn">입력값을 확인해 주세요. 저장되지 않았습니다.</p>
<?php endif; ?>

<form method="post" class="panel sform">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">

  <h2>연락처·영상</h2>
  <?php field('phone', '대표 전화번호 (사이트의 모든 전화 버튼)', $values, $errors, 'tel'); ?>
  <?php field('youtube_url', '유튜브 영상 주소', $values, $errors, 'url', '유튜브 주소를 붙여넣으면 영상 ID를 자동으로 뽑아 씁니다.'); ?>
  <?php $yid = youtube_id((string) ($values['youtube_url'] ?? '')); if ($yid): ?>
    <p class="preview"><img src="https://i.ytimg.com/vi/<?= e($yid) ?>/mqdefault.jpg" alt="" width="160" height="90"> 현재 영상 ID: <code><?= e($yid) ?></code></p>
  <?php endif; ?>

  <h2>SNS 주소</h2>
  <?php field('sns_youtube', '유튜브 채널', $values, $errors, 'url'); ?>
  <?php field('sns_instagram', '인스타그램', $values, $errors, 'url'); ?>
  <?php field('sns_blog', '네이버 블로그', $values, $errors, 'url'); ?>
  <?php field('sns_threads', '스레드', $values, $errors, 'url'); ?>

  <h2>상담 신청 알림</h2>
  <p class="help">문자 발송: <?= $smsReady ? '<b class="ok">설정됨(알리고)</b>' : '<b class="bad">미설정</b> — 배포 설정에 알리고 API 키를 넣으면 문자로 알립니다. 그 전에는 아래 이메일로 알립니다.' ?></p>
  <?php field('notify_phone', '알림 받을 휴대폰 번호', $values, $errors, 'tel'); ?>
  <?php field('notify_email', '알림 받을 이메일 (문자 실패 시)', $values, $errors, 'email'); ?>
  <?php if ($lastNotifyFail): ?>
    <p class="hint">최근 알림 실패: <?= e(date('Y.m.d H:i', strtotime($lastNotifyFail['created_at']))) ?> — <?= e((string) $lastNotifyFail['notify_error']) ?></p>
  <?php endif; ?>

  <h2>개인정보</h2>
  <?php field('retention_days', '상담 신청 보관 기간(일)', $values, $errors, 'number', '기간이 지난 신청은 매일 자동 삭제됩니다. 예: 365 = 1년'); ?>

  <h2>법정 표시 (푸터)</h2>
  <p class="help">소속 법인에 확인한 값을 넣으면 사이트 하단에 표시됩니다. 비워 두면 표시하지 않습니다.</p>
  <?php field('office_name', '중개사무소 명칭', $values, $errors); ?>
  <?php field('office_ceo', '대표자 성명', $values, $errors); ?>
  <?php field('office_reg_no', '중개사무소 등록번호', $values, $errors); ?>
  <?php field('office_address', '소재지', $values, $errors); ?>

  <h2>검색엔진·보안</h2>
  <?php field('naver_verify', '네이버 서치어드바이저 소유확인 코드', $values, $errors, 'text', 'HTML 태그 전체를 붙여넣어도 됩니다.'); ?>
  <?php field('google_verify', '구글 서치 콘솔 소유확인 코드', $values, $errors, 'text', 'HTML 태그 전체를 붙여넣어도 됩니다.'); ?>
  <label class="inline"><input type="checkbox" name="force_https" value="1"<?= ($values['force_https'] ?? '0') === '1' ? ' checked' : '' ?>> http 접속을 https 로 자동 이동 (SSL 적용 후 켜기)</label>
  <?php if (isset($errors['force_https'])): ?><span class="err"><?= e($errors['force_https']) ?></span><?php endif; ?>

  <div class="actions"><button class="btn" type="submit">저장</button></div>
</form>

<form method="post" class="panel sform">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="password">
  <h2>관리자 비밀번호 변경</h2>
  <?php field('current', '현재 비밀번호', [], $errors, 'password'); ?>
  <?php field('new', '새 비밀번호 (10자 이상)', [], $errors, 'password'); ?>
  <?php field('new2', '새 비밀번호 확인', [], $errors, 'password'); ?>
  <div class="actions"><button class="btn" type="submit">비밀번호 변경</button></div>
</form>
<?php admin_footer(); ?>
