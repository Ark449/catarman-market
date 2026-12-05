<?php
require 'config.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  try {
    if ($_POST['action'] === 'add') {
      $period = date('Y-m-01', strtotime($_POST['period'] . '-01'));
      $pdo->prepare('INSERT INTO payments(lease_id,period,amount,or_number,paid_on,received_by) VALUES(?,?,?,?,?,?)')
          ->execute([$_POST['lease_id'], $period, (float)$_POST['amount'], trim($_POST['or_number']), $_POST['paid_on'], $_SESSION['uid']]);
      flash('Payment recorded.');
      back('receipt.php?id=' . $pdo->lastInsertId());
    } elseif ($_POST['action'] === 'delete' && is_admin()) {
      $pdo->prepare('DELETE FROM payments WHERE id=?')->execute([$_POST['id']]); flash('Payment deleted.');
    }
  } catch (PDOException $ex) { flash($ex->getCode() == 23000 ? 'That month is already paid for this lease.' : 'Database error.', 'danger'); }
  back('payments.php');
}
$rows = $pdo->query('SELECT p.*, v.full_name, s.stall_no FROM payments p JOIN leases l ON l.id=p.lease_id JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id ORDER BY p.paid_on DESC, p.id DESC LIMIT 300')->fetchAll();
$leases = $pdo->query("SELECT l.id, l.monthly_rate, v.full_name, s.stall_no FROM leases l JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id WHERE l.status='active' ORDER BY s.stall_no")->fetchAll();
$title = 'Payments'; include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 m-0">Payments</h1>
  <div class="d-flex gap-2"><input id="search" class="form-control" placeholder="Search payments">
  <button class="btn btn-brand text-nowrap" data-bs-toggle="modal" data-bs-target="#fm"><i class="bi bi-plus-lg"></i> Record payment</button></div>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle m-0" id="tbl">
<thead><tr><th>Paid on</th><th>Vendor</th><th>Stall</th><th>For month</th><th>OR no.</th><th class="text-end">Amount</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><?= e($r['paid_on']) ?></td><td class="fw-semibold"><?= e($r['full_name']) ?></td><td><?= e($r['stall_no']) ?></td>
  <td><?= e(date('F Y', strtotime($r['period']))) ?></td><td><?= e($r['or_number']) ?></td><td class="text-end"><?= peso($r['amount']) ?></td>
  <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="receipt.php?id=<?= $r['id'] ?>"><i class="bi bi-printer"></i></a>
    <?php if (is_admin()): ?><form method="post" class="d-inline" data-confirm="Delete this payment?"><?= csrf_field() ?>
      <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>">
      <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-secondary py-4">No payments yet. Record the first rental payment.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="fm" data-label="payment"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="add"><input type="hidden" name="id">
  <div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Active lease</label><select name="lease_id" class="form-select" required data-fill="#pamt"><option value="">Select vendor / stall</option>
      <?php foreach ($leases as $l): ?><option value="<?= $l['id'] ?>" data-rate="<?= $l['monthly_rate'] ?>"><?= e($l['stall_no'] . ' – ' . $l['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-6"><label class="form-label">Month paid for</label><input type="month" name="period" class="form-control" required value="<?= date('Y-m') ?>"></div>
    <div class="col-6"><label class="form-label">Amount (₱)</label><input id="pamt" type="number" step="0.01" min="0.01" name="amount" class="form-control" required></div>
    <div class="col-6"><label class="form-label">Date paid</label><input type="date" name="paid_on" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
    <div class="col-6"><label class="form-label">OR number</label><input name="or_number" class="form-control" maxlength="40"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-brand">Save and print receipt</button></div></form></div></div>
<?php include 'includes/footer.php'; ?>
