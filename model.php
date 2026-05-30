<?php
require_once __DIR__ . '/config.php';

function create_user($email, $password, $name = null, $gmail_app_password = null)
{
    $db = get_db();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare('INSERT INTO users (email, password_hash, name, gmail_app_password) VALUES (?, ?, ?, ?)');
    $stmt->execute([$email, $hash, $name, $gmail_app_password]);
    return $db->lastInsertId();
}

function get_user_by_email($email)
{
    $db = get_db();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_user_by_id($id)
{
    $db = get_db();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function get_user_by_google_id($google_id)
{
    $db = get_db();
    $stmt = $db->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1');
    $stmt->execute([$google_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function link_google_account($user_id, $google_id)
{
    $db = get_db();
    $stmt = $db->prepare('UPDATE users SET google_id = ? WHERE id = ?');
    $stmt->execute([$google_id, $user_id]);
}

function ensure_google_oauth_columns()
{
    static $done = false;
    if ($done) {
        return;
    }

    $db = get_db();
    $columns = [
        'google_access_token' => 'TEXT DEFAULT NULL',
        'google_refresh_token' => 'TEXT DEFAULT NULL',
        'google_token_expires_at' => 'DATETIME DEFAULT NULL',
    ];

    foreach ($columns as $column => $definition) {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute(['users', $column]);
        if ((int) $stmt->fetchColumn() === 0) {
            $db->exec("ALTER TABLE users ADD COLUMN {$column} {$definition}");
        }
    }

    $done = true;
}

function save_google_tokens($user_id, $tokenData)
{
    ensure_google_oauth_columns();

    $accessToken = $tokenData['access_token'] ?? null;
    $refreshToken = $tokenData['refresh_token'] ?? null;
    $expiresIn = (int) ($tokenData['expires_in'] ?? 3600);
    $expiresAt = date('Y-m-d H:i:s', time() + max(60, $expiresIn - 60));

    if (empty($accessToken)) {
        return;
    }

    $db = get_db();
    if (!empty($refreshToken)) {
        $stmt = $db->prepare(
            'UPDATE users SET google_access_token = ?, google_refresh_token = ?, google_token_expires_at = ? WHERE id = ?'
        );
        $stmt->execute([$accessToken, $refreshToken, $expiresAt, $user_id]);
    } else {
        $stmt = $db->prepare(
            'UPDATE users SET google_access_token = ?, google_token_expires_at = ? WHERE id = ?'
        );
        $stmt->execute([$accessToken, $expiresAt, $user_id]);
    }
}

function email_exists_by_messageid($user_id, $message_id)
{
    if (empty($message_id)) return false;
    $db = get_db();
    $stmt = $db->prepare('SELECT id FROM emails WHERE user_id = ? AND message_id = ? LIMIT 1');
    $stmt->execute([$user_id, $message_id]);
    return (bool)$stmt->fetchColumn();
}

function save_email($user_id, $data)
{
    $db = get_db();
    $stmt = $db->prepare('INSERT INTO emails (user_id, message_id, folder, sender, recipients, subject, body, sent_at, is_read, is_sent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $user_id,
        $data['message_id'] ?? null,
        $data['folder'] ?? 'INBOX',
        $data['sender'] ?? null,
        $data['recipients'] ?? null,
        $data['subject'] ?? null,
        $data['body'] ?? null,
        $data['sent_at'] ?? null,
        $data['is_read'] ?? 0,
        $data['is_sent'] ?? 0
    ]);
    return $db->lastInsertId();
}

function get_or_create_user($email, $name = 'Local Gmail')
{
    $user = get_user_by_email($email);
    if ($user) {
        return $user;
    }
    $userId = create_user($email, bin2hex(random_bytes(4)), $name);
    return get_user_by_email($email);
}

function get_messages($user_id, $folder = null)
{
    $db = get_db();
    if ($folder) {
        $stmt = $db->prepare('SELECT * FROM emails WHERE user_id = ? AND folder = ? ORDER BY sent_at DESC, created_at DESC');
        $stmt->execute([$user_id, $folder]);
    } else {
        $stmt = $db->prepare('SELECT * FROM emails WHERE user_id = ? ORDER BY sent_at DESC, created_at DESC');
        $stmt->execute([$user_id]);
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function normalize_gmail_app_password($password)
{
    return preg_replace('/\s+/', '', (string) $password);
}

function is_gmail_app_password_format($password)
{
    return (bool) preg_match('/^[A-Za-z0-9]{16}$/', normalize_gmail_app_password($password));
}

function smtp_read_response($fp)
{
    $data = '';
    while ($line = fgets($fp, 512)) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtp_dot_stuff($message)
{
    return preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $message));
}

function base64url_encode($data)
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function refresh_google_access_token($user)
{
    if (empty($user['google_refresh_token']) || empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
        return null;
    }

    $postData = http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'refresh_token' => $user['google_refresh_token'],
        'grant_type' => 'refresh_token',
    ]);

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
            'content' => $postData,
            'timeout' => 30,
        ],
    ]);

    $response = @file_get_contents('https://oauth2.googleapis.com/token', false, $context);
    if ($response === false) {
        return null;
    }

    $data = json_decode($response, true);
    if (empty($data['access_token'])) {
        return null;
    }

    save_google_tokens($user['id'], $data);
    return $data['access_token'];
}

