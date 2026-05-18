<?php
$user = require_login();
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $billId = (int)$_POST['bill_id'];
    $bill = db()->prepare('SELECT * FROM bills WHERE id=?');
    $bill->execute([$billId]);
    $bill = $bill->fetch();
    $amount = (float)$_POST['amount_paid'];
    if ($bill && $amount > 0) {
        $payNo = 'PAY-' . date('Ym') . '-' . str_pad((string)(db()->query('SELECT COUNT(*) FROM payments')->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
        db()->prepare('INSERT INTO payments (payment_number, customer_id, bill_id, amount_paid, payment_method, transaction_number, payment_date, received_by) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)')
            ->execute([$payNo, $bill['customer_id'], $billId, $amount, $_POST['payment_method'], trim($_POST['transaction_number'] ?? ''), $user['id']]);
        db()->prepare('UPDATE bills SET amount_paid = amount_paid + ? WHERE id=?')->execute([$amount, $billId]);
        update_bill_status($billId);
        notify('New payment received', $payNo . ' payment was recorded.', 'success', 'admin');
        flash('success', 'Payment received.');
        redirect('reports/receipt.php?payment=' . urlencode($payNo));
    }
}
$bills = db()->query("SELECT b.*, c.full_name FROM bills b JOIN customers c ON c.id=b.customer_id WHERE b.status IN ('unpaid','partial','overdue') ORDER BY b.due_date")->fetchAll();
$rows = db()->query('SELECT p.*, c.full_name, b.bill_number, u.full_name staff_name FROM payments p JOIN customers c ON c.id=p.customer_id JOIN bills b ON b.id=p.bill_id LEFT JOIN users u ON u.id=p.received_by ORDER BY p.payment_date DESC')->fetchAll();
?>
<div class="page-title"><div><h1 class="h3 mb-1">Payments</h1><p class="text-secondary mb-0">Receive full or partial payments and print receipts.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#paymentModal">Receive Payment</button></div>
<div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Payment</th><th>Customer</th><th>Bill</th><th>Amount</th><th>Method</th><th>Date</th><th>Received By</th><th></th></tr></thead><tbody><?php foreach ($rows as $p): ?><tr><td><?= e($p['payment_number']) ?></td><td><?= e($p['full_name']) ?></td><td><?= e($p['bill_number']) ?></td><td>$<?= number_format((float)$p['amount_paid'], 2) ?></td><td><?= e($p['payment_method']) ?></td><td><?= e($p['payment_date']) ?></td><td><?= e($p['staff_name']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('reports/receipt.php?payment=' . $p['payment_number'])) ?>">Receipt</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="modal fade" id="paymentModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post"><?= csrf_field() ?><div class="modal-header"><h5 class="modal-title">Receive Payment</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body">
  <label class="form-label">Bill</label><select class="form-select mb-3" name="bill_id" required><?php foreach ($bills as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['bill_number'] . ' - ' . $b['full_name'] . ' | Balance $' . number_format((float)$b['amount'] - (float)$b['amount_paid'], 2)) ?></option><?php endforeach; ?></select>
  <label class="form-label">Amount Paid</label><input class="form-control mb-3" name="amount_paid" type="number" step="0.01" min="0.01" required>
  <label class="form-label">Payment Method</label><select class="form-select mb-3" name="payment_method"><option value="cash">Cash</option><option value="mobile_money">Mobile Money</option><option value="bank">Bank</option><option value="card">Card</option></select>
  <label class="form-label">Transaction Number</label><input class="form-control" name="transaction_number">
</div><div class="modal-footer"><button class="btn btn-primary">Receive & Print</button></div></form></div></div>

