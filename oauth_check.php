<?php
require_once __DIR__ . '/config.php';

$mask = function($s){ if (empty($s)) return '<empty>'; $n = strlen($s); return substr($s,0,8) . str_repeat('*', max(0,$n-8)); };
?>
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><title>OAuth Config Check</title></head>
<body style="font-family:Arial;margin:20px;">
  <h1>OAuth Config Check</h1>
  <table cellpadding="6">
    <tr><td>GOOGLE_CLIENT_ID</td><td><?= htmlspecialchars($mask(GOOGLE_CLIENT_ID)) ?></td></tr>
    <tr><td>GOOGLE_CLIENT_SECRET</td><td><?= htmlspecialchars($mask(GOOGLE_CLIENT_SECRET)) ?></td></tr>
    <tr><td>GOOGLE_REDIRECT_URI</td><td><?= htmlspecialchars(GOOGLE_REDIRECT_URI) ?></td></tr>
  </table>
  <p>If values are <em>&lt;empty&gt;</em> edit <strong>config.php</strong> and restart the server.</p>
  <p>Make sure the redirect URI matches exactly (including port and path).</p>
  <p><a href="google_setup.php">Open setup instructions</a></p>
</body>
</html>
