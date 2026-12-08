<?php
require 'config.php'; require_login();
$m = preg_match('/^\d{4}-\d{2}$/', $_GET['m'] ?? '') ? $_GET['m'] : date('Y-m');
$period = $m . '-01';
$col = $pdo->prepare('SELECT p.*, v.full_name, s.stall_no FROM payments p JOIN leases l ON l.id=p.lease_id JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id WHERE p.period=? ORDER BY s.stall_no');
$col->execute([$period]); $paid = $col->fetchAll();
$un = $pdo->prepare("SELECT v.full_name, v.contact_no, s.stall_no, l.monthly_rate FROM leases l JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id WHERE l.status='active' AND l.start_date<=LAST_DAY(?) AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.lease_id=l.id AND p.period=?) ORDER BY s.stall_no");
$un->execute([$period, $period]); $unpaid = $un->fetchAll();
$total = array_sum(array_column($paid, 'amount')); $due = array_sum(array_column($unpaid, 'monthly_rate'));
$title = 'Reports'; include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 d-print-none">
  <h1 class="h3 m-0">Monthly report</h1>
  <form class="d-flex gap-2"><input type="month" name="m" value="<?= e($m) ?>" class="form-control"><button class="btn btn-brand">View</button>
  <button type="button" class="btn btn-outline-secondary" onclick="print()"><i class="bi bi-printer"></i></button></form>
</div>
<h2 class="h5 d-none d-print-block">Catarman Public Market – Rental report, <?= e(date('F Y', strtotime($period))) ?></h2>
<div class="row g-3 mb-3">
  <div class="col-md-6"><div class="card stat p-3"><div class="text-secondary">Collected for <?= e(date('F Y', strtotime($period))) ?></div><div class="num"><?= peso($total) ?></div></div></div>
  <div class="col-md-6"><div class="card stat p-3"><div class="text-secondary">Still unpaid (<?= count($unpaid) ?> stalls)</div><div class="num"><?= peso($due) ?></div></div></div>
</div>
<div class="card mb-3"><div class="card-header bg-white fw-semibold">Paid</div><div class="table-responsive"><table class="table m-0">
<thead><tr><th>Stall</th><th>Vendor</th><th>Date paid</th><th>OR no.</th><th class="text-end">Amount</th></tr></thead><tbody>
<?php foreach ($paid as $r): ?><tr><td><?= e($r['stall_no']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['paid_on']) ?></td><td><?= e($r['or_number']) ?></td><td class="text-end"><?= peso($r['amount']) ?></td></tr>
<?php endforeach; if (!$paid): ?><tr><td colspan="5" class="text-center text-secondary py-3">No payments for this month.</td></tr><?php endif; ?></tbody></table></div></div>
<div class="card"><div class="card-header bg-white fw-semibold">Unpaid</div><div class="table-responsive"><table class="table m-0">
<thead><tr><th>Stall</th><th>Vendor</th><th>Contact</th><th class="text-end">Amount due</th></tr></thead><tbody>
<?php foreach ($unpaid as $r): ?><tr><td><?= e($r['stall_no']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['contact_no']) ?></td><td class="text-end"><?= peso($r['monthly_rate']) ?></td></tr>
<?php endforeach; if (!$unpaid): ?><tr><td colspan="4" class="text-center text-secondary py-3">Everyone with an active lease has paid.</td></tr><?php endif; ?></tbody></table></div></div>
<?php include 'includes/footer.php'; ?>
