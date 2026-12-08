<?php
require 'config.php'; require_login();
$st = $pdo->prepare('SELECT p.*, v.full_name, v.business_name, s.stall_no, s.section, u.full_name AS cashier FROM payments p JOIN leases l ON l.id=p.lease_id JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id LEFT JOIN users u ON u.id=p.received_by WHERE p.id=?');
$st->execute([$_GET['id'] ?? 0]); $r = $st->fetch();
if (!$r) { flash('Receipt not found.', 'danger'); back('payments.php'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Receipt #<?= $r['id'] ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-4" style="max-width:520px">
<div class="card p-4"><div class="text-center mb-3"><h1 class="h5 m-0">Municipality of Catarman</h1><div>Public Market · Space Rental Receipt</div></div>
<table class="table table-sm"><tr><th>Receipt no.</th><td><?= str_pad($r['id'], 6, '0', STR_PAD_LEFT) ?> <?= $r['or_number'] ? '(OR ' . e($r['or_number']) . ')' : '' ?></td></tr>
<tr><th>Date paid</th><td><?= e($r['paid_on']) ?></td></tr><tr><th>Vendor</th><td><?= e($r['full_name']) ?><?= $r['business_name'] ? ' – ' . e($r['business_name']) : '' ?></td></tr>
<tr><th>Stall</th><td><?= e($r['stall_no']) ?> (<?= e($r['section']) ?>)</td></tr><tr><th>Rental for</th><td><?= e(date('F Y', strtotime($r['period']))) ?></td></tr>
<tr><th>Amount</th><td class="fw-bold fs-5"><?= peso($r['amount']) ?></td></tr><tr><th>Received by</th><td><?= e($r['cashier']) ?></td></tr></table>
<div class="d-print-none d-flex gap-2"><button class="btn btn-dark" onclick="print()">Print</button><a class="btn btn-outline-secondary" href="payments.php">Back to payments</a></div></div></div></body></html>
