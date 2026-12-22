<?php
/** sitemap.xml (.htaccess 가 /sitemap.xml 요청을 이 파일로 보냄). 주소는 http/https 상태에 맞춰 자동. */
require __DIR__ . '/_boot.php';

$base = base_url();
// 여러 파일 중 가장 최근에 바뀐 날짜
$lastmod = function (string ...$files): string {
    $t = max(array_map(function ($f) { return (int) @filemtime($f); }, $files ?: [__FILE__]));
    return date('Y-m-d', $t ?: time());
};
$pages = [
    ['loc' => $base . '/',            'lastmod' => $lastmod(...(glob(APP_DIR . '/partials/*.php') ?: [])), 'changefreq' => 'weekly', 'priority' => '1.0',
     'images' => [
        ['loc' => $base . '/assets/img/profile-main.jpg',  'title' => '지혜로운빌딩 이지혜 팀장'],
        ['loc' => $base . '/assets/img/profile-about.jpg', 'title' => 'BSN빌사남중개법인 이지혜 팀장'],
     ]],
    ['loc' => $base . '/privacy.php', 'lastmod' => $lastmod(__DIR__ . '/privacy.php'), 'changefreq' => 'yearly', 'priority' => '0.2', 'images' => []],
];

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<?php foreach ($pages as $p): ?>
  <url>
    <loc><?= e($p['loc']) ?></loc>
    <lastmod><?= e($p['lastmod']) ?></lastmod>
    <changefreq><?= e($p['changefreq']) ?></changefreq>
    <priority><?= e($p['priority']) ?></priority>
<?php foreach ($p['images'] as $img): ?>
    <image:image>
      <image:loc><?= e($img['loc']) ?></image:loc>
      <image:title><?= e($img['title']) ?></image:title>
    </image:image>
<?php endforeach; ?>
  </url>
<?php endforeach; ?>
</urlset>
