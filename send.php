<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/model.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo 'Form must be submitted by POST.';
    exit;
}

$to = trim($_POST['to'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$body = trim($_POST['body'] ?? '');

if (empty($to)) {
    echo 'Recipient required.';
    exit;
}

$result = smtp_send_via_gmail($to, $subject, $body);
if ($result !== true) {
    echo "Send failed: {$result}";
    exit;
}

$user = get_or_create_user(GMAIL_USER, 'Local Gmail');
save_email($user['id'], [
    'message_id' => null,
    'folder' => 'SENT',
    'sender' => GMAIL_USER,
    'recipients' => $to,
    'subject' => $subject,
    'body' => $body,
    'sent_at' => date('Y-m-d H:i:s'),
    'is_read' => 1,
    'is_sent' => 1
]);

echo 'Message sent successfully.';
