<?php
session_start();
require_once __DIR__ . '/config.php';

if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET) || empty(GOOGLE_REDIRECT_URI)) {
    header('Location: google_setup.php');
    exit;
}

$state = bin2hex(random_bytes(16));
$_SESSION['oauth2state'] = $state;

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => GOOGLE_OAUTH_SCOPE,
    'access_type' => 'offline',
    'prompt' => 'select_account consent',
    'state' => $state,
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $authUrl);
exit;
