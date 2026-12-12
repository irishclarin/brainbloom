<?php
require_once __DIR__ . '/includes/app.php';

if (current_user($pdo)) {
    redirect('pages/home.php');
}
redirect('auth/login.php');
