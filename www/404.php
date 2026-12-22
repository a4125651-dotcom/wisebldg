<?php
require __DIR__ . '/_boot.php';
require APP_DIR . '/partials/icons.php';

http_response_code(404);
$phone = setting('phone');
$tel = tel_href($phone);
$pageTitle = '페이지를 찾을 수 없습니다 · 지혜로운빌딩';
$noIndex = true; // 없는 페이지는 검색에 나오지 않게 함
$noHeroPreload = true;

header('Content-Type: text/html; charset=utf-8');
require APP_DIR . '/partials/head.php';
?>
<body class="doc">
<nav class="topnav">
  <div class="wrap">
    <a class="brand" href="/">지혜로운빌딩<small>이지혜 공인중개사</small></a>
    <a class="btn gold" href="/#contact">상담 신청</a>
  </div>
</nav>
<main class="band">
  <div class="wrap policy-doc">
    <p class="label">404</p>
    <h1>페이지를 찾을 수 없습니다</h1>
    <p class="lead">주소가 바뀌었거나 없는 페이지입니다. 홈에서 다시 찾아보시거나 전화로 문의해 주세요.</p>
    <p><a class="btn gold" href="/">홈으로</a> <a class="btn call" href="<?= e($tel) ?>"><?= icon_phone(20) ?><?= e($phone) ?></a></p>
  </div>
</main>
</body>
</html>
