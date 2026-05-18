<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('staff');
$title = 'Staff Dashboard';
$where = $user['district_id'] ? 'WHERE c.district_id=' . (int)$user['district_id'] : '';
$stats = dashboard_stats();
$todayPayments = db()->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE DATE(payment_date)=CURDATE()")->fetchColumn();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
  <div><h1 class="h3 mb-1">Staff Dashboard</h1><p class="text-secondary mb-0">Register customers, record readings, generate bills, and receive payments.</p></div>
  <div class="action-bar"><a class="btn btn-primary" href="customers.php">New Customer</a><a class="btn btn-outline-primary" href="readings.php">Record Reading</a></div>
</div>
<div class="row g-3 mb-4">
  <?php foreach ([
    ['Customers', $stats['customers'], 'bi-person-vcard'],
    ['Unpaid Bills', $stats['unpaid'], 'bi-exclamation-circle'],
    ['Today Payments', '$' . number_format((float)$todayPayments, 2), 'bi-cash'],
    ['Monthly Usage', number_format($stats['usage'], 2) . ' units', 'bi-water'],
  ] as $card): ?>
  <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div><div class="label"><?= e($card[0]) ?></div><div class="value"><?= e((string)$card[1]) ?></div></div><div class="stat-icon"><i class="bi <?= e($card[2]) ?>"></i></div></div></div>
  <?php endforeach; ?>
</div>
<div class="panel">
  <h2 class="h5 mb-3">Recent Bills</h2>
  <div class="table-responsive"><table class="table">
    <thead><tr><th>Bill</th><th>Customer</th><th>Amount</th><th>Paid</th><th>Status</th><th>Due</th></tr></thead><tbody>
    <?php
    $rows = db()->query("SELECT b.*, c.full_name FROM bills b JOIN customers c ON c.id=b.customer_id ORDER BY b.created_at DESC LIMIT 8")->fetchAll();
    foreach ($rows as $row): ?>
      <tr><td><?= e($row['bill_number']) ?></td><td><?= e($row['full_name']) ?></td><td>$<?= number_format((float)$row['amount'], 2) ?></td><td>$<?= number_format((float)$row['amount_paid'], 2) ?></td><td><span class="status status-<?= e($row['status']) ?>"><?= e($row['status']) ?></span></td><td><?= e($row['due_date']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

