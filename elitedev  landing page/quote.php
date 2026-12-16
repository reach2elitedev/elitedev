<?php
require __DIR__ . '/bootstrap.php';
guard('quote', 5);
try {
    [$id, $d] = save_lead('quotes',
        ['name' => 100, 'email' => 150, 'company' => 120, 'country' => 80, 'service' => 60, 'budget' => 60, 'timeline' => 60, 'message' => 3000],
        ['name', 'email', 'service', 'message']);
    $ref = 'Q-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
    send_mail(env('TEAM_EMAIL'), "New quote request $ref", "Name: {$d['name']}\nEmail: {$d['email']}\nCompany: {$d['company']}\nCountry: {$d['country']}\nService: {$d['service']}\nBudget: {$d['budget']}\nTimeline: {$d['timeline']}\n\n{$d['message']}", $d['email']);
    send_mail($d['email'], "We got your quote request ($ref)", "Hi {$d['name']},\n\nThank you for contacting Elite Dev. Your reference is $ref. We will reply within 1 working day.\n\nElite Dev");
    out(200, ['ok' => true, 'message' => "Thank you. Your reference is $ref. We will reply within 1 working day."]);
} catch (Throwable $e) { error_log($e->getMessage()); out(500, ['ok' => false, 'error' => 'Something went wrong. Please message us on WhatsApp.']); }
