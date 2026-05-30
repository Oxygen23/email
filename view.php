<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/model.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user = get_user_by_id($_SESSION['user_id']);
if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$message = '';
$fetchStatus = null;
$hasUsableGmailPassword = is_gmail_app_password_format($user['gmail_app_password'] ?? GMAIL_APP_PASSWORD);
$hasGoogleSend = !empty($user['google_id']) && (!empty($user['google_access_token']) || !empty($user['google_refresh_token']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_password') {
        $newPassword = normalize_gmail_app_password($_POST['gmail_app_password'] ?? '');
        if (empty($newPassword)) {
            $message = 'Tafadhali ingiza App Password ya Gmail.';
        } elseif (!is_gmail_app_password_format($newPassword)) {
            $message = 'Gmail App Password inatakiwa kuwa na herufi 16 kutoka Google. Password ya kawaida ya email haitakubaliwa.';
        } else {
            update_user_gmail_password($user['id'], $newPassword);
            $user['gmail_app_password'] = $newPassword;
            $hasUsableGmailPassword = true;
            $message = 'Gmail App Password imehifadhiwa.';
        }
    } else {
        $to = trim($_POST['to'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['body'] ?? '');

        if (empty($to)) {
            $message = 'Recipient is required.';
        } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $message = 'Recipient email si sahihi.';
        } elseif (!$hasGoogleSend && !$hasUsableGmailPassword) {
            $message = 'Ingia kwa Google au weka Gmail App Password sahihi kabla ya kutuma email.';
        } else {
            if ($hasGoogleSend) {
                $sendResult = send_via_gmail_api($user, $to, $subject, $body);
                if ($sendResult !== true && strpos($sendResult, 'Google session ime-expire') !== false) {
                    $hasGoogleSend = false;
                }
            } else {
                $sendResult = smtp_send_via_gmail($to, $subject, $body, $user['email'], $user['gmail_app_password'] ?? GMAIL_APP_PASSWORD);
            }

            if ($sendResult === true) {
                save_email($user['id'], [
                    'message_id' => null,
                    'folder' => 'SENT',
                    'sender' => $user['email'],
                    'recipients' => $to,
                    'subject' => $subject,
                    'body' => $body,
                    'sent_at' => date('Y-m-d H:i:s'),
                    'is_read' => 1,
                    'is_sent' => 1
                ]);
                $message = 'Ujumbe umetumwa kwa mafanikio.';
            } else {
                $message = 'Send error: ' . $sendResult;
            }
        }
    }
}

if ($hasUsableGmailPassword && function_exists('imap_open')) {
    $fetchStatus = fetch_gmail_messages($user);
    if (is_string($fetchStatus)) {
        $message = $message ? $message . ' | Fetch error: ' . $fetchStatus : 'Fetch error: ' . $fetchStatus;
    } else {
        if (empty($message)) {
            $message = 'Fetched new messages: ' . $fetchStatus;
        }
    }
} elseif (!function_exists('imap_open')) {
    if (empty($message)) {
        $message = 'IMAP is not enabled. Inbox is unavailable until extension=imap is enabled in php.ini.';
    }
}

$inboxMessages = get_messages($user['id'], 'INBOX');
$sentMessages = get_messages($user['id'], 'SENT');
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Gmail Email System</title>
  <link rel="stylesheet" href="asset/css/app.css">
