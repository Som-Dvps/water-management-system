<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
verify_csrf();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $password = trim($_POST['password'] ?? '');
    if ($id) {
        $sql = 'UPDATE users SET full_name=?, username=?, email=?, phone=?, district_id=?, status=?' . ($password ? ', password_hash=?' : '') . ' WHERE id=? AND role="staff"';
        $params = [$_POST['full_name'], $_POST['username'], $_POST['email'], $_POST['phone'], $_POST['district_id'] ?: null, $_POST['status']];
        if ($password) $params[] = password_hash($password, PASSWORD_DEFAULT);
        $params[] = $id;
        db()->prepare($sql)->execute($params);
    } else {
        db()->prepare('INSERT INTO users (full_name, username, email, phone, password_hash, role, district_id, status) VALUES (?, ?, ?, ?, ?, "staff", ?, ?)')
            ->execute([$_POST['full_name'], $_POST['username'], $_POST['email'], $_POST['phone'], password_hash($password ?: 'staff123', PASSWORD_DEFAULT), $_POST['district_id'] ?: null, $_POST['status']]);
    }
    flash('success', 'Staff account saved.');
    redirect('admin/staff.php');
}
if (isset($_GET['toggle'])) {
    db()->prepare("UPDATE users SET status = IF(status='active','inactive','active') WHERE id=? AND role='staff'")->execute([(int)$_GET['toggle']]);
    redirect('admin/staff.php');
}
if (isset($_GET['delete'])) {
    db()->prepare("DELETE FROM users WHERE id=? AND role='staff'")->execute([(int)$_GET['delete']]);
    redirect('admin/staff.php');
}
$districts = db()->query('SELECT * FROM districts ORDER BY name')->fetchAll();
$rows = db()->query('SELECT u.*, d.name district FROM users u LEFT JOIN districts d ON d.id=u.district_id WHERE u.role="staff" ORDER BY u.created_at DESC')->fetchAll();
$title = 'Staff';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-title"><div><h1 class="h3 mb-1">Staff Accounts</h1><p class="text-secondary mb-0">Create, activate, deactivate, and assign district staff.</p></div><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#staffModal">Add Staff</button></div>
<div class="panel"><div class="table-responsive"><table class="table"><thead><tr><th>Name</th><th>Username</th><th>Email</th><th>District</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['username']) ?></td><td><?= e($r['email']) ?></td><td><?= e($r['district']) ?></td><td><span class="status status-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td><td class="action-bar"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#staffModal" data-record='<?= e(json_encode($r)) ?>'>Edit</button><a class="btn btn-sm btn-outline-warning" href="?toggle=<?= (int)$r['id'] ?>">Toggle</a><a class="btn btn-sm btn-outline-danger" data-confirm="Delete staff?" href="?delete=<?= (int)$r['id'] ?>">Delete</a></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="modal fade" id="staffModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="post"><?= csrf_field() ?><input type="hidden" name="id"><div class="modal-header"><h5 class="modal-title">Staff</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div><div class="modal-body row g-3"><div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control" name="full_name" required></div><div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" required></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" name="email" type="email"></div><div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone"></div><div class="col-md-6"><label class="form-label">District</label><select class="form-select" name="district_id"><option value="">All</option><?php foreach ($districts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label">Status</label><select class="form-select" name="status"><option>active</option><option>inactive</option></select></div><div class="col-12"><label class="form-label">Password</label><input class="form-control" name="password" type="password" placeholder="Leave blank to keep current"></div></div><div class="modal-footer"><button class="btn btn-primary">Save</button></div></form></div></div>
<script>document.getElementById('staffModal')?.addEventListener('show.bs.modal',e=>{const f=e.target.querySelector('form');f.reset();const d=e.relatedTarget?.dataset.record?JSON.parse(e.relatedTarget.dataset.record):null;if(d)['id','full_name','username','email','phone','district_id','status'].forEach(k=>f.elements[k].value=d[k]||'');});</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>

