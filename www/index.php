<?php
require __DIR__ . '/_boot.php';
require APP_DIR . '/partials/icons.php';

enforce_https();

$phone = setting('phone');
$tel   = tel_href($phone);
$ytId  = youtube_id(setting('youtube_url')) ?: 'quoDQGFdg1w';
$token = form_token();

$media = default_media_items();
$pdo = db();
if ($pdo) {
    try {
        $media = $pdo->query('SELECT outlet, label, title, url FROM media_items WHERE is_visible = 1 ORDER BY sort_order ASC, id DESC')->fetchAll();
    } catch (Throwable $e) {
        log_error('media', $e->getMessage());
    }
    run_daily_maintenance();
}

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

require APP_DIR . '/partials/head.php';
?>
<body>
<?php
require APP_DIR . '/partials/header.php';
require APP_DIR . '/partials/hero.php';
require APP_DIR . '/partials/quick.php';
require APP_DIR . '/partials/services.php';
require APP_DIR . '/partials/about.php';
require APP_DIR . '/partials/process.php';
require APP_DIR . '/partials/insight.php';
require APP_DIR . '/partials/contact.php';
require APP_DIR . '/partials/footer.php';
?>
<div class="mbar" id="mbar">
  <a class="btn call" href="<?= e($tel) ?>"><?= icon_phone(20) ?>전화 상담 <?= e($phone) ?></a>
</div>
<script src="<?= e(asset('assets/js/site.js')) ?>" defer></script>
</body>
</html>
