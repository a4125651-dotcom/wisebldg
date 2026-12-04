<?php
/** PDO 연결과 자동 스키마 적용 */

function db(): ?PDO
{
    static $pdo = false;
    if ($pdo !== false) {
        return $pdo;
    }
    $pdo = null;
    if ((string) cfg('db_name') === '' || (string) cfg('db_user') === '') {
        return null;
    }
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            cfg('db_host'),
            (int) cfg('db_port'),
            cfg('db_name')
        );
        $conn = new PDO($dsn, (string) cfg('db_user'), (string) cfg('db_pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $conn->exec("SET time_zone = '+09:00'");
        migrate($conn);
        $pdo = $conn;
    } catch (Throwable $e) {
        log_error('db', $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

/** 스키마 버전이 다르면 schema.sql 을 실행하고, 관리자가 없으면 만듭니다. */
function migrate(PDO $pdo): void
{
    $version = false;
    try {
        $version = $pdo->query("SELECT `value` FROM settings WHERE `key` = 'schema_version'")->fetchColumn();
    } catch (Throwable $e) {
        $version = false;
    }

    if ($version !== SCHEMA_VERSION) {
        $sql = (string) file_get_contents(APP_DIR . '/schema.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) as $stmt) {
            if (trim($stmt) !== '') {
                $pdo->exec($stmt);
            }
        }
        $pdo->prepare('INSERT INTO settings (`key`, `value`, updated_at) VALUES (?, ?, ?)
                       ON DUPLICATE KEY UPDATE `value` = VALUES(`value`), updated_at = VALUES(updated_at)')
            ->execute(['schema_version', SCHEMA_VERSION, now()]);
    }

    $password = (string) cfg('admin_password');
    if ($password !== '') {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        if ($count === 0) {
            $pdo->prepare('INSERT INTO admins (login_id, password_hash) VALUES (?, ?)')
                ->execute([(string) cfg('admin_id') ?: 'admin', password_hash($password, PASSWORD_DEFAULT)]);
        }
    }
}
