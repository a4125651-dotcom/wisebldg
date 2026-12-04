<?php
/** robots.txt (.htaccess 가 /robots.txt 요청을 이 파일로 보냄). 사이트맵 주소는 http/https 상태에 맞춰 자동. */
require __DIR__ . '/_boot.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /consult.php\n";
echo "\n";
echo 'Sitemap: ' . base_url() . "/sitemap.xml\n";
