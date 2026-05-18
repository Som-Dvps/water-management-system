<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT b.*, c.full_name, c.phone, c.house_number, c.meter_number, m.previous_reading, m.current_reading, m.units_used, t.price_per_unit FROM bills b JOIN customers c ON c.id=b.customer_id JOIN meter_readings m ON m.id=b.meter_reading_id JOIN water_tariffs t ON t.id=b.tariff_id WHERE b.id=?');
$stmt->execute([$id]);
$b = $stmt->fetch();
if (!$b) { redirect('index.php'); }
$title = 'Bill';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-title no-print"><h1 class="h3">Water Bill</h1><button class="btn btn-primary" onclick="printPage()">Print/PDF</button></div>
<div class="print-area mx-auto" style="max-width:820px">
  <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4"><div><h2 class="h4"><?= e(setting('company_name')) ?></h2><p class="mb-0"><?= e(setting('address')) ?><br><?= e(setting('contact_info')) ?></p></div><img src="<?= e(app_url(setting('company_logo','assets/images/logo.svg'))) ?>" width="76" alt="Logo"></div>
  <div class="d-flex justify-content-between mb-4"><h3 class="h5">Bill #<?= e($b['bill_number']) ?></h3><span class="status status-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></div>
  <div class="row g-3 mb-4"><div class="col-6"><strong>Customer:</strong><br><?= e($b['full_name']) ?><br><?= e($b['phone']) ?><br>House <?= e($b['house_number']) ?></div><div class="col-6"><strong>Meter:</strong><br><?= e($b['meter_number']) ?><br><strong>Due Date:</strong> <?= e($b['due_date']) ?><br><strong>Billing Period:</strong> <?= e($b['bill_month'].'/'.$b['bill_year']) ?></div></div>
  <table class="table"><thead><tr><th>Previous</th><th>Current</th><th>Units</th><th>Rate</th><th>Amount</th></tr></thead><tbody><tr><td><?= e($b['previous_reading']) ?></td><td><?= e($b['current_reading']) ?></td><td><?= e($b['units_used']) ?></td><td>$<?= number_format((float)$b['price_per_unit'],2) ?></td><td>$<?= number_format((float)$b['amount'],2) ?></td></tr></tbody></table>
  <div class="text-end fs-5"><strong>Balance: $<?= number_format((float)$b['amount'] - (float)$b['amount_paid'], 2) ?></strong></div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

