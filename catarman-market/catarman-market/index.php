<?php
require 'config.php'; require_login();
$period = date('Y-m-01');
$cnt = $pdo->query("SELECT COUNT(*) total, COALESCE(SUM(status='occupied'),0) occ, COALESCE(SUM(status='vacant'),0) vac FROM stalls")->fetch();
$q = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE period=?'); $q->execute([$period]); $collected = (float)$q->fetchColumn();
$q = $pdo->prepare("SELECT COALESCE(SUM(monthly_rate),0) FROM leases WHERE status='active' AND start_date<=LAST_DAY(?)"); $q->execute([$period]); $expected = (float)$q->fetchColumn();
$od = $pdo->prepare("SELECT v.full_name, s.stall_no, l.monthly_rate FROM leases l JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id WHERE l.status='active' AND l.start_date<=LAST_DAY(?) AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.lease_id=l.id AND p.period=?) ORDER BY s.stall_no");
$od->execute([$period, $period]); $unpaid = $od->fetchAll();
$recent = $pdo->query('SELECT p.amount, p.paid_on, v.full_name, s.stall_no FROM payments p JOIN leases l ON l.id=p.lease_id JOIN vendors v ON v.id=l.vendor_id JOIN stalls s ON s.id=l.stall_id ORDER BY p.paid_on DESC, p.id DESC LIMIT 5')->fetchAll();
$labels = $vals = [];
for ($i = 5; $i >= 0; $i--) {
  $p = date('Y-m-01', strtotime("-$i month", strtotime($period)));
  $s = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM payments WHERE period=?'); $s->execute([$p]);
  $labels[] = date('M', strtotime($p)); $vals[] = (float)$s->fetchColumn();
}
$occPct = $cnt['total'] ? round($cnt['occ'] / $cnt['total'] * 100) : 0;
$colPct = $expected > 0 ? min(100, round($collected / $expected * 100)) : 0;
$h = (int)date('G'); $greet = $h < 12 ? 'Good morning' : ($h < 18 ? 'Good afternoon' : 'Good evening');
$first = explode(' ', $_SESSION['name'])[0];
function ini($n) { $p = preg_split('/\s+/', trim($n)); return strtoupper(mb_substr($p[0], 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : '')); }
$title = 'Dashboard'; include 'includes/header.php';
?>
<div class="hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div><h1><?= $greet ?>, <?= e($first) ?></h1>
    <p><?= count($unpaid) ? count($unpaid) . ' stall' . (count($unpaid) > 1 ? 's have' : ' has') . ' not paid for ' . date('F') . ' yet.' : 'Every active lease has paid for ' . date('F') . '.' ?></p></div>
  <div class="d-flex flex-wrap gap-2">
    <a href="payments.php" class="btn btn-awning"><i class="bi bi-cash-coin me-1"></i> Record payment</a>
    <a href="leases.php" class="btn btn-light-soft"><i class="bi bi-file-earmark-plus me-1"></i> New lease</a>
    <a href="vendors.php" class="btn btn-light-soft"><i class="bi bi-person-plus me-1"></i> Add vendor</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3"><div class="card stat-card d-flex flex-row align-items-center gap-3"><div class="ic ic-slate"><i class="bi bi-grid-3x3-gap"></i></div>
    <div><div class="lbl">Total stalls</div><div class="val"><?= (int)$cnt['total'] ?></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card stat-card"><div class="d-flex align-items-center gap-3"><div class="ic ic-blue"><i class="bi bi-shop"></i></div>
    <div><div class="lbl">Occupied</div><div class="val"><?= (int)$cnt['occ'] ?> <small class="fs-6 text-secondary fw-normal"><?= $occPct ?>%</small></div></div></div>
    <div class="progress mt-3"><div class="progress-bar" style="width:<?= $occPct ?>%"></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card stat-card d-flex flex-row align-items-center gap-3"><div class="ic ic-green"><i class="bi bi-door-open"></i></div>
    <div><div class="lbl">Vacant</div><div class="val"><?= (int)$cnt['vac'] ?></div></div></div></div>
  <div class="col-sm-6 col-xl-3"><div class="card stat-card"><div class="d-flex align-items-center gap-3"><div class="ic ic-amber"><i class="bi bi-wallet2"></i></div>
    <div><div class="lbl">Collected, <?= date('F') ?></div><div class="val"><?= peso($collected) ?></div></div></div>
    <div class="progress mt-3"><div class="progress-bar" style="width:<?= $colPct ?>%"></div></div>
    <div class="small text-secondary mt-1"><?= $colPct ?>% of <?= peso($expected) ?> expected</div></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7"><div class="card h-100"><div class="card-header bg-white fw-semibold">Collections, last 6 months</div>
    <div class="p-3"><canvas id="chart" height="150"></canvas></div></div></div>
  <div class="col-lg-5"><div class="card h-100"><div class="card-header bg-white fw-semibold d-flex justify-content-between">Unpaid for <?= date('F') ?> <span class="badge text-bg-warning"><?= count($unpaid) ?></span></div>
    <?php foreach (array_slice($unpaid, 0, 6) as $r): ?><div class="list-row"><div class="avatar sm"><?= e(ini($r['full_name'])) ?></div>
      <div class="grow"><b><?= e($r['full_name']) ?></b><br><small>Stall <?= e($r['stall_no']) ?></small></div><b><?= peso($r['monthly_rate']) ?></b></div>
    <?php endforeach; if (!$unpaid): ?><div class="p-4 text-center text-secondary"><i class="bi bi-check-circle fs-3 text-success d-block mb-1"></i>All active leases are paid this month.</div><?php endif; ?>
    <?php if (count($unpaid) > 6): ?><div class="p-2 text-center border-top"><a href="reports.php" class="small fw-semibold">See all <?= count($unpaid) ?></a></div><?php endif; ?></div></div>
  <div class="col-12"><div class="card"><div class="card-header bg-white fw-semibold d-flex justify-content-between">Recent payments <a href="payments.php" class="small fw-semibold">View all</a></div>
    <?php foreach ($recent as $r): ?><div class="list-row"><div class="avatar sm"><?= e(ini($r['full_name'])) ?></div>
      <div class="grow"><b><?= e($r['full_name']) ?></b><br><small>Stall <?= e($r['stall_no']) ?> · <?= e(date('M j, Y', strtotime($r['paid_on']))) ?></small></div><b class="text-success">+ <?= peso($r['amount']) ?></b></div>
    <?php endforeach; if (!$recent): ?><div class="p-4 text-center text-secondary">No payments yet. Record the first one to see it here.</div><?php endif; ?></div></div>
</div>
<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const v = <?= json_encode($vals) ?>;
new Chart(document.getElementById('chart'), {type:'bar',
  data:{labels:<?= json_encode($labels) ?>,datasets:[{data:v,borderRadius:8,maxBarThickness:46,backgroundColor:v.map((_,i)=>i===v.length-1?'#e3a72f':'#1f4d43')}]},
  options:{plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>'₱'+c.parsed.y.toLocaleString()}}},
    scales:{y:{beginAtZero:true,grid:{color:'#e9efed'},border:{display:false},ticks:{callback:x=>'₱'+x.toLocaleString()}},x:{grid:{display:false}}}}});
</script>
