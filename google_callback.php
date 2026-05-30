<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/model.php';

if (empty($_GET['code']) || empty($_GET['state']) || empty($_SESSION['oauth2state']) || $_GET['state'] !== $_SESSION['oauth2state']) {
    unset($_SESSION['oauth2state']);
    header('Location: login.php?mode=login');
    exit;
}

if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET) || empty(GOOGLE_REDIRECT_URI)) {
    die('Google OAuth is not configured.');
}

$tokenUrl = 'https://oauth2.googleapis.com/token';
$postData = http_build_query([
    'code' => $_GET['code'],
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code',
]);

$options = [
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n" .
                    "Accept: application/json\r\n",
        'content' => $postData,
        'timeout' => 30,
    ],
];

$context = stream_context_create($options);
$response = file_get_contents($tokenUrl, false, $context);
if ($response === false) {
    die('Google token exchange failed.');
}

$data = json_decode($response, true);
if (empty($data['access_token'])) {
    die('Google token response missing access token.');
}

$userInfoUrl = 'https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . urlencode($data['access_token']);
$userInfo = file_get_contents($userInfoUrl);
if ($userInfo === false) {
    die('Failed to fetch Google user profile.');
}

$userData = json_decode($userInfo, true);
if (empty($userData['email']) || empty($userData['id'])) {
    die('Google user profile is incomplete.');
}

$user = get_user_by_google_id($userData['id']);
if (!$user) {
    $user = get_user_by_email($userData['email']);
    if ($user) {
        link_google_account($user['id'], $userData['id']);
        $user = get_user_by_id($user['id']);
    } else {
        $userId = create_user($userData['email'], bin2hex(random_bytes(8)), $userData['name'] ?? null, null);
        link_google_account($userId, $userData['id']);
        $user = get_user_by_id($userId);
    }
}

save_google_tokens($user['id'], $data);
$_SESSION['user_id'] = $user['id'];
unset($_SESSION['oauth2state']);
header('Location: view.php');
exit;
