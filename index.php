<?php
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
if (!$user) {
    redirect('auth/login.php');
}
redirect($user['role'] . '/dashboard.php');

