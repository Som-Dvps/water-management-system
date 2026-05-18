<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$q = trim($_GET['q'] ?? '');
if (strlen($q) < 2) exit;
$like = "%$q%";
$stmt = db()->prepare("SELECT id, full_name, phone, house_number FROM customers WHERE full_name LIKE ? OR phone LIKE ? OR house_number LIKE ? OR meter_number LIKE ? LIMIT 6");
$stmt->execute([$like,$like,$like,$like]);
foreach ($stmt as $row) {
    echo '<a href="' . e(app_url(current_user()['role'] . '/customer_profile.php?id=' . $row['id'])) . '"><strong>' . e($row['full_name']) . '</strong><br><span class="text-secondary">' . e($row['phone'] . ' | ' . $row['house_number']) . '</span></a>';
}
$stmt = db()->prepare("SELECT id, bill_number, status FROM bills WHERE bill_number LIKE ? LIMIT 4");
$stmt->execute([$like]);
foreach ($stmt as $row) {
    echo '<a href="' . e(app_url('reports/bill.php?id=' . $row['id'])) . '"><strong>' . e($row['bill_number']) . '</strong><br><span class="text-secondary">Bill - ' . e($row['status']) . '</span></a>';
}

