<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$paymentNo = $_GET['payment'] ?? '';
$stmt = db()->prepare('SELECT p.*, c.full_name, c.phone, c.house_number, b.bill_number, b.amount, u.full_name staff_name FROM payments p JOIN customers c ON c.id=p.customer_id JOIN bills b ON b.id=p.bill_id LEFT JOIN users u ON u.id=p.received_by WHERE p.payment_number=?');
$stmt->execute([$paymentNo]);
$p = $stmt->fetch();
if (!$p) { redirect('index.php'); }
$title = 'Receipt';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-title no-print"><h1 class="h3">Receipt</h1><button class="btn btn-primary" onclick="printPage()">Print/PDF</button></div>
<div class="print-area mx-auto" style="max-width:760px">
  <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4"><div><h2 class="h4"><?= e(setting('company_name')) ?></h2><p class="mb-0"><?= e(setting('address')) ?><br><?= e(setting('contact_info')) ?></p></div><img src="<?= e(app_url(setting('company_logo','assets/images/logo.svg'))) ?>" width="76" alt="Logo"></div>
  <h3 class="h5 mb-3">Payment Receipt #<?= e($p['payment_number']) ?></h3>
  <div class="row g-3 mb-4"><div class="col-6"><strong>Customer:</strong><br><?= e($p['full_name']) ?><br><?= e($p['phone']) ?><br>House <?= e($p['house_number']) ?></div><div class="col-6"><strong>Bill:</strong><br><?= e($p['bill_number']) ?><br><strong>Date:</strong> <?= e($p['payment_date']) ?><br><strong>Staff:</strong> <?= e($p['staff_name']) ?></div></div>
  <table class="table"><tr><th>Bill Amount</th><td>$<?= number_format((float)$p['amount'],2) ?></td></tr><tr><th>Payment Amount</th><td>$<?= number_format((float)$p['amount_paid'],2) ?></td></tr><tr><th>Method</th><td><?= e($p['payment_method']) ?></td></tr><tr><th>Transaction</th><td><?= e($p['transaction_number']) ?></td></tr></table>
  <p class="text-center mt-5">Thank you for your payment.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