function get_google_access_token($user)
{
    if (empty($user['google_access_token'])) {
        return refresh_google_access_token($user);
    }

    $expiresAt = strtotime($user['google_token_expires_at'] ?? '');
    if (!$expiresAt || $expiresAt <= time()) {
        return refresh_google_access_token($user);
    }

    return $user['google_access_token'];
}

function send_via_gmail_api($user, $to, $subject, $body)
{
    if (empty($user['google_id'])) {
        return 'Ingia kwa Google kwanza ili kutuma email moja kwa moja.';
    }

    if (!filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        return 'Sender email si sahihi.';
    }

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return 'Recipient email si sahihi.';
    }

    $accessToken = get_google_access_token($user);
    if (empty($accessToken)) {
        return 'Google session ime-expire. Toka kisha bonyeza Endelea na Google tena.';
    }

    $headers = [];
    $headers[] = 'From: ' . $user['email'];
    $headers[] = 'To: ' . $to;
    $headers[] = 'Subject: ' . $subject;
    $headers[] = 'Date: ' . date(DATE_RFC2822);
    $headers[] = 'Message-ID: <' . bin2hex(random_bytes(16)) . '@gmail-api-local>';
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';
    $headers[] = '';
    $message = implode("\r\n", $headers) . "\r\n" . $body;

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Authorization: Bearer {$accessToken}\r\nContent-Type: application/json\r\nAccept: application/json\r\n",
            'content' => json_encode(['raw' => base64url_encode($message)]),
            'timeout' => 30,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', false, $context);
    $statusLine = $http_response_header[0] ?? '';
    if ($response === false || strpos($statusLine, ' 2') === false) {
        $data = json_decode((string) $response, true);
        $error = $data['error']['message'] ?? $statusLine ?: 'Unknown Gmail API error.';
        return 'Gmail API send failed: ' . $error;
    }

    return true;
}

