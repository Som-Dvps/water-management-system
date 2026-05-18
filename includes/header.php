<?php
$user = current_user();
$company = setting('company_name', 'Water Management System');
$role = $user['role'] ?? '';
$notifications = [];
if ($user) {
    $stmt = db()->prepare("SELECT * FROM notifications WHERE role_target IN (?, 'all') ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$role]);
    $notifications = $stmt->fetchAll();
}
?>
<!doctype html>
<html lang="en" data-bs-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? $company) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(app_url('assets/css/style.css')) ?>" rel="stylesheet">
</head>
<body>
<?php if ($user): ?>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="<?= e(app_url($role . '/dashboard.php')) ?>">
      <span class="brand-mark"><i class="bi bi-droplet-half"></i></span>
      <span><?= e($company) ?></span>
    </a>
    <nav class="nav flex-column">
      <a class="nav-link" href="<?= e(app_url($role . '/dashboard.php')) ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <?php if ($role === 'admin'): ?>
      <a class="nav-link" href="<?= e(app_url('admin/staff.php')) ?>"><i class="bi bi-people"></i> Staff</a>
      <a class="nav-link" href="<?= e(app_url('admin/districts.php')) ?>"><i class="bi bi-map"></i> Districts</a>
      <a class="nav-link" href="<?= e(app_url('admin/tariffs.php')) ?>"><i class="bi bi-cash-coin"></i> Tariffs</a>
      <a class="nav-link" href="<?= e(app_url('admin/settings.php')) ?>"><i class="bi bi-gear"></i> Settings</a>
      <a class="nav-link" href="<?= e(app_url('admin/backup.php')) ?>"><i class="bi bi-database-down"></i> Backup</a>
      <?php endif; ?>
      <a class="nav-link" href="<?= e(app_url($role . '/customers.php')) ?>"><i class="bi bi-person-vcard"></i> Customers</a>
      <a class="nav-link" href="<?= e(app_url($role . '/readings.php')) ?>"><i class="bi bi-water"></i> Readings</a>
      <a class="nav-link" href="<?= e(app_url($role . '/bills.php')) ?>"><i class="bi bi-receipt"></i> Bills</a>
      <a class="nav-link" href="<?= e(app_url($role . '/payments.php')) ?>"><i class="bi bi-credit-card"></i> Payments</a>
      <a class="nav-link" href="<?= e(app_url('reports/index.php')) ?>"><i class="bi bi-bar-chart"></i> Reports</a>
    </nav>
  </aside>
  <main class="main">
    <header class="topbar">
      <button class="btn icon-btn sidebar-toggle" type="button"><i class="bi bi-list"></i></button>
      <form class="global-search" action="<?= e(app_url('ajax/search.php')) ?>" method="get">
        <i class="bi bi-search"></i><input name="q" id="globalSearch" autocomplete="off" placeholder="Search customers, bills, payments">
        <div id="searchResults" class="search-results shadow"></div>
      </form>
      <button class="btn icon-btn" id="themeToggle" type="button" title="Switch theme"><i class="bi bi-moon-stars"></i></button>
      <div class="dropdown">
        <button class="btn icon-btn position-relative" data-bs-toggle="dropdown"><i class="bi bi-bell"></i><span class="badge-dot"></span></button>
        <div class="dropdown-menu dropdown-menu-end notification-menu">
          <?php foreach ($notifications as $note): ?>
          <div class="dropdown-item-text small"><strong><?= e($note['title']) ?></strong><br><span><?= e($note['message']) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="user-chip"><i class="bi bi-person-circle"></i><span><?= e($user['full_name']) ?></span></div>
      <a class="btn btn-outline-danger btn-sm" href="<?= e(app_url('auth/logout.php')) ?>">Logout</a>
    </header>
    <section class="content">
      <?= flash_html() ?>
<?php endif; ?>
