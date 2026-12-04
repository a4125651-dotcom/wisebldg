<?php
/** 공통 도우미 함수 */

function cfg(string $key)
{
    return $GLOBALS['APP_CONFIG'][$key] ?? null;
}

/** HTML 출력용 이스케이프 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function str_cut(string $s, int $max): string
{
    if (str_len($s) <= $max) {
        return $s;
    }
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function log_error(string $channel, string $message): void
{
    $dir = STORAGE_DIR . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $line = '[' . now() . "] [$channel] " . str_replace(["\r", "\n"], ' ', $message) . "\n";
    if (@file_put_contents($dir . '/error-' . date('Y-m') . '.log', $line, FILE_APPEND | LOCK_EX) === false) {
        error_log("wisebldg [$channel] $message");
    }
}

/* ---------- 설정값 ---------- */

/** DB가 없거나 값이 비어 있을 때 쓰는 기본값 (schema.sql 의 초기 데이터와 같음) */
function setting_defaults(): array
{
    return [
        'phone'          => '010-3008-1253',
        'youtube_url'    => 'https://youtu.be/quoDQGFdg1w',
        'sns_youtube'    => 'https://www.youtube.com/@지혜로운빌딩',
        'sns_instagram'  => 'https://www.instagram.com/ii1253ii',
        'sns_blog'       => 'https://blog.naver.com/ii1253ii',
        'sns_threads'    => 'https://www.threads.net/@ii1253ii',
        'notify_phone'   => '010-3008-1253',
        'notify_email'   => '',
        'retention_days' => '365',
        'force_https'    => '0',
        'office_name'    => '',
        'office_address' => '',
        'office_reg_no'  => '',
        'office_ceo'     => '',
        'naver_verify'   => '',
        'google_verify'  => '',
    ];
}

function default_media_items(): array
{
    return [
        ['outlet' => '요이땅', 'label' => '유튜브', 'title' => '"제발 몸만 와주세요" 월세 0원 가로수길, 노홍철이 최근 줍줍한 이유', 'url' => 'https://www.youtube.com/watch?v=-8csONmZJ4g'],
        ['outlet' => '땅집고', 'label' => '2026.04.28', 'title' => "창업 3년 만에 2200억에 팔린 '런베뮤' 옆 디퓨저 회사의 비결", 'url' => 'https://realty.chosun.com/site/data/html_dir/2026/04/28/2026042803381.html'],
    ];
}

function settings(bool $reload = false): array
{
    static $cache = null;
    if ($cache !== null && !$reload) {
        return $cache;
    }
    $cache = setting_defaults();
    $pdo = db();
    if ($pdo) {
        try {
            foreach ($pdo->query('SELECT `key`, `value` FROM settings') as $row) {
                $cache[$row['key']] = (string) $row['value'];
            }
        } catch (Throwable $e) {
            log_error('settings', $e->getMessage());
        }
    }
    return $cache;
}

function setting(string $key): string
{
    $all = settings();
    $value = (string) ($all[$key] ?? '');
    // 검색엔진 소유확인 코드: 관리자 설정이 비어 있으면 config.php 값 사용
    if ($value === '' && in_array($key, ['naver_verify', 'google_verify', 'notify_email'], true)) {
        $value = (string) cfg($key);
    }
    // 화면에 꼭 필요한 값이 비어 있으면 기본값 사용
    if ($value === '' && in_array($key, ['phone', 'youtube_url', 'sns_youtube', 'sns_instagram', 'sns_blog', 'sns_threads', 'retention_days'], true)) {
        $value = setting_defaults()[$key];
    }
    return $value;
}

function save_setting(string $key, string $value): void
{
    $pdo = db();
    if (!$pdo) {
        throw new RuntimeException('DB 연결 없음');
    }
    $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)
                           ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = VALUES(updated_at)');
    $stmt->execute([$key, $value, now()]);
}

/** 서명용 비밀키. DB에 한 번 만들어 두고 계속 씁니다. */
function app_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $all = settings();
    if (!empty($all['app_key'])) {
        return $key = $all['app_key'];
    }
    $new = bin2hex(random_bytes(32));
    try {
        $pdo = db();
        if ($pdo) {
            $pdo->prepare('INSERT IGNORE INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)')
                ->execute(['app_key', $new, now()]);
            $saved = $pdo->query("SELECT `value` FROM settings WHERE `key` = 'app_key'")->fetchColumn();
            if ($saved) {
                return $key = (string) $saved;
            }
        }
    } catch (Throwable $e) {
        log_error('app_key', $e->getMessage());
    }
    // DB가 없으면 설정 파일 값으로 만든 고정 키
    return $key = hash('sha256', 'wisebldg|' . cfg('db_pass') . '|' . cfg('db_name') . '|' . APP_DIR);
}

/* ---------- 전화번호 ---------- */

function phone_digits(string $phone): string
{
    return preg_replace('/\D+/', '', $phone);
}

function tel_href(string $phone): string
{
    return 'tel:' . phone_digits($phone);
}

