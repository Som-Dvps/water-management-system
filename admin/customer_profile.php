<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
$title = 'Customer Profile';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/pages/customer_profile.php';
require_once __DIR__ . '/../includes/footer.php';

