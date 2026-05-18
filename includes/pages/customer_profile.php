<?php
$user = require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT c.*, d.name district FROM customers c JOIN districts d ON d.id=c.district_id WHERE c.id=?');
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) { redirect($user['role'] . '/customers.php'); }
$readings = db()->prepare('SELECT * FROM meter_readings WHERE customer_id=? ORDER BY reading_date DESC');
$readings->execute([$id]);
$bills = db()->prepare('SELECT * FROM bills WHERE customer_id=? ORDER BY created_at DESC');
$bills->execute([$id]);
$payments = db()->prepare('SELECT p.*, b.bill_number FROM payments p JOIN bills b ON b.id=p.bill_id WHERE p.customer_id=? ORDER BY p.payment_date DESC');
$payments->execute([$id]);
?>
<div class="page-title">
  <div><h1 class="h3 mb-1"><?= e($customer['full_name']) ?></h1><p class="text-secondary mb-0"><?= e($customer['customer_code']) ?> | <?= e($customer['district']) ?> | <?= e($customer['house_number']) ?></p></div>
  <a class="btn btn-outline-secondary" href="customers.php">Back</a>
</div>
<div class="row g-3 mb-3">
  <div class="col-lg-4"><div class="panel h-100">
    <h2 class="h5">Profile</h2>
    <p><strong>Phone:</strong> <?= e($customer['phone']) ?></p><p><strong>Address:</strong> <?= e($customer['address']) ?></p><p><strong>Meter:</strong> <?= e($customer['meter_number']) ?></p><p><strong>Connection:</strong> <?= e($customer['connection_date']) ?></p><span class="status status-<?= e($customer['status']) ?>"><?= e($customer['status']) ?></span>
  </div></div>
  <div class="col-lg-8"><div class="panel h-100"><h2 class="h5">Water Usage History</h2><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Previous</th><th>Current</th><th>Units</th></tr></thead><tbody><?php foreach ($readings as $r): ?><tr><td><?= e($r['reading_date']) ?></td><td><?= e($r['previous_reading']) ?></td><td><?= e($r['current_reading']) ?></td><td><?= e($r['units_used']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-6"><div class="panel"><h2 class="h5">Bills</h2><div class="table-responsive"><table class="table"><thead><tr><th>Bill</th><th>Amount</th><th>Paid</th><th>Status</th></tr></thead><tbody><?php foreach ($bills as $b): ?><tr><td><?= e($b['bill_number']) ?></td><td>$<?= number_format((float)$b['amount'], 2) ?></td><td>$<?= number_format((float)$b['amount_paid'], 2) ?></td><td><span class="status status-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div></div></div>
  <div class="col-lg-6"><div class="panel"><h2 class="h5">Payment History</h2><div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Bill</th><th>Amount</th><th>Method</th></tr></thead><tbody><?php foreach ($payments as $p): ?><tr><td><?= e($p['payment_date']) ?></td><td><?= e($p['bill_number']) ?></td><td>$<?= number_format((float)$p['amount_paid'], 2) ?></td><td><?= e($p['payment_method']) ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</div>

