<?php
require 'config.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  try {
    if ($_POST['action'] === 'save') {
      $d = [trim($_POST['stall_no']), trim($_POST['section']), (float)$_POST['area_sqm'], (float)$_POST['monthly_rate']];
      $status = in_array($_POST['status'], ['vacant','maintenance']) ? $_POST['status'] : 'vacant';
      if ($_POST['id']) {
        $pdo->prepare("UPDATE stalls SET stall_no=?,section=?,area_sqm=?,monthly_rate=?,status=IF(status='occupied','occupied',?) WHERE id=?")
            ->execute([...$d, $status, $_POST['id']]);
      } else {
        $pdo->prepare('INSERT INTO stalls(stall_no,section,area_sqm,monthly_rate,status) VALUES(?,?,?,?,?)')->execute([...$d, $status]);
      }
      flash('Stall saved.');
    } elseif ($_POST['action'] === 'delete' && is_admin()) {
      $pdo->prepare('DELETE FROM stalls WHERE id=?')->execute([$_POST['id']]);
      flash('Stall deleted.');
    }
  } catch (PDOException $ex) { flash($ex->getCode() == 23000 ? 'That stall number already exists, or the stall has lease records and cannot be deleted.' : 'Database error.', 'danger'); }
  back('stalls.php');
}
$rows = $pdo->query('SELECT * FROM stalls ORDER BY stall_no')->fetchAll();
$title = 'Stalls'; include 'includes/header.php';
$badge = ['vacant'=>'success','occupied'=>'primary','maintenance'=>'secondary'];
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 m-0">Stalls</h1>
  <div class="d-flex gap-2"><input id="search" class="form-control" placeholder="Search stalls">
  <button class="btn btn-brand text-nowrap" data-bs-toggle="modal" data-bs-target="#fm"><i class="bi bi-plus-lg"></i> Add stall</button></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle m-0" id="tbl">
<thead><tr><th>Stall</th><th>Section</th><th>Area (sqm)</th><th>Monthly rate</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td class="fw-semibold"><?= e($r['stall_no']) ?></td><td><?= e($r['section']) ?></td><td><?= e($r['area_sqm']) ?></td>
  <td><?= peso($r['monthly_rate']) ?></td><td><span class="badge text-bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
  <td class="text-end text-nowrap">
    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#fm" data-row='<?= e(json_encode($r)) ?>'><i class="bi bi-pencil"></i></button>
    <?php if (is_admin()): ?><form method="post" class="d-inline" data-confirm="Delete stall <?= e($r['stall_no']) ?>?"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-secondary py-4">No stalls yet. Add the first one.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="fm" data-label="stall"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="save"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-6"><label class="form-label">Stall no.</label><input name="stall_no" class="form-control" required maxlength="20"></div>
    <div class="col-6"><label class="form-label">Section</label><input name="section" class="form-control" required list="secs"></div>
    <datalist id="secs"><option>Wet Section (Fish &amp; Meat)</option><option>Dry Goods</option><option>Fruits &amp; Vegetables</option></datalist>
    <div class="col-6"><label class="form-label">Area (sqm)</label><input type="number" step="0.01" min="0" name="area_sqm" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Monthly rate (₱)</label><input type="number" step="0.01" min="0" name="monthly_rate" class="form-control" required></div>
    <div class="col-12"><label class="form-label">Status</label><select name="status" class="form-select"><option value="vacant">Vacant</option><option value="maintenance">Under maintenance</option></select>
      <div class="form-text">Occupied is set automatically when a lease starts.</div></div>
  </div>
  <div class="modal-footer"><button class="btn btn-brand">Save stall</button></div></form></div></div>
<?php include 'includes/footer.php'; ?>
