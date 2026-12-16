<?php
require __DIR__ . '/bootstrap.php';
guard('newsletter', 5);
$email = strtolower(clean($_POST['email'] ?? '', 150));
need_email_consent($email);
try {
    $s = db()->prepare('SELECT id, status, token FROM subscribers WHERE email = ?');
    $s->execute([$email]);
    $row = $s->fetch(PDO::FETCH_ASSOC);
    $token = $row['token'] ?? bin2hex(random_bytes(24));
    if (!$row) {
        db()->prepare("INSERT INTO subscribers (email, token, status, consent_at, ip_hash) VALUES (?, ?, 'pending', NOW(), ?)")->execute([$email, $token, ip_hash()]);
    } elseif ($row['status'] === 'unsubscribed') {
        $token = bin2hex(random_bytes(24));
        db()->prepare("UPDATE subscribers SET status='pending', token=?, consent_at=NOW() WHERE id=?")->execute([$token, $row['id']]);
    }
    if (!$row || $row['status'] !== 'confirmed') { // double opt-in
        send_mail($email, 'Confirm your Elite Dev subscription', "Please confirm your subscription:\n" . env('SITE_URL') . "/api/confirm.php?a=confirm&t=$token\n\nIf this was not you, ignore this email.");
    }
    // Same answer in every case, so nobody can test which emails are subscribed.
    out(200, ['ok' => true, 'message' => 'Almost done. Check your inbox to confirm your subscription.']);
} catch (Throwable $e) { error_log($e->getMessage()); out(500, ['ok' => false, 'error' => 'Something went wrong. Please try again.']); }
