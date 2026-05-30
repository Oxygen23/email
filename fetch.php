<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/model.php';

$user = get_or_create_user(GMAIL_USER, 'Local Gmail');
$result = fetch_gmail_messages($user);

if (is_string($result)) {
    echo "Error: {$result}";
} else {
    echo "Fetched and saved {$result} messages.";
}
