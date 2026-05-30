<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/model.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: login.php');
    exit;
}

if (!empty($_SESSION['user_id'])) {
    header('Location: view.php');
    exit;
}

$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';
$message = '';
$googleConfigured = !empty(GOOGLE_CLIENT_ID) && !empty(GOOGLE_CLIENT_SECRET) && !empty(GOOGLE_REDIRECT_URI);

if (isset($_GET['google_configured'])) {
    $message = 'Google imehifadhiwa. Sasa bonyeza Endelea na Google.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = ($_POST['action'] ?? '') === 'register' ? 'register' : 'login';
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($mode === 'register') {
        $name = trim($_POST['name'] ?? '');
        $confirm = trim($_POST['confirm_password'] ?? '');
        $gmailAppPassword = trim($_POST['gmail_app_password'] ?? '');

        if (empty($email) || empty($password) || empty($confirm) || empty($gmailAppPassword)) {
            $message = 'Tafadhali jaza barua pepe, nywila, na app password ya Gmail.';
        } elseif ($password !== $confirm) {
            $message = 'Nywila haifanani. Jaribu tena.';
        } elseif (get_user_by_email($email)) {
            $message = 'Barua pepe tayari imebadilishwa. Ingia au tumia barua pepe nyingine.';
        } else {
            $userId = create_user($email, $password, $name ?: null, $gmailAppPassword);
            $_SESSION['user_id'] = $userId;
            header('Location: view.php');
            exit;
        }
    } else {
        if (empty($email) || empty($password)) {
            $message = 'Tafadhali ingiza barua pepe na nywila.';
        } else {
            $user = get_user_by_email($email);
            if (!$user || !password_verify($password, $user['password_hash'])) {
                $message = 'Barua pepe au nywila si sahihi.';
            } else {
                $_SESSION['user_id'] = $user['id'];
                header('Location: view.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $mode === 'register' ? 'Jisajili' : 'Ingia' ?></title>
    <link rel="stylesheet" href="asset/css/app.css">
</head>
<body class="auth-page">
    <div class="card">
        <h1><?= $mode === 'register' ? 'Jisajili' : 'Ingia' ?></h1>
        <?php if ($message): ?>
            <div class="message <?= isset($_GET['google_configured']) ? '' : 'error' ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php?mode=<?= $mode ?>">
            <?php if ($mode === 'register'): ?>
                <label>Jina (hiari):<br><input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"></label>
            <?php endif; ?>
            <label>Barua pepe:<br><input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"></label>
            <label>Nywila:<br>
                <span class="field-tools">
                    <input id="password" type="password" name="password" required>
                    <button class="ghost-button" type="button" data-toggle-password="#password">Show</button>
                </span>
            </label>
            <?php if ($mode === 'register'): ?>
                <label>Thibitisha nywila:<br>
                    <span class="field-tools">
                        <input id="confirm_password" type="password" name="confirm_password" required>
                        <button class="ghost-button" type="button" data-toggle-password="#confirm_password">Show</button>
                    </span>
                </label>
                <label>Gmail App Password:<br>
                    <span class="field-tools">
                        <input id="gmail_app_password" type="password" name="gmail_app_password" required>
                        <button class="ghost-button" type="button" data-toggle-password="#gmail_app_password">Show</button>
                    </span>
                </label>
                <small class="helper-text">Ingiza App Password ya Gmail (Google 2FA inahitajika).</small>
            <?php endif; ?>
            <input type="hidden" name="action" value="<?= $mode ?>">
            <button type="submit"><?= $mode === 'register' ? 'Jisajili' : 'Ingia' ?></button>
        </form>

        <div class="google-area">
            <a class="google-button" href="<?= $googleConfigured ? 'google_login.php' : 'google_setup.php' ?>">Endelea na Google</a>
            <?php if (!$googleConfigured): ?>
                <p class="helper-text">Google bado haijawekwa kwenye config.php.</p>
            <?php endif; ?>
        </div>

        <div class="switch">
            <?php if ($mode === 'register'): ?>
                Una akaunti? <a href="login.php?mode=login">Ingia hapa</a>.
            <?php else: ?>
                Hana akaunti? <a href="login.php?mode=register">Jisajili hapa</a>.
            <?php endif; ?>
        </div>
    </div>
    <script src="asset/javascripts/app.js"></script>
</body>
</html>
