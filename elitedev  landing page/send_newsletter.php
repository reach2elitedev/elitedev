<?php
// Run from the command line only:  php tools/send_newsletter.php "Subject" post.html
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../api/bootstrap.php';
[$self, $subject, $file] = $argv + [null, null, null];
if (!$subject || !$file || !is_file($file)) exit("Usage: php send_newsletter.php \"Subject\" content.txt\n");
$body = file_get_contents($file);
$n = 0;
foreach (db()->query("SELECT email, token FROM subscribers WHERE status = 'confirmed'") as $r) {
    $unsub = env('SITE_URL') . '/api/confirm.php?a=unsub&t=' . $r['token'];
    if (send_mail($r['email'], $subject, $body . "\n\n--\nUnsubscribe: $unsub")) $n++;
    usleep(300000); // 3 emails a second, kind to your mail server
}
echo "Sent to $n subscribers.\n";
