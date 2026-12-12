<?php
require_once __DIR__ . '/../includes/app.php';

if (!is_post() || !verify_csrf()) {
    redirect(is_logged_in($pdo) ? 'pages/home.php' : 'auth/login.php');
}

logout_user($pdo);
redirect('auth/login.php?logged_out=1');
