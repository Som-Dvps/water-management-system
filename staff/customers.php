<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('staff');
$title = 'Customers';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/pages/customers.php';
require_once __DIR__ . '/../includes/footer.php';

