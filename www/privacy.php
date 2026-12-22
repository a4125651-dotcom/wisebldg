<?php
require __DIR__ . '/_boot.php';
require APP_DIR . '/partials/icons.php';
enforce_https();

$phone = setting('phone');
$tel = tel_href($phone);
$pageTitle = '개인정보처리방침 · 지혜로운빌딩';
$pageDesc = '지혜로운빌딩 상담 신청 시 수집하는 개인정보의 항목, 이용 목적, 보관 기간과 파기 방법을 안내합니다.';
$canonicalPath = '/privacy.php';
$noHeroPreload = true;
$smsVendor = cfg('aligo_key') ? '(주)알리고 — 상담 신청 알림 문자 발송' : '';

header('Content-Type: text/html; charset=utf-8');
require APP_DIR . '/partials/head.php';
?>
<body class="doc">
<nav class="topnav">
  <div class="wrap">
    <a class="brand" href="./">지혜로운빌딩<small>이지혜 공인중개사</small></a>
    <a class="btn gold" href="./#contact">상담 신청</a>
  </div>
</nav>
<main class="band">
  <article class="wrap policy-doc">
    <p class="label">지혜로운빌딩</p>
    <h1>개인정보처리방침</h1>
    <p class="lead">지혜로운빌딩 이지혜 공인중개사(이하 "지혜로운빌딩")는 상담 신청을 위해 최소한의 개인정보만 받으며, 「개인정보 보호법」에 따라 안전하게 처리합니다.</p>

    <h2>1. 수집하는 개인정보 항목</h2>
    <p>성함, 연락처(필수). 서비스 이용 과정에서 접속 IP, 브라우저 정보, 신청 일시가 자동으로 기록될 수 있습니다(부정 이용 방지 목적).</p>

    <h2>2. 수집·이용 목적</h2>
    <p>상담 신청에 따른 연락 및 상담 진행, 중복·부정 신청 방지.</p>

    <h2>3. 보관 기간과 파기</h2>
    <p>신청일로부터 <?= e(retention_label()) ?> 동안 보관하며, 기간이 지나면 자동으로 지체 없이 삭제합니다. 다른 법령에 따라 보관이 필요한 경우 해당 기간 동안 보관합니다.</p>

    <h2>4. 제3자 제공</h2>
    <p>정보주체의 동의 없이 개인정보를 제3자에게 제공하지 않습니다. 다만 법령에 근거가 있는 경우는 예외로 합니다.</p>

    <h2>5. 처리 위탁</h2>
    <p><?= $smsVendor !== '' ? e($smsVendor) . '. ' : '' ?>웹사이트 호스팅: 카페24(주).</p>

    <h2>6. 정보주체의 권리</h2>
    <p>언제든지 본인의 개인정보 열람, 정정, 삭제, 처리 정지를 요청할 수 있습니다. 아래 연락처로 요청하시면 지체 없이 처리합니다.</p>

    <h2>7. 동의를 거부할 권리</h2>
    <p>개인정보 수집·이용에 동의하지 않으실 수 있습니다. 다만 동의하지 않으시면 웹사이트를 통한 상담 신청이 제한되며, 전화로 상담하실 수 있습니다.</p>

    <h2>8. 개인정보 보호책임자</h2>
    <p>이지혜 (지혜로운빌딩 · BSN빌사남중개법인 팀장) · 연락처 <a href="<?= e($tel) ?>"><?= e($phone) ?></a></p>

    <h2>9. 시행일</h2>
    <p>이 방침은 2026년 12월 4일부터 적용됩니다.</p>

    <p><a class="btn gold" href="./">홈으로</a></p>
  </article>
</main>
<?php require APP_DIR . '/partials/footer.php'; ?>
</body>
</html>
