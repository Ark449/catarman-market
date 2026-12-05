<?php
require 'config.php';
$notice = flash();
if ($pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() == 0) {
  $pdo->prepare('INSERT INTO users(user_code,username,password_hash,first_name,surname,full_name,role,status) VALUES(?,?,?,?,?,?,?,?)')
      ->execute([gen_user_code($pdo), 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'Market', 'Administrator', 'Market Administrator', 'admin', 'approved']);
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  $st = $pdo->prepare('SELECT * FROM users WHERE username=?');
  $st->execute([trim($_POST['username'] ?? '')]);
  $u = $st->fetch();
  $msgs = ['pending' => 'Your account is waiting for admin approval.', 'rejected' => 'Your sign-up request was not approved.', 'disabled' => 'Your account has been disabled. Contact the administrator.'];
  if ($u && password_verify($_POST['password'] ?? '', $u['password_hash']) && $u['status'] !== 'approved') {
    $error = $msgs[$u['status']];
  } elseif ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id']; $_SESSION['name'] = $u['full_name']; $_SESSION['role'] = $u['role'];
    back('index.php');
  }
  if (!$error) $error = 'Wrong username or password.';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Sign in · Catarman Market Rentals</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/style.css" rel="stylesheet"></head>
<body class="bg-white">
<div class="row g-0 min-vh-100">
  <aside class="col-lg-5 auth-side">
    <div class="awning"></div>
    <div class="auth-brand">
      <div class="auth-mark"><i class="bi bi-shop-window"></i></div>
      <h1>Catarman<br>Public Market</h1>
      <p class="lead mb-4">Space Rental Monitoring System</p>
      <ul class="list-unstyled auth-points d-none d-lg-block">
        <li><i class="bi bi-grid-3x3-gap"></i> Stalls and leases in one place</li>
        <li><i class="bi bi-receipt"></i> Rental payments with printable receipts</li>
        <li><i class="bi bi-graph-up-arrow"></i> Monthly collection and unpaid reports</li>
      </ul>
    </div>
  </aside>
  <main class="col-lg-7 d-flex justify-content-center align-items-center">
    <form method="post" class="auth-form auth-form-sm"><?= csrf_field() ?>
      <h2 class="h3 fw-bold mb-1">Welcome back</h2>
      <p class="text-secondary mb-4">Sign in to manage stalls, leases and payments.</p>
      <?php if ($notice): ?><div class="alert alert-<?= $notice[1] ?> py-2"><?= e($notice[0]) ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
      <label class="form-label">Username</label>
      <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-person"></i></span>
        <input name="username" class="form-control" required autofocus autocomplete="username"></div>
      <label class="form-label">Password</label>
      <div class="input-group mb-4"><span class="input-group-text"><i class="bi bi-lock"></i></span>
        <input type="password" name="password" id="pw1" class="form-control" required autocomplete="current-password">
        <button type="button" class="btn btn-outline-secondary" data-pw="#pw1" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
      <button class="btn btn-brand btn-lg w-100">Sign in</button>
      <div class="auth-or"><span>New staff?</span></div>
      <a href="signup.php" class="btn btn-outline-secondary w-100">Request an account</a>
    </form>
  </main>
</div>
<script src="assets/app.js"></script></body></html>
