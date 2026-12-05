<?php
$page = basename($_SERVER['PHP_SELF'], '.php');
$groups = [
  'Overview'   => ['index' => ['Dashboard', 'bi-speedometer2']],
  'Operations' => ['stalls' => ['Stalls', 'bi-shop'], 'vendors' => ['Vendors', 'bi-people'], 'leases' => ['Leases', 'bi-file-earmark-text'], 'payments' => ['Payments', 'bi-cash-coin']],
  'Insights'   => ['reports' => ['Reports', 'bi-bar-chart-line']],
];
$pending = 0;
if (is_admin()) {
  $groups['Administration'] = ['users' => ['Users', 'bi-person-gear']];
  $pending = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='pending'")->fetchColumn();
}
$parts = preg_split('/\s+/', trim($_SESSION['name']));
$initials = strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'Market Rentals') ?> · Catarman Market Rentals</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head>
<body>
<nav class="sidebar d-print-none" id="sidebar">
  <div class="awning"></div>
  <div class="side-brand"><div class="mark"><i class="bi bi-shop-window"></i></div><div><b>Catarman</b><small>Public Market Rentals</small></div></div>
  <?php foreach ($groups as $g => $items): ?>
    <div class="nav-label"><?= $g ?></div>
    <?php foreach ($items as $k => [$label, $icon]): ?>
      <a href="<?= $k ?>.php" class="nav-item <?= $page === $k ? 'active' : '' ?>"><i class="bi <?= $icon ?>"></i><span><?= $label ?></span>
        <?php if ($k === 'users' && $pending): ?><span class="badge text-bg-warning ms-auto"><?= $pending ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  <div class="side-user">
    <div class="avatar"><?= e($initials) ?></div>
    <div class="who"><b><?= e($_SESSION['name']) ?></b><small><?= is_admin() ? 'Administrator' : 'Staff' ?></small></div>
    <a href="#" data-bs-toggle="modal" data-bs-target="#logoutModal" title="Sign out" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></a>
  </div>
</nav>
<div class="content">
  <div class="topbar d-print-none">
    <button class="btn btn-outline-secondary d-lg-none" aria-label="Menu" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
    <div class="crumb">Market Rentals / <b><?= e($title ?? '') ?></b></div>
    <div class="date d-none d-md-block"><i class="bi bi-calendar3 me-1"></i><?= date('l, F j, Y') ?></div>
  </div>
  <main class="page">
  <?php if ($f = flash()): ?><div class="alert alert-<?= $f[1] ?> alert-dismissible"><?= e($f[0]) ?><button class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