</head>
<body class="app-page">
  <main class="app-shell">
  <div class="app-header">
    <div>
      <h1>Gmail Email System</h1>
      <div class="helper-text"><?= $hasGoogleSend ? 'Google API mode' : 'SMTP fallback mode' ?></div>
    </div>
    <div class="account-box">
      <div>Umeingia kama: <strong><?= htmlspecialchars($user['email']) ?></strong></div>
      <div><a href="login.php?action=logout">Toka</a></div>
    </div>
  </div>

  <?php if ($message): ?>
    <p class="notice <?= (strpos($message, 'error') !== false || strpos($message, 'IMAP') !== false) ? 'error' : 'success' ?>"><?= htmlspecialchars($message) ?></p>
  <?php endif; ?>

  <h2>Tuma Barua</h2>
  <?php if ($hasGoogleSend): ?>
    <p class="notice info">Umeingia kwa Google. Email itatumwa moja kwa moja kupitia Gmail API.</p>
  <?php elseif (!$hasUsableGmailPassword): ?>
    <p class="notice info">Ili email ifike, bonyeza Endelea na Google kwenye login au weka Gmail App Password sahihi ya herufi 16.</p>
  <?php endif; ?>
  <form method="post" action="view.php">
    <label>Kwa: <input type="email" name="to" required></label>
    <label>Meerudisho: <input type="text" name="subject"></label>
    <label>Ujumbe:<br><textarea name="body" rows="8" data-count="#body_count"></textarea></label>
    <div id="body_count" class="char-count">0 characters</div>
    <button type="submit" <?= (!$hasGoogleSend && !$hasUsableGmailPassword) ? 'disabled title="Ingia kwa Google au weka Gmail App Password sahihi kwanza"' : '' ?>>Tuma</button>
  </form>

  <?php if ($hasGoogleSend): ?>
    <p><a href="login.php?action=logout">Toka</a> kisha bonyeza <strong>Endelea na Google</strong> kama Google ikiomba ruhusa mpya ya kutuma email.</p>
  <?php endif; ?>

  <h2><?= !$hasUsableGmailPassword ? 'Weka Gmail App Password' : 'Badilisha Gmail App Password' ?></h2>
  <p class="notice info">Tumia App Password kutoka Google Account ya <?= htmlspecialchars($user['email']) ?>. Usitumie password ya kawaida ya Gmail wala password ya MySQL.</p>
  <form method="post" action="view.php">
    <label>Gmail App Password:<br>
      <span class="field-tools">
        <input id="view_gmail_app_password" type="password" name="gmail_app_password" required>
        <button class="ghost-button" type="button" data-toggle-password="#view_gmail_app_password">Show</button>
      </span>
    </label>
    <input type="hidden" name="action" value="update_password">
    <button type="submit"><?= !$hasUsableGmailPassword ? 'Hifadhi App Password' : 'Update App Password' ?></button>
  </form>

  <h2>Barua Zilizotumwa (SENT)</h2>
  <?php if (empty($sentMessages)): ?>
    <p class="empty">Hakuna barua iliyotumwa bado.</p>
  <?php else: ?>
    <?php foreach ($sentMessages as $email): ?>
      <div class="message-item">
        <strong class="sent-indicator">Sent: <?= htmlspecialchars($email['subject'] ?: '(No Subject)') ?></strong>
        <div><strong>Kwa:</strong> <?= htmlspecialchars($email['recipients']) ?></div>
        <div><strong>Tarehe:</strong> <?= htmlspecialchars($email['sent_at']) ?></div>
        <div><?= nl2br(htmlspecialchars(substr($email['body'], 0, 200))) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <h2>Inbox (Kupokelea Barua)</h2>
  <?php if (!function_exists('imap_open')): ?>
    <p class="notice info">IMAP extension si enabled. Ili kupokea barua, washa `extension=imap` kwenye php.ini na anzisha tena server.</p>
  <?php elseif (empty($inboxMessages)): ?>
    <p class="empty">Hakuna barua kwenye Inbox kwa sasa.</p>
  <?php else: ?>
    <?php foreach ($inboxMessages as $email): ?>
      <div class="message-item">
        <strong><?= htmlspecialchars($email['subject'] ?: '(No Subject)') ?></strong>
        <div><strong>Kutoka:</strong> <?= htmlspecialchars($email['sender']) ?></div>
        <div><strong>Kwa:</strong> <?= htmlspecialchars($email['recipients']) ?></div>
        <div><strong>Tarehe:</strong> <?= htmlspecialchars($email['sent_at']) ?></div>
        <div><?= nl2br(htmlspecialchars(substr($email['body'], 0, 300))) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
  </main>
  <script src="asset/javascripts/app.js"></script>
</body>
</html>
