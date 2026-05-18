<?php
$user = require_login();
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $readingId = (int)$_POST['meter_reading_id'];
    $stmt = db()->prepare('SELECT * FROM meter_readings WHERE id=?');
    $stmt->execute([$readingId]);
    $reading = $stmt->fetch();
    $tariff = active_tariff();
    if ($reading && $tariff['id']) {
        $amount = (float)$reading['units_used'] * (float)$tariff['price_per_unit'];
        $billNo = 'BILL-' . date('Ym') . '-' . str_pad((string)(db()->query('SELECT COUNT(*) FROM bills')->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
        db()->prepare('INSERT INTO bills (bill_number, customer_id, meter_reading_id, tariff_id, amount, due_date, bill_month, bill_year, generated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$billNo, $reading['customer_id'], $readingId, $tariff['id'], $amount, $_POST['due_date'], (int)$_POST['bill_month'], (int)$_POST['bill_year'], $user['id']]);
        notify('Bill generated', $billNo . ' was generated.', 'info', 'all');
        flash('success', 'Bill generated successfully.');
    }
    redirect($user['role'] . '/bills.php');
}
$readings = db()->query('SELECT m.id, c.full_name, m.units_used, m.reading_date FROM meter_readings m JOIN customers c ON c.id=m.customer_id WHERE m.id NOT IN (SELECT meter_reading_id FROM bills) ORDER BY m.reading_date DESC')->fetchAll();
$rows = db()->query('SELECT b.*, c.full_name, m.units_used FROM bills b JOIN customers c ON c.id=b.customer_id JOIN meter_readings m ON m.id=b.meter_reading_id ORDER BY b.created_at DESC')->fetchAll();
?>
<div class="page-title"><div><h1 class="h3 mb-1">Bills</h1><p class="text-secondary mb-0">Generate, track, print, and export customer water bills.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#billModal">Generate Bill</button></div>
<div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Bill</th><th>Customer</th><th>Units</th><th>Amount</th><th>Paid</th><th>Due</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $b): ?><tr><td><?= e($b['bill_number']) ?></td><td><?= e($b['full_name']) ?></td><td><?= e($b['units_used']) ?></td><td>$<?= number_format((float)$b['amount'], 2) ?></td><td>$<?= number_format((float)$b['amount_paid'], 2) ?></td><td><?= e($b['due_date']) ?></td><td><span class="status status-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('reports/bill.php?id=' . $b['id'])) ?>">Print/PDF</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="modal fade" id="billModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Generate Bill</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body">
  <label class="form-label">Unbilled Reading</label><select class="form-select mb-3" name="meter_reading_id" required><?php foreach ($readings as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['full_name'] . ' | ' . $r['units_used'] . ' units | ' . $r['reading_date']) ?></option><?php endforeach; ?></select>
  <div class="row g-3"><div class="col-6"><label class="form-label">Month</label><input class="form-control" type="number" min="1" max="12" name="bill_month" value="<?= date('n') ?>" required></div><div class="col-6"><label class="form-label">Year</label><input class="form-control" type="number" name="bill_year" value="<?= date('Y') ?>" required></div></div>
  <label class="form-label mt-3">Due Date</label><input class="form-control" type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
</div><div class="modal-footer"><button class="btn btn-primary">Generate</button></div></form></div></div>