/** 숫자와 하이픈만, 0으로 시작하는 9~11자리 */
function valid_phone(string $raw): bool
{
    if (!preg_match('/^[0-9-]+$/', $raw)) {
        return false;
    }
    $d = phone_digits($raw);
    return (bool) preg_match('/^0\d{8,10}$/', $d);
}

function format_phone(string $raw): string
{
    $d = phone_digits($raw);
    if (strpos($d, '02') === 0) {
        if (strlen($d) === 9) {
            return substr($d, 0, 2) . '-' . substr($d, 2, 3) . '-' . substr($d, 5);
        }
        if (strlen($d) === 10) {
            return substr($d, 0, 2) . '-' . substr($d, 2, 4) . '-' . substr($d, 6);
        }
    }
    if (strlen($d) === 11) {
        return substr($d, 0, 3) . '-' . substr($d, 3, 4) . '-' . substr($d, 7);
    }
    if (strlen($d) === 10) {
        return substr($d, 0, 3) . '-' . substr($d, 3, 3) . '-' . substr($d, 6);
    }
    return $d;
}

/* ---------- 유튜브·SNS ---------- */

/** 유튜브 주소(또는 ID)에서 11자리 영상 ID를 뽑습니다. 실패하면 빈 문자열. */
function youtube_id(string $input): string
{
    $input = trim($input);
    if (preg_match('/^[A-Za-z0-9_-]{11}$/', $input)) {
        return $input;
    }
    $patterns = [
        '~youtu\.be/([A-Za-z0-9_-]{11})~',
        '~[?&]v=([A-Za-z0-9_-]{11})~',
        '~/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})~',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $input, $m)) {
            return $m[1];
        }
    }
    return '';
}

/** SNS 주소에서 화면에 보여줄 계정명을 만듭니다. */
function sns_handle(string $url, string $type): string
{
    $path = (string) parse_url($url, PHP_URL_PATH);
    $first = rawurldecode(trim(explode('/', trim($path, '/'))[0] ?? ''));
    if ($first === '') {
        return '';
    }
    if ($type === 'blog') {
        return ltrim($first, '@');
    }
    return '@' . ltrim($first, '@');
}

/** 외부 링크로 쓸 수 있는 http(s) 주소인지 */
function valid_url(string $url): bool
{
    return (bool) preg_match('~^https?://[^\s<>"]+$~i', $url);
}

/** href 에 넣을 주소: 한글 경로를 퍼센트 인코딩 */
function href_url(string $url): string
{
    return preg_replace_callback('/[^\x20-\x7e]+/', function ($m) {
        return rawurlencode($m[0]);
    }, $url);
}

/* ---------- 요청 ---------- */

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? '') === '443') {
        return true;
    }
    $proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    return $proto === 'https';
}

/**
 * 검색엔진·공유용 기준 주소 (끝에 / 없음).
 * 도메인은 site_url 고정(www 없는 주소), 프로토콜은 SSL 적용 여부에 맞춥니다:
 * 'HTTPS 강제'를 켰거나 지금 https 로 접속했으면 https, 아니면 http.
 */
function base_url(): string
{
    $host = (string) parse_url((string) cfg('site_url'), PHP_URL_HOST) ?: 'wisebldg.kr';
    $https = setting('force_https') === '1' || is_https();
    return ($https ? 'https' : 'http') . '://' . $host;
}

/** 관리자 설정에서 'HTTPS 강제'를 켜면 http 접속을 https로 보냅니다. */
function enforce_https(): void
{
    if (PHP_SAPI === 'cli' || is_https() || setting('force_https') !== '1') {
        return;
    }
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '') {
        return;
    }
    header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- 공개 폼 CSRF (세션 없이 서명 토큰) ---------- */

function form_token(): string
{
    $ts = (string) time();
    return $ts . '.' . hash_hmac('sha256', 'consult|' . $ts, app_key());
}

function verify_form_token(string $token): bool
{
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
        return false;
    }
    $age = time() - (int) $parts[0];
    if ($age < 0 || $age > 86400) {
        return false;
    }
    return hash_equals(hash_hmac('sha256', 'consult|' . $parts[0], app_key()), $parts[1]);
}

/* ---------- 개인정보 보관 기간 표시 ---------- */

function retention_days(): int
{
    $d = (int) setting('retention_days');
    return $d > 0 ? $d : 365;
}

function retention_label(): string
{
    $d = retention_days();
    if ($d % 365 === 0) {
        return ($d / 365) . '년';
    }
    if ($d % 30 === 0) {
        return ($d / 30) . '개월';
    }
    return $d . '일';
}

/** 정적 파일 캐시 무효화를 위한 버전 쿼리 */
function asset(string $path): string
{
    $file = dirname(APP_DIR) . '/www/' . $path;
    if (!is_file($file)) {
        $file = ($_SERVER['DOCUMENT_ROOT'] ?? '') . '/' . $path;
    }
    $v = is_file($file) ? (string) filemtime($file) : '1';
    return $path . '?v=' . $v;
}
