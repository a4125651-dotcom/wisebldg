<?php
$siteUrl = base_url();
$desc = '빌딩매매·건물매매, 건물매입부터 빌딩매각까지 건물주의 고민을 함께합니다. BSN빌사남중개법인 지혜로운빌딩 이지혜팀장'; // 네이버 권장: 80자 이내
$metaDesc = $pageDesc ?? $desc; // 페이지별 설명이 있으면 그것을 사용
$pageTitle = $pageTitle ?? '빌딩매매·건물매매 | 지혜로운빌딩 이지혜팀장';
$canonical = $siteUrl . ($canonicalPath ?? '/');
$ogImage = $siteUrl . '/assets/img/og-image.jpg';

// 구조화 데이터: 검색 결과에 업체 정보(이름·전화·SNS)를 알려 줍니다.
$org = [
    '@context'    => 'https://schema.org',
    '@type'       => 'RealEstateAgent',
    '@id'         => $siteUrl . '/#agent',
    'name'        => '지혜로운빌딩 이지혜 공인중개사',
    'alternateName' => ['지혜로운빌딩', '이지혜 팀장', '이지혜팀장'],
    'url'         => $siteUrl . '/',
    'telephone'   => '+82-' . ltrim(format_phone($phone), '0'),
    'image'       => $ogImage,
    'logo'        => $siteUrl . '/assets/img/favicon.svg',
    'description' => $desc,
    'areaServed'  => ['@type' => 'Country', 'name' => '대한민국'],
    'knowsAbout'  => ['빌딩매매', '건물매매', '건물매입', '빌딩매각', '빌딩 임대', '부동산 투자 컨설팅'],
    'parentOrganization' => ['@type' => 'Organization', 'name' => 'BSN빌사남중개법인'],
    'employee'    => [
        '@type'    => 'Person',
        'name'     => '이지혜',
        'jobTitle' => '팀장 · 공인중개사',
        'image'    => $siteUrl . '/assets/img/profile-main.jpg',
    ],
    'sameAs'      => [setting('sns_youtube'), setting('sns_instagram'), setting('sns_blog'), setting('sns_threads')],
];
if (setting('office_address') !== '') {
    $org['address'] = ['@type' => 'PostalAddress', 'streetAddress' => setting('office_address'), 'addressCountry' => 'KR'];
}
$website = [
    '@context'   => 'https://schema.org',
    '@type'      => 'WebSite',
    'name'       => '지혜로운빌딩',
    'url'        => $siteUrl . '/',
    'inLanguage' => 'ko-KR',
    'publisher'  => ['@id' => $siteUrl . '/#agent'],
];
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG;
?><!DOCTYPE html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="keywords" content="빌딩매매,건물매매,건물주,빌딩매각,건물매입,지혜로운빌딩,이지혜팀장">
<?php if (!empty($noIndex)): ?>
<meta name="robots" content="noindex">
<?php else: ?>
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="지혜로운빌딩">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="지혜로운빌딩 이지혜 팀장">
<meta property="og:locale" content="ko_KR">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($metaDesc) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<meta name="theme-color" content="#15253D">
<?php foreach (array_filter(explode(',', setting('naver_verify'))) as $code): ?><meta name="naver-site-verification" content="<?= e($code) ?>">
<?php endforeach; ?>
<?php if (setting('google_verify') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('google_verify')) ?>">
<?php endif; ?>
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/<?= e(asset('assets/img/favicon.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="/<?= e(asset('assets/img/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+KR:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<?php if (empty($noHeroPreload)): ?><link rel="preload" as="image" href="/assets/img/profile-main.jpg" fetchpriority="high">
<?php endif; ?>
<link rel="stylesheet" href="/<?= e(asset('assets/css/site.css')) ?>">
<script type="application/ld+json"><?= json_encode($org, $jsonFlags) ?></script>
<script type="application/ld+json"><?= json_encode($website, $jsonFlags) ?></script>
</head>
