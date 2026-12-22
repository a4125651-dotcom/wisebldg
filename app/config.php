<?php
/**
 * 기본 설정. 실제 비밀값(DB 비밀번호, 문자 API 키 등)은 config.local.php 에 있고,
 * 그 파일은 GitHub Actions 배포 때 저장소 Secrets 로부터 만들어집니다(저장소에 올리지 않음).
 */
$defaults = [
    'db_host'        => 'localhost',
    'db_port'        => 3306,
    'db_name'        => '',
    'db_user'        => '',
    'db_pass'        => '',

    // 관리자 계정: 관리자가 한 명도 없을 때 이 값으로 처음 한 번 만들어집니다.
    'admin_id'       => 'admin',
    'admin_password' => '',

    // 문자 발송(알리고 https://smartsms.aligo.in). 비어 있으면 문자 대신 이메일로 알립니다.
    'aligo_key'      => '',
    'aligo_user_id'  => '',
    'aligo_sender'   => '',

    // 검색엔진 소유확인 코드(meta 태그의 content 값). 관리자 설정에 값이 있으면 그쪽이 우선입니다.
    // 네이버 코드는 쉼표로 여러 개를 넣을 수 있습니다. 이전 코드를 지우면 그 코드로 받은 소유확인이 풀릴 수 있습니다.
    'naver_verify'   => '021e63b3c725954d1fed3f89f5b1e1aeb5b26916,1b078f691f1d0ad466c7f6fe2519b87a16c9e515',
    'google_verify'  => 'P2PAe6cQNi7MoO_1GGcUkWMwQQQV1bkpDaoFhVCH1O8',

    // 상담 신청 알림 이메일. 관리자 설정에 값이 있으면 그쪽이 우선입니다.
    'notify_email'   => 'ii1253ii@naver.com',

    'mail_from'      => 'no-reply@wisebldg.kr',
    'site_url'       => 'https://wisebldg.kr',
    'debug'          => false,
];

$local = [];
if (is_file(__DIR__ . '/config.local.php')) {
    $loaded = require __DIR__ . '/config.local.php';
    if (is_array($loaded)) {
        $local = $loaded;
    }
}

return array_merge($defaults, $local);
