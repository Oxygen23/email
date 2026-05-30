<?php
require_once __DIR__ . '/config.php';

$message = '';
$error = '';
$redirectUri = GOOGLE_REDIRECT_URI ?: 'http://localhost:8000/google_callback.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientId = trim($_POST['client_id'] ?? '');
    $clientSecret = trim($_POST['client_secret'] ?? '');
    $redirectUri = trim($_POST['redirect_uri'] ?? $redirectUri);

    if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
        $error = 'Jaza Client ID, Client Secret, na Redirect URI.';
    } elseif (strpos($clientId, '.apps.googleusercontent.com') === false) {
        $error = 'Client ID si sahihi. Inatakiwa kuishia na .apps.googleusercontent.com.';
    } else {
        $config = "<?php\nreturn " . var_export([
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ], true) . ";\n";

        if (file_put_contents(__DIR__ . '/google_oauth_config.php', $config, LOCK_EX) === false) {
            $error = 'Imeshindikana kuhifadhi google_oauth_config.php. Hakikisha folder ina write permission.';
        } else {
            header('Location: login.php?google_configured=1');
            exit;
        }
    }
}

$clientIdValue = $_POST['client_id'] ?? GOOGLE_CLIENT_ID;
$clientSecretValue = $_POST['client_secret'] ?? GOOGLE_CLIENT_SECRET;
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Google OAuth Setup</title>
  <link rel="stylesheet" href="asset/css/app.css">
</head>
<body class="setup-page">
  <div class="card setup-card">
    <h1>Google OAuth Setup</h1>

    <?php if ($error): ?>
      <div class="notice error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="notice info">
      Fungua Google Cloud Console, tengeneza OAuth Client ya Web application, kisha paste Client ID na Client Secret hapa.
    </div>

    <ol class="setup-steps">
      <li>Fungua <a href="https://console.cloud.google.com/apis/credentials" target="_blank">Google Cloud Credentials</a>.</li>
      <li>Bonyeza <strong>Create Credentials</strong> kisha <strong>OAuth client ID</strong>.</li>
      <li>Chagua <strong>Web application</strong>.</li>
      <li>Weka Authorized redirect URI hii: <code><?= htmlspecialchars($redirectUri) ?></code></li>
      <li>Save, copy Client ID na Client Secret, kisha ziweke hapa chini.</li>
    </ol>

    <form method="post" action="google_setup.php">
      <label>Google Client ID:<br>
        <input type="text" name="client_id" value="<?= htmlspecialchars($clientIdValue) ?>" required>
      </label>

      <label>Google Client Secret:<br>
        <span class="field-tools">
          <input id="client_secret" type="password" name="client_secret" value="<?= htmlspecialchars($clientSecretValue) ?>" required>
          <button class="ghost-button" type="button" data-toggle-password="#client_secret">Show</button>
        </span>
      </label>

      <label>Redirect URI:<br>
        <span class="field-tools">
          <input id="redirect_uri" type="text" name="redirect_uri" value="<?= htmlspecialchars($redirectUri) ?>" required>
          <button class="ghost-button" type="button" data-copy="#redirect_uri">Copy</button>
        </span>
      </label>

      <button type="submit">Hifadhi na Tumia Google Login</button>
    </form>

    <p>Baada ya kuhifadhi, rudi <a href="login.php">login.php</a> na bonyeza <strong>Endelea na Google</strong>.</p>
  </div>
  <script src="asset/javascripts/app.js"></script>
</body>
</html>
