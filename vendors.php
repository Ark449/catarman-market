<?php
require 'config.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  try {
    if ($_POST['action'] === 'save') {
      $d = [trim($_POST['full_name']), trim($_POST['business_name']), trim($_POST['contact_no']), trim($_POST['address'])];
      if ($_POST['id']) $pdo->prepare('UPDATE vendors SET full_name=?,business_name=?,contact_no=?,address=? WHERE id=?')->execute([...$d, $_POST['id']]);
      else $pdo->prepare('INSERT INTO vendors(full_name,business_name,contact_no,address) VALUES(?,?,?,?)')->execute($d);
      flash('Vendor saved.');
    } elseif ($_POST['action'] === 'delete' && is_admin()) {
      $pdo->prepare('DELETE FROM vendors WHERE id=?')->execute([$_POST['id']]); flash('Vendor deleted.');
    }
  } catch (PDOException $ex) { flash('This vendor has lease records and cannot be deleted.', 'danger'); }
  back('vendors.php');
}
$rows = $pdo->query("SELECT v.*, (SELECT COUNT(*) FROM leases l WHERE l.vendor_id=v.id AND l.status='active') AS active_leases FROM vendors v ORDER BY full_name")->fetchAll();
$title = 'Vendors'; include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 m-0">Vendors</h1>
  <div class="d-flex gap-2"><input id="search" class="form-control" placeholder="Search vendors">
  <button class="btn btn-brand text-nowrap" data-bs-toggle="modal" data-bs-target="#fm"><i class="bi bi-plus-lg"></i> Add vendor</button></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle m-0" id="tbl">
<thead><tr><th>Name</th><th>Business</th><th>Contact</th><th>Address</th><th>Active stalls</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td class="fw-semibold"><?= e($r['full_name']) ?></td><td><?= e($r['business_name']) ?></td><td><?= e($r['contact_no']) ?></td>
  <td><?= e($r['address']) ?></td><td><?= $r['active_leases'] ?></td>
  <td class="text-end text-nowrap">
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#fm" data-row='<?= e(json_encode($r)) ?>'><i class="bi bi-pencil"></i></button>
    <?php if (is_admin()): ?><form method="post" class="d-inline" data-confirm="Delete <?= e($r['full_name']) ?>?"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">No vendors yet. Add the first one.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="fm" data-label="vendor"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="save"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Full name</label><input name="full_name" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Business name</label><input name="business_name" class="form-control"></div>
    <div class="col-12"><label class="form-label">Contact no.</label><input name="contact_no" class="form-control"></div>
    <div class="col-12"><label class="form-label">Address</label><input name="address" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-brand">Save vendor</button></div></form></div></div>
<?php include 'includes/footer.php'; ?>
