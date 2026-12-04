<?php
// 웹에서 직접 열리지 않는 app 폴더를 찾습니다. 기본: 웹 루트 바깥(../app)
$__appDir = is_file(__DIR__ . '/../app/bootstrap.php') ? __DIR__ . '/../app' : __DIR__ . '/_app';
require $__appDir . '/bootstrap.php';
unset($__appDir);
