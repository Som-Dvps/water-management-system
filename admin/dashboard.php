<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('admin');
$title = 'Admin Dashboard';
$stats = dashboard_stats();
$income = db()->query("SELECT DATE_FORMAT(payment_date, '%b') label, SUM(amount_paid) total FROM payments GROUP BY YEAR(payment_date), MONTH(payment_date) ORDER BY MIN(payment_date)")->fetchAll();
$usage = db()->query("SELECT d.name label, COALESCE(SUM(m.units_used),0) total FROM districts d LEFT JOIN customers c ON c.district_id=d.id LEFT JOIN meter_readings m ON m.customer_id=c.id GROUP BY d.id")->fetchAll();
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-title">
  <div><h1 class="h3 mb-1">Admin Dashboard</h1><p class="text-secondary mb-0">Company analytics, billing status, and operations overview.</p></div>
  <a class="btn btn-primary" href="customers.php"><i class="bi bi-plus-lg me-1"></i> Add Customer</a>
</div>
<div class="row g-3 mb-4">
  <?php foreach ([
    ['Total Customers', $stats['customers'], 'bi-person-vcard'],
    ['Total Staff', $stats['staff'], 'bi-people'],
    ['Total Bills', $stats['bills'], 'bi-receipt'],
    ['Total Payments', '$' . number_format($stats['payments'], 2), 'bi-credit-card'],
    ['Unpaid Bills', $stats['unpaid'], 'bi-exclamation-circle'],
    ['Monthly Income', '$' . number_format($stats['monthly_income'], 2), 'bi-graph-up-arrow'],
    ['Water Usage', number_format($stats['usage'], 2) . ' units', 'bi-water'],
  ] as $card): ?>
  <div class="col-12 col-sm-6 col-xl-3"><div class="stat-card"><div><div class="label"><?= e($card[0]) ?></div><div class="value"><?= e((string)$card[1]) ?></div></div><div class="stat-icon"><i class="bi <?= e($card[2]) ?>"></i></div></div></div>
  <?php endforeach; ?>
</div>
<div class="row g-3">
  <div class="col-lg-7"><div class="panel chart-box"><h2 class="h6">Monthly Income</h2><canvas id="incomeChart"></canvas></div></div>
  <div class="col-lg-5"><div class="panel chart-box"><h2 class="h6">Consumption by District</h2><canvas id="usageChart"></canvas></div></div>
</div>
<script>
window.chartData = {
  incomeLabels: <?= json_encode(array_column($income, 'label')) ?>,
  incomeValues: <?= json_encode(array_map('floatval', array_column($income, 'total'))) ?>,
  usageLabels: <?= json_encode(array_column($usage, 'label')) ?>,
  usageValues: <?= json_encode(array_map('floatval', array_column($usage, 'total'))) ?>
};
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