function smtp_send_via_gmail($to, $subject, $body, $from = GMAIL_USER, $appPassword = GMAIL_APP_PASSWORD)
{
    $authUser = GMAIL_USER ?: $from;
    $appPassword = normalize_gmail_app_password($appPassword);

    if (empty($authUser)) {
        return 'Missing Gmail user for SMTP authentication.';
    }

    if (!filter_var($authUser, FILTER_VALIDATE_EMAIL)) {
        return 'Gmail account email is invalid: ' . $authUser;
    }

    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return 'Sender email is invalid: ' . $from;
    }

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return 'Recipient email is invalid: ' . $to;
    }

    if (!is_gmail_app_password_format($appPassword)) {
        return 'Gmail App Password lazima iwe herufi 16 kutoka Google. Password ya kawaida ya email haitatuma.';
    }

    $server = 'smtp.gmail.com';
    $port = 587;
    $timeout = 30;
    $sslOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true,
        ],
    ];
    $context = stream_context_create($sslOptions);
    $fp = stream_socket_client("tcp://{$server}:{$port}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) {
        return "Connection failed: {$errno} {$errstr}";
    }

    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '220') {
        fclose($fp);
        return "SMTP connect failed: {$response}";
    }

    fwrite($fp, "EHLO localhost\r\n");
    $response = smtp_read_response($fp);
    if (substr($response, 0, 3) !== '250') {
        fclose($fp);
        return "EHLO failed: {$response}";
    }

    fwrite($fp, "STARTTLS\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '220') {
        fclose($fp);
        return "STARTTLS failed: {$response}";
    }

    if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($fp);
        return 'TLS handshake failed';
    }

    fwrite($fp, "EHLO localhost\r\n");
    $response = smtp_read_response($fp);
    if (substr($response, 0, 3) !== '250') {
        fclose($fp);
        return "EHLO after TLS failed: {$response}";
    }

    fwrite($fp, "AUTH LOGIN\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '334') {
        fclose($fp);
        return "AUTH LOGIN failed: {$response}";
    }

    fwrite($fp, base64_encode($authUser) . "\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '334') {
        fclose($fp);
        return "Username not accepted: {$response}";
    }

    fwrite($fp, base64_encode($appPassword) . "\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '235') {
        fclose($fp);
        if (strpos($response, '535-5.7.8') !== false || strpos($response, '535 5.7.8') !== false) {
            return 'Gmail imekataa login. Tumia Gmail App Password sahihi ya akaunti ' . $authUser . ', sio password ya kawaida ya Gmail wala password ya MySQL.';
        }
        return "Authentication failed: {$response}";
    }

    fwrite($fp, "MAIL FROM:<{$from}>\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '250') {
        fclose($fp);
        return "MAIL FROM failed: {$response}";
    }

    fwrite($fp, "RCPT TO:<{$to}>\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '250' && substr($response, 0, 3) !== '251') {
        fclose($fp);
        return "RCPT TO failed: {$response}";
    }

    fwrite($fp, "DATA\r\n");
    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '354') {
        fclose($fp);
        return "DATA command failed: {$response}";
    }

    $headers = [];
    $headers[] = "From: {$from}";
    $headers[] = "To: {$to}";
    $headers[] = "Subject: {$subject}";
    $headers[] = 'Date: ' . date(DATE_RFC2822);
    $headers[] = 'Message-ID: <' . bin2hex(random_bytes(16)) . '@localhost>';
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-Type: text/html; charset=UTF-8';
    $headers[] = 'Content-Transfer-Encoding: 8bit';
    $headers[] = '';

    $message = implode("\r\n", $headers) . "\r\n" . smtp_dot_stuff($body) . "\r\n.\r\n";
    fwrite($fp, $message);

    $response = fgets($fp, 512);
    if (substr($response, 0, 3) !== '250') {
        fclose($fp);
        return "Send failed: {$response}";
    }

    fwrite($fp, "QUIT\r\n");
    fclose($fp);
    return true;
}

function update_user_gmail_password($user_id, $password)
{
    $password = normalize_gmail_app_password($password);
    $db = get_db();
    $stmt = $db->prepare('UPDATE users SET gmail_app_password = ? WHERE id = ?');
    $stmt->execute([$password, $user_id]);
}

function fetch_gmail_messages($user)
{
    if (!function_exists('imap_open')) {
        return 'PHP IMAP extension is not enabled. Enable the imap extension in php.ini.';
    }

    $user_id = $user['id'];
    $mailbox = GMAIL_IMAP;
    $username = $user['email'] ?? GMAIL_USER;
    $password = normalize_gmail_app_password($user['gmail_app_password'] ?? GMAIL_APP_PASSWORD);

    $inbox = @imap_open($mailbox, $username, $password);
    if (!$inbox) {
        return 'Cannot connect to IMAP server: ' . imap_last_error();
    }

    $messages = imap_search($inbox, 'ALL');
    if (!$messages) {
        imap_close($inbox);
        return 0;
    }

    rsort($messages);
    $count = 0;
    foreach ($messages as $msgno) {
        $header = imap_headerinfo($inbox, $msgno);
        $message_id = $header->message_id ?? null;
        if ($message_id && email_exists_by_messageid($user_id, $message_id)) {
            continue;
        }

        $body = imap_fetchbody($inbox, $msgno, '1.1');
        if (empty($body)) {
            $body = imap_fetchbody($inbox, $msgno, '1');
        }
        if (empty($body)) {
            $body = imap_body($inbox, $msgno);
        }
        if (empty($body)) {
            $body = '(no body)';
        }

        $from = $header->fromaddress ?? null;
        if (empty($from) && !empty($header->from[0])) {
            $from = ($header->from[0]->mailbox ?? '') . '@' . ($header->from[0]->host ?? '');
        }
        $to = $header->toaddress ?? null;
        $subject = imap_utf8($header->subject ?? '');
        $date = date('Y-m-d H:i:s', strtotime($header->date ?? 'now'));

        save_email($user_id, [
            'message_id' => $message_id,
            'folder' => 'INBOX',
            'sender' => $from,
            'recipients' => $to,
            'subject' => $subject,
            'body' => $body,
            'sent_at' => $date,
            'is_read' => 0,
            'is_sent' => 0
        ]);
        $count++;
    }

    imap_close($inbox);
    return $count;
}
