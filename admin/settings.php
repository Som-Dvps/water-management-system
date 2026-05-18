<?php
require_once __DIR__.'/../includes/auth.php'; require_role('admin'); verify_csrf();
$keys=['company_name','address','contact_info','currency','theme'];
if($_SERVER['REQUEST_METHOD']==='POST'){foreach($keys as $k){db()->prepare('REPLACE INTO system_settings (setting_key, setting_value) VALUES (?,?)')->execute([$k,$_POST[$k]??'']);} flash('success','Settings updated.'); redirect('admin/settings.php');}
$title='System Settings'; require_once __DIR__.'/../includes/header.php';
?>
<div class="page-title"><div><h1 class="h3 mb-1">System Settings</h1><p class="text-secondary mb-0">Company profile, currency, and default theme settings.</p></div></div>
<form class="panel row g-3" method="post"><?= csrf_field()?><?php foreach($keys as $k):?><div class="col-md-6"><label class="form-label"><?= e(ucwords(str_replace('_',' ',$k)))?></label><input class="form-control" name="<?= e($k)?>" value="<?= e(setting($k))?>"></div><?php endforeach;?><div class="col-12"><button class="btn btn-primary">Save Settings</button></div></form>
<div class="panel mt-3"><h2 class="h5">Database Backup</h2><p class="text-secondary">Download a full SQL backup of the current database.</p><a class="btn btn-outline-primary" href="backup.php">Download Backup</a></div>
<?php require_once __DIR__.'/../includes/footer.php';?>
