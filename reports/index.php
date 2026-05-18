<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$title = 'Reports';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$type = $_GET['type'] ?? 'payments';
$params = [$from . ' 00:00:00', $to . ' 23:59:59'];
if ($type === 'unpaid') {
    $stmt = db()->prepare("SELECT b.bill_number, c.full_name, b.amount, b.amount_paid, b.due_date, b.status FROM bills b JOIN customers c ON c.id=b.customer_id WHERE b.status IN ('unpaid','partial','overdue') ORDER BY b.due_date");
    $stmt->execute();
    $rows = $stmt->fetchAll();
} elseif ($type === 'consumption') {
    $stmt = db()->prepare("SELECT c.full_name, d.name district, m.units_used, m.reading_date FROM meter_readings m JOIN customers c ON c.id=m.customer_id JOIN districts d ON d.id=c.district_id WHERE m.reading_date BETWEEN ? AND ? ORDER BY m.reading_date DESC");
    $stmt->execute([$from, $to]);
    $rows = $stmt->fetchAll();
} elseif ($type === 'districts') {
    $rows = db()->query('SELECT d.name district, COUNT(c.id) customers FROM districts d LEFT JOIN customers c ON c.district_id=d.id GROUP BY d.id ORDER BY d.name')->fetchAll();
} else {
    $stmt = db()->prepare("SELECT p.payment_number, c.full_name, b.bill_number, p.amount_paid, p.payment_method, p.payment_date FROM payments p JOIN customers c ON c.id=p.customer_id JOIN bills b ON b.id=p.bill_id WHERE p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date DESC");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-title no-print"><div><h1 class="h3 mb-1">Reports</h1><p class="text-secondary mb-0">Daily payments, monthly income, unpaid bills, consumption, customers by district, and staff activity.</p></div><div class="action-bar"><button class="btn btn-outline-primary" onclick="window.print()">Print/PDF</button><button class="btn btn-outline-success" id="exportCsv">Export Excel</button></div></div>
<form class="panel row g-3 mb-3 no-print">
  <div class="col-md-3"><label class="form-label">Report</label><select class="form-select" name="type"><option value="payments" <?= $type==='payments'?'selected':'' ?>>Payments / Income</option><option value="unpaid" <?= $type==='unpaid'?'selected':'' ?>>Unpaid Bills</option><option value="consumption" <?= $type==='consumption'?'selected':'' ?>>Water Consumption</option><option value="districts" <?= $type==='districts'?'selected':'' ?>>Customers by District</option></select></div>
  <div class="col-md-3"><label class="form-label">From</label><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-md-3"><label class="form-label">To</label><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-3 d-flex align-items-end"><button class="btn btn-primary w-100">Run Report</button></div>
</form>
<div class="panel">
  <div class="d-flex justify-content-between mb-3"><h2 class="h5 mb-0"><?= e(ucwords(str_replace('_', ' ', $type))) ?> Report</h2><span><?= e($from) ?> to <?= e($to) ?></span></div>
  <div class="table-responsive"><table class="table" id="reportTable"><thead><tr><?php foreach (array_keys($rows[0] ?? ['No data' => '']) as $head): ?><th><?= e(ucwords(str_replace('_',' ',$head))) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($rows as $row): ?><tr><?php foreach ($row as $value): ?><td><?= e((string)$value) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div>
</div>
<script>
document.getElementById('exportCsv')?.addEventListener('click', () => {
  const rows = [...document.querySelectorAll('#reportTable tr')].map(tr => [...tr.children].map(td => `"${td.innerText.replaceAll('"','""')}"`).join(',')).join('\n');
  const link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob([rows], {type: 'text/csv'}));
  link.download = 'water-report.csv';
  link.click();
});
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

