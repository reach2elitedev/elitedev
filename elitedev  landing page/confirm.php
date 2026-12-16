<?php
require __DIR__ . '/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
$a = $_GET['a'] ?? ''; $t = $_GET['t'] ?? '';
$msg = 'This link is not valid.';
if (preg_match('/^[a-f0-9]{48}$/', $t) && in_array($a, ['confirm', 'unsub'], true)) {
    $st = $a === 'confirm' ? 'confirmed' : 'unsubscribed';
    $u = db()->prepare('UPDATE subscribers SET status = ? WHERE token = ?');
    $u->execute([$st, $t]);
    if ($u->rowCount() || db()->query("SELECT 1 FROM subscribers WHERE token = " . db()->quote($t) . " AND status = " . db()->quote($st))->fetchColumn())
        $msg = $a === 'confirm' ? 'Thank you. Your subscription is confirmed.' : 'You are unsubscribed. We will not email you again.';
}
echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Elite Dev</title><body style="font-family:system-ui;text-align:center;padding:15vh 24px;color:#0a1628"><h1 style="color:#1d4ed8">Elite Dev</h1><p style="font-size:20px">' . $msg . '</p><p><a href="/">Back to the website</a></p>';
