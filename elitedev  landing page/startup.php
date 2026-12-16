<?php
require __DIR__ . '/bootstrap.php';
guard('startup', 3);
try {
    [$id, $d] = save_lead('startup_applications',
        ['name' => 100, 'email' => 150, 'startup' => 120, 'country' => 80, 'stage' => 40, 'pitch' => 3000],
        ['name', 'email', 'startup', 'country', 'pitch']);
    send_mail(env('TEAM_EMAIL'), "Startup application #$id: {$d['startup']}", "Founder: {$d['name']}\nEmail: {$d['email']}\nStartup: {$d['startup']}\nCountry: {$d['country']}\nStage: {$d['stage']}\n\n{$d['pitch']}", $d['email']);
    send_mail($d['email'], 'Your Elite Dev startup application', "Hi {$d['name']},\n\nThanks for applying. Our team will review {$d['startup']} and reply by email.\n\nElite Dev");
    out(200, ['ok' => true, 'message' => 'Thank you. We received your application and will reply by email.']);
} catch (Throwable $e) { error_log($e->getMessage()); out(500, ['ok' => false, 'error' => 'Something went wrong. Please try again.']); }
