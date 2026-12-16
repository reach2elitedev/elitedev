<?php
// Needs PHP 8.1+ and MySQL/MariaDB. Settings come from ../.env (keep it outside the public folder if you can).
declare(strict_types=1);
$f = __DIR__ . '/../.env';
if (is_file($f)) foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    if ($l[0] !== '#' && strpos($l, '=') !== false) { [$k, $v] = explode('=', $l, 2); $_ENV[trim($k)] = trim($v, " \t\"'"); }
}
function env(string $k, string $d = ''): string { return $_ENV[$k] ?? (getenv($k) !== false ? (string)getenv($k) : $d); }

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Cache-Control: no-store');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Strict']);
    session_start();
}
function out(int $code, array $data): never { http_response_code($code); echo json_encode($data); exit; }
function db(): PDO {
    static $p;
    return $p ??= new PDO('mysql:host=' . env('DB_HOST', 'localhost') . ';dbname=' . env('DB_NAME') . ';charset=utf8mb4',
        env('DB_USER'), env('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
}
// IPs are stored only as salted hashes (privacy by design).
function ip_hash(): string { return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . env('APP_SALT')); }
function clean(mixed $v, int $max): string { return mb_substr(trim(strip_tags((string)$v)), 0, $max); }

// Checks method, origin, CSRF token, honeypot and rate limit. Call first in every endpoint.
function guard(string $bucket, int $limit = 5): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, ['ok' => false, 'error' => 'Method not allowed.']);
    $o = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($o !== '' && parse_url($o, PHP_URL_HOST) !== parse_url(env('SITE_URL'), PHP_URL_HOST)) out(403, ['ok' => false, 'error' => 'Blocked.']);
    $t = $_SESSION['csrf'] ?? '';
    if ($t === '' || !hash_equals($t, $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) out(403, ['ok' => false, 'error' => 'Session expired. Please try again.']);
    if (($_POST['hp'] ?? '') !== '') out(200, ['ok' => true, 'message' => 'Thank you.']); // bots get a fake success
    $q = db()->prepare('SELECT COUNT(*) FROM rate_limits WHERE ip_hash=? AND bucket=? AND created_at > NOW() - INTERVAL 1 HOUR');
    $q->execute([ip_hash(), $bucket]);
    if ((int)$q->fetchColumn() >= $limit) out(429, ['ok' => false, 'error' => 'Too many requests. Please try again later.']);
    db()->prepare('INSERT INTO rate_limits (ip_hash, bucket) VALUES (?, ?)')->execute([ip_hash(), $bucket]);
}
function need_email_consent(string $email): void {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) out(422, ['ok' => false, 'error' => 'Please enter a valid email address.']);
    if (($_POST['consent'] ?? '') !== '1') out(422, ['ok' => false, 'error' => 'Please tick the consent box.']);
}
// Validates and saves a form into $table (table and column names come from our own code, never from users).
function save_lead(string $table, array $fields, array $required): array {
    $d = [];
    foreach ($fields as $f => $max) $d[$f] = clean($_POST[$f] ?? '', $max);
    foreach ($required as $r) if ($d[$r] === '') out(422, ['ok' => false, 'error' => 'Please fill in all required fields.']);
    need_email_consent($d['email']);
    $cols = implode(',', array_keys($d));
    $ph = ':' . implode(',:', array_keys($d));
    db()->prepare("INSERT INTO $table ($cols, consent_at, ip_hash) VALUES ($ph, NOW(), :ip)")->execute($d + ['ip' => ip_hash()]);
    return [(int)db()->lastInsertId(), $d];
}
function send_mail(string $to, string $subject, string $body, string $replyTo = ''): bool {
    $subject = preg_replace('/[\r\n]+/', ' ', $subject);
    $from = env('MAIL_FROM', 'no-reply@elitedev.ai');
    $reply = filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : '';
    $auto = __DIR__ . '/../vendor/autoload.php'; // composer require phpmailer/phpmailer
    if (is_file($auto) && env('SMTP_HOST') !== '') {
        require_once $auto;
        try {
            $m = new PHPMailer\PHPMailer\PHPMailer(true);
            $m->isSMTP(); $m->Host = env('SMTP_HOST'); $m->SMTPAuth = true; $m->Username = env('SMTP_USER');
            $m->Password = env('SMTP_PASS'); $m->SMTPSecure = 'tls'; $m->Port = (int)env('SMTP_PORT', '587'); $m->CharSet = 'UTF-8';
            $m->setFrom($from, 'Elite Dev'); $m->addAddress($to); if ($reply) $m->addReplyTo($reply);
            $m->Subject = $subject; $m->Body = $body;
            return $m->send();
        } catch (Throwable $e) { error_log($e->getMessage()); return false; }
    }
    return mail($to, $subject, $body, "From: Elite Dev <$from>\r\nContent-Type: text/plain; charset=UTF-8" . ($reply ? "\r\nReply-To: $reply" : ''));
}
