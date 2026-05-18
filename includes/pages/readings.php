<?php
$user = require_login();
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerId = (int)$_POST['customer_id'];
    $previous = (float)$_POST['previous_reading'];
    $current = (float)$_POST['current_reading'];
    if ($current < $previous) {
        flash('danger', 'Current reading cannot be lower than previous reading.');
    } else {
        db()->prepare('INSERT INTO meter_readings (customer_id, previous_reading, current_reading, units_used, reading_date, recorded_by) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$customerId, $previous, $current, $current - $previous, $_POST['reading_date'], $user['id']]);
        flash('success', 'Meter reading recorded.');
    }
    redirect($user['role'] . '/readings.php');
}
$customers = db()->query('SELECT id, full_name, meter_number FROM customers WHERE status="active" ORDER BY full_name')->fetchAll();
$rows = db()->query('SELECT m.*, c.full_name, c.meter_number, u.full_name recorded_by_name FROM meter_readings m JOIN customers c ON c.id=m.customer_id LEFT JOIN users u ON u.id=m.recorded_by ORDER BY m.reading_date DESC, m.id DESC')->fetchAll();
?>
<div class="page-title"><div><h1 class="h3 mb-1">Meter Readings</h1><p class="text-secondary mb-0">Record monthly readings and calculate units automatically.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#readingModal">Record Reading</button></div>
<div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Customer</th><th>Meter</th><th>Previous</th><th>Current</th><th>Units</th><th>Date</th><th>Recorded By</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['meter_number']) ?></td><td><?= e($r['previous_reading']) ?></td><td><?= e($r['current_reading']) ?></td><td><?= e($r['units_used']) ?></td><td><?= e($r['reading_date']) ?></td><td><?= e($r['recorded_by_name']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="modal fade" id="readingModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Record Reading</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body">
  <label class="form-label">Customer</label><select class="form-select mb-3" name="customer_id" required><?php foreach ($customers as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['full_name'] . ' - ' . $c['meter_number']) ?></option><?php endforeach; ?></select>
  <div class="row g-3"><div class="col-6"><label class="form-label">Previous</label><input class="form-control" name="previous_reading" type="number" step="0.01" required></div><div class="col-6"><label class="form-label">Current</label><input class="form-control" name="current_reading" type="number" step="0.01" required></div></div>
  <label class="form-label mt-3">Reading Date</label><input class="form-control" type="date" name="reading_date" value="<?= date('Y-m-d') ?>" required>
</div><div class="modal-footer"><button class="btn btn-primary">Save Reading</button></div></form></div></div>

