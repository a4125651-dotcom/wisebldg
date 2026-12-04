<?php
/**
 * 상담 신청 알림. 1순위 문자(알리고), 2순위 이메일.
 * 반환: ['ok' => bool, 'error' => string]
 */
function notify_consult(array $consult): array
{
    $when = date('Y-m-d H:i', strtotime((string) $consult['created_at']));
    $message = sprintf('[지혜로운빌딩 상담 신청] %s / %s / %s', $consult['name'], $consult['phone'], $when);
    $errors = [];

    $to = phone_digits(setting('notify_phone'));
    if ($to !== '') {
        if (cfg('aligo_key') && cfg('aligo_user_id') && cfg('aligo_sender')) {
            $r = send_sms_aligo($to, $message);
            if ($r['ok']) {
                return ['ok' => true, 'error' => ''];
            }
            $errors[] = '문자: ' . $r['error'];
        } else {
            $errors[] = '문자: 발송 업체 설정 없음';
        }
    }

    $email = trim(setting('notify_email'));
    if ($email !== '') {
        $body = "지혜로운빌딩 홈페이지로 상담 신청이 들어왔습니다.\n\n"
              . '성함: ' . $consult['name'] . "\n"
              . '연락처: ' . $consult['phone'] . "\n"
              . '신청 시각: ' . $when . "\n\n"
              . $message . "\n\n"
              . '관리자 페이지: ' . base_url() . "/admin/\n";
        if (filter_var($email, FILTER_VALIDATE_EMAIL) && send_mail_utf8($email, '[지혜로운빌딩 상담 신청] ' . $consult['name'] . ' / ' . $consult['phone'], $body)) {
            return ['ok' => true, 'error' => ''];
        }
        $errors[] = '이메일: 발송 실패';
    }

    if (!$errors) {
        $errors[] = '알림 받을 번호·이메일이 설정되지 않음';
    }
    $error = implode(' / ', $errors);
    log_error('notify', $error . ' (consult #' . ($consult['id'] ?? '?') . ')');
    return ['ok' => false, 'error' => str_cut($error, 250)];
}

/** 알리고 문자 발송 API (https://smartsms.aligo.in/admin/api/spec.html) */
function send_sms_aligo(string $receiver, string $message): array
{
    $bytes = function_exists('mb_convert_encoding') ? strlen((string) @mb_convert_encoding($message, 'EUC-KR', 'UTF-8')) : strlen($message);
    $fields = [
        'key'      => (string) cfg('aligo_key'),
        'user_id'  => (string) cfg('aligo_user_id'),
        'sender'   => phone_digits((string) cfg('aligo_sender')),
        'receiver' => $receiver,
        'msg'      => $message,
        'msg_type' => $bytes > 90 ? 'LMS' : 'SMS',
    ];
    if ($fields['msg_type'] === 'LMS') {
        $fields['title'] = '지혜로운빌딩 상담 신청';
    }
    $resp = http_post_form('https://apis.aligo.in/send/', $fields);
    if ($resp === null) {
        return ['ok' => false, 'error' => '발송 서버 연결 실패'];
    }
    $data = json_decode($resp, true);
    if (is_array($data) && (string) ($data['result_code'] ?? '') === '1') {
        return ['ok' => true, 'error' => ''];
    }
    $msg = is_array($data) ? (string) ($data['message'] ?? '알 수 없는 응답') : '알 수 없는 응답';
    return ['ok' => false, 'error' => str_cut($msg, 120)];
}

function http_post_form(string $url, array $fields): ?string
{
    $body = http_build_query($fields);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 8,
        ]);
        $out = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($out === false) {
            log_error('http', $err);
            return null;
        }
        return (string) $out;
    }
    $ctx = stream_context_create(['http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => $body,
        'timeout' => 8,
    ]]);
    $out = @file_get_contents($url, false, $ctx);
    return $out === false ? null : (string) $out;
}

function send_mail_utf8(string $to, string $subject, string $body): bool
{
    $from = (string) cfg('mail_from');
    $headers = [
        'From: =?UTF-8?B?' . base64_encode('지혜로운빌딩') . "?= <$from>",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];
    $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encBody = chunk_split(base64_encode($body));
    // 봉투 발신자를 From 과 맞춰 수신 서버(네이버 등)의 SPF 검사를 통과하도록 함
    $ok = @mail($to, $encSubject, $encBody, implode("\r\n", $headers), '-f' . $from);
    if (!$ok) {
        $ok = @mail($to, $encSubject, $encBody, implode("\r\n", $headers));
    }
    if (!$ok) {
        log_error('mail', "mail() 실패: $to");
    }
    return (bool) $ok;
}
