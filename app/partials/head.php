<?php
$siteUrl = rtrim((string) cfg('site_url'), '/');
$desc = 'BSN빌사남중개법인 지혜로운빌딩 이지혜 공인중개사. 빌딩 매입·매각, 임대, 투자 컨설팅부터 자산 세팅까지 함께합니다. 상담 ' . $phone;
$pageTitle = $pageTitle ?? '지혜로운빌딩 이지혜 팀장';
$canonical = $siteUrl . ($canonicalPath ?? '/');
?><!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="지혜로운빌딩">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($siteUrl) ?>/assets/img/og-image.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="ko_KR">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#15253D">
<?php if (setting('naver_verify') !== ''): ?><meta name="naver-site-verification" content="<?= e(setting('naver_verify')) ?>">
<?php endif; ?>
<?php if (setting('google_verify') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('google_verify')) ?>">
<?php endif; ?>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="preload" as="image" href="assets/img/profile-main.jpg" fetchpriority="high">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
<script type="application/ld+json"><?= json_encode([
    '@context'  => 'https://schema.org',
    '@type'     => 'RealEstateAgent',
    'name'      => '지혜로운빌딩 이지혜 공인중개사',
    'url'       => $siteUrl . '/',
    'telephone' => '+82-' . ltrim(format_phone($phone), '0'),
    'image'     => $siteUrl . '/assets/img/og-image.jpg',
    'description' => $desc,
    'sameAs'    => [setting('sns_youtube'), setting('sns_instagram'), setting('sns_blog'), setting('sns_threads')],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
