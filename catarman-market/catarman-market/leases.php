<?php
require 'config.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  try {
    $pdo->beginTransaction();
    if ($_POST['action'] === 'add') {
      $s = $pdo->prepare("SELECT status FROM stalls WHERE id=? FOR UPDATE"); $s->execute([$_POST['stall_id']]);
      if ($s->fetchColumn() !== 'vacant') throw new RuntimeException('That stall is not vacant.');
      $pdo->prepare('INSERT INTO leases(vendor_id,stall_id,start_date,monthly_rate) VALUES(?,?,?,?)')
          ->execute([$_POST['vendor_id'], $_POST['stall_id'], $_POST['start_date'], (float)$_POST['monthly_rate']]);
      $pdo->prepare("UPDATE stalls SET status='occupied' WHERE id=?")->execute([$_POST['stall_id']]);
      flash('Lease started.');
    } elseif ($_POST['action'] === 'end') {
      $pdo->prepare("UPDATE leases SET status='ended', end_date=CURDATE() WHERE id=? AND status='active'")->execute([$_POST['id']]);
      $pdo->prepare("UPDATE stalls SET status='vacant' WHERE id=(SELECT stall_id FROM leases WHERE id=?)")->execute([$_POST['id']]);
      flash('Lease ended. The stall is vacant again.');
    }
    $pdo->commit();
  } catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Database error.', 'danger'); }
  back('leases.php');
}
$rows = $pdo->query('SELECT l.*, v.full_name, s.stall_no, s.section FROM leases l JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id ORDER BY l.status, l.start_date DESC')->fetchAll();
$vendors = $pdo->query('SELECT id, full_name FROM vendors ORDER BY full_name')->fetchAll();
$vacant = $pdo->query("SELECT id, stall_no, section, monthly_rate FROM stalls WHERE status='vacant' ORDER BY stall_no")->fetchAll();
$title = 'Leases'; include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 m-0">Leases</h1>
  <div class="d-flex gap-2"><input id="search" class="form-control" placeholder="Search leases">
  <button class="btn btn-brand text-nowrap" data-bs-toggle="modal" data-bs-target="#fm"><i class="bi bi-plus-lg"></i> New lease</button></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle m-0" id="tbl">
<thead><tr><th>Vendor</th><th>Stall</th><th>Started</th><th>Ended</th><th>Monthly rate</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td class="fw-semibold"><?= e($r['full_name']) ?></td><td><?= e($r['stall_no']) ?> <span class="text-secondary small"><?= e($r['section']) ?></span></td>
  <td><?= e($r['start_date']) ?></td><td><?= e($r['end_date'] ?? '—') ?></td><td><?= peso($r['monthly_rate']) ?></td>
  <td><span class="badge text-bg-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= e($r['status']) ?></span></td>
  <td class="text-end"><?php if ($r['status'] === 'active'): ?><form method="post" data-confirm="End this lease and free the stall?"><?= csrf_field() ?>
    <input type="hidden" name="action" value="end"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">End lease</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-4">No leases yet. Start one for a vendor and a vacant stall.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="fm" data-label="lease"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="add"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Vendor</label><select name="vendor_id" class="form-select" required><option value="">Select vendor</option>
      <?php foreach ($vendors as $v): ?><option value="<?= $v['id'] ?>"><?= e($v['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label">Vacant stall</label><select name="stall_id" class="form-select" required data-fill="#lrate"><option value="">Select stall</option>
      <?php foreach ($vacant as $s): ?><option value="<?= $s['id'] ?>" data-rate="<?= $s['monthly_rate'] ?>"><?= e($s['stall_no'] . ' – ' . $s['section']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Start date</label><input type="date" name="start_date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
    <div class="col-6"><label class="form-label">Monthly rate (₱)</label><input id="lrate" type="number" step="0.01" min="0" name="monthly_rate" class="form-control" required></div>
  </div>
  <div class="modal-footer"><button class="btn btn-brand">Start lease</button></div></form></div></div>
<?php include 'includes/footer.php'; ?>
