<?php
/** Friendly database connection error page. */
$message = htmlspecialchars($dbErrorMessage ?? 'Unknown database error', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>StudySpace — Database connection</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;display:grid;place-items:center;background:#faf8f3;color:#2f2f3a;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;padding:24px}
        .box{max-width:640px;background:#fff;border:1px solid #eee9df;border-radius:24px;padding:36px;box-shadow:0 20px 60px rgba(76,64,110,.08)}
        .mark{width:52px;height:52px;border-radius:16px;display:grid;place-items:center;background:#ece7f8;font-size:26px;margin-bottom:18px}
        h1{font-size:24px;margin:0 0 10px}
        p{line-height:1.65;color:#666473;margin:0 0 14px}
        code{background:#f4f1ea;padding:3px 7px;border-radius:7px;font-size:13px}
        pre{white-space:pre-wrap;background:#fff6f4;color:#9a4b3f;padding:14px;border-radius:12px;font-size:12px;overflow:auto}
        ol{padding-left:20px;line-height:1.9;color:#55535f}
        a{color:#6c5db3}
    </style>
</head>
<body>
<div class="box">
    <div class="mark">🛠️</div>
    <h1>StudySpace could not reach the database</h1>
    <p>Start <strong>MySQL</strong> in the XAMPP Control Panel, then import <code>database.sql</code> using phpMyAdmin. The default connection expects:</p>
    <ol>
        <li>Database: <code>studyspace_db</code></li>
        <li>User: <code>root</code> with an empty password</li>
        <li>Host: <code>127.0.0.1</code>, port <code>3306</code></li>
    </ol>
    <p>If your credentials differ, set the <code>STUDYSPACE_DB_*</code> environment variables or edit <code>config/database.php</code>.</p>
    <pre><?= $message ?></pre>
</div>
</body>
</html>
