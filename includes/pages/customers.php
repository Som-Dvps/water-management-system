<?php
$user = require_login();
verify_csrf();
$isAdmin = $user['role'] === 'admin';
$districts = db()->query("SELECT * FROM districts WHERE status='active' ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $code = $id ? ($_POST['customer_code'] ?? '') : next_code('CUS', 'customers', 'customer_code');
    $house = trim($_POST['house_number'] ?? '');
    if ($house === '') {
        $house = 'H-' . random_int(100, 999);
    }
    $photo = upload_photo('photo');
    $data = [
        $code,
        trim($_POST['full_name'] ?? ''),
        trim($_POST['phone'] ?? ''),
        trim($_POST['address'] ?? ''),
        (int)($_POST['district_id'] ?? 0),
        $house,
        trim($_POST['meter_number'] ?? ''),
        $_POST['connection_date'] ?? date('Y-m-d'),
        $_POST['status'] ?? 'active',
    ];
    try {
        if ($id) {
            $sql = 'UPDATE customers SET customer_code=?, full_name=?, phone=?, address=?, district_id=?, house_number=?, meter_number=?, connection_date=?, status=?' . ($photo ? ', photo=?' : '') . ' WHERE id=?';
            $params = $photo ? array_merge($data, [$photo, $id]) : array_merge($data, [$id]);
            db()->prepare($sql)->execute($params);
            flash('success', 'Customer updated successfully.');
        } else {
            db()->prepare('INSERT INTO customers (customer_code, full_name, phone, address, district_id, house_number, meter_number, connection_date, status, photo, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute(array_merge($data, [$photo, $user['id']]));
            notify('New customer registration', $data[1] . ' was registered.', 'success', 'all');
            flash('success', 'Customer registered successfully.');
        }
    } catch (PDOException $e) {
        flash('danger', 'Save failed. House number and meter number must be unique.');
    }
    redirect($user['role'] . '/customers.php');
}

if (isset($_GET['delete']) && $isAdmin) {
    db()->prepare('DELETE FROM customers WHERE id=?')->execute([(int)$_GET['delete']]);
    flash('success', 'Customer deleted.');
    redirect('admin/customers.php');
}

$search = trim($_GET['search'] ?? '');
$params = [];
$where = 'WHERE 1=1';
if (!$isAdmin && $user['district_id']) {
    $where .= ' AND c.district_id=?';
    $params[] = $user['district_id'];
}
if ($search !== '') {
    $where .= ' AND (c.full_name LIKE ? OR c.phone LIKE ? OR c.house_number LIKE ? OR c.meter_number LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
$stmt = db()->prepare("SELECT c.*, d.name district FROM customers c JOIN districts d ON d.id=c.district_id $where ORDER BY c.created_at DESC");
$stmt->execute($params);
$customers = $stmt->fetchAll();
?>
<div class="page-title">
  <div><h1 class="h3 mb-1">Customers</h1><p class="text-secondary mb-0">Customer registration, profiles, and water account records.</p></div>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#customerModal"><i class="bi bi-plus-lg me-1"></i> Add Customer</button>
</div>
<div class="panel">
  <form class="row g-2 mb-3"><div class="col-md-5"><input class="form-control" name="search" value="<?= e($search) ?>" placeholder="Search name, phone, house, meter"></div><div class="col-auto"><button class="btn btn-outline-primary">Filter</button></div></form>
  <div class="table-responsive"><table class="table">
    <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>District</th><th>House</th><th>Meter</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($customers as $c): ?>
      <tr>
        <td><?= e($c['customer_code']) ?></td><td><a href="<?= e(app_url($user['role'] . '/customer_profile.php?id=' . $c['id'])) ?>"><?= e($c['full_name']) ?></a></td><td><?= e($c['phone']) ?></td><td><?= e($c['district']) ?></td><td><?= e($c['house_number']) ?></td><td><?= e($c['meter_number']) ?></td><td><span class="status status-<?= e($c['status']) ?>"><?= e($c['status']) ?></span></td>
        <td class="action-bar">
          <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#customerModal" data-record='<?= e(json_encode($c)) ?>'>Edit</button>
          <?php if ($isAdmin): ?><a class="btn btn-sm btn-outline-danger" data-confirm="Delete this customer?" href="?delete=<?= (int)$c['id'] ?>">Delete</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
</div>
<div class="modal fade" id="customerModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?><input type="hidden" name="id"><input type="hidden" name="customer_code">
  <div class="modal-header"><h5 class="modal-title">Customer</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
  <div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control" name="full_name" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" required></div>
    <div class="col-md-6"><label class="form-label">District</label><select class="form-select" name="district_id" required><?php foreach ($districts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Address</label><input class="form-control" name="address" required></div>
    <div class="col-md-4"><label class="form-label">House Number</label><input class="form-control" name="house_number" placeholder="Auto if empty"></div>
    <div class="col-md-4"><label class="form-label">Meter Number</label><input class="form-control" name="meter_number" required></div>
    <div class="col-md-4"><label class="form-label">Connection Date</label><input class="form-control" type="date" name="connection_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option>active</option><option>inactive</option><option>disconnected</option></select></div>
    <div class="col-md-6"><label class="form-label">Photo</label><input class="form-control" type="file" name="photo" accept="image/*"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-primary">Save</button></div>
</form></div></div>
<script>
document.getElementById('customerModal')?.addEventListener('show.bs.modal', event => {
  const form = event.target.querySelector('form'); form.reset();
  const data = event.relatedTarget?.dataset.record ? JSON.parse(event.relatedTarget.dataset.record) : null;
  if (!data) return;
  ['id','customer_code','full_name','phone','district_id','address','house_number','meter_number','connection_date','status'].forEach(k => form.elements[k].value = data[k] || '');
});
</script>

