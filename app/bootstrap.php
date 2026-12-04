<?php
/**
 * 모든 PHP 진입점(www/*.php)이 가장 먼저 불러오는 파일.
 * PHP 7.4 이상에서 동작하도록 작성했습니다(권장 8.1+).
 */
define('APP_DIR', __DIR__);
define('STORAGE_DIR', APP_DIR . '/storage');
define('SCHEMA_VERSION', '1');

date_default_timezone_set('Asia/Seoul');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

$GLOBALS['APP_CONFIG'] = require APP_DIR . '/config.php';

ini_set('display_errors', $GLOBALS['APP_CONFIG']['debug'] ? '1' : '0');
error_reporting(E_ALL);

require APP_DIR . '/lib/helpers.php';
require APP_DIR . '/db.php';
require APP_DIR . '/lib/notify.php';
require APP_DIR . '/lib/maintenance.php';
