<?php
require 'config.php';
if (!empty($_SESSION['uid'])) back('index.php');
$errors = [];
$f = ['first_name'=>'','middle_name'=>'','surname'=>'','suffix'=>'','address'=>'','contact_no'=>'','email'=>'','birth_date'=>'','username'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
  $pw = $_POST['password'] ?? '';
  if ($f['first_name'] === '') $errors[] = 'Enter your first name.';
  if ($f['surname'] === '') $errors[] = 'Enter your surname.';
  if (!in_array($f['suffix'], ['', 'Jr.', 'Sr.', 'II', 'III', 'IV', 'V'], true)) $errors[] = 'Choose a valid suffix.';
  if ($f['address'] === '') $errors[] = 'Enter your address.';
  if (!preg_match('/^(09\d{9}|\+639\d{9})$/', $f['contact_no'])) $errors[] = 'Contact number must look like 09123456789 or +639123456789.';
  if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
  $bd = DateTime::createFromFormat('Y-m-d', $f['birth_date']);
  if (!$bd || $bd->format('Y-m-d') !== $f['birth_date'] || $bd > new DateTime('today') || $bd < new DateTime('1900-01-01')) $errors[] = 'Enter a valid birth date.';
  if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $f['username'])) $errors[] = 'Username must be 4–30 letters, numbers, dots or underscores.';
  if (!valid_password($pw)) $errors[] = PASSWORD_RULE;
  elseif ($pw !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords do not match.';
  if (!$errors) {
    $full = make_full_name($f['first_name'], $f['middle_name'], $f['surname'], $f['suffix']);
    for ($try = 0; $try < 3; $try++) {
      $code = gen_user_code($pdo);
      try {
        $pdo->prepare("INSERT INTO users(user_code,username,password_hash,first_name,middle_name,surname,suffix,full_name,address,contact_no,email,birth_date,role,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'staff','pending')")
            ->execute([$code, $f['username'], password_hash($pw, PASSWORD_DEFAULT), $f['first_name'], $f['middle_name'] ?: null, $f['surname'], $f['suffix'] ?: null, $full, $f['address'], $f['contact_no'], $f['email'], $f['birth_date']]);
        flash("Sign-up received. Your ID is $code. You can sign in once an administrator approves your account.", 'info');
        back('login.php');
      } catch (PDOException $ex) {
        if ($ex->getCode() != 23000) { $errors[] = 'Database error.'; break; }
        $m = $ex->errorInfo[2] ?? '';
        if (stripos($m, 'user_code') !== false) continue;   // ID race: retry with the next number
        $errors[] = stripos($m, 'email') !== false ? 'That email address is already registered.' : 'That username is taken. Choose another.'; break;
      }
    }
  }
}
function val($f, $k) { return e($f[$k]); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create account · Catarman Market Rentals</title>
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
  <main class="col-lg-7 d-flex justify-content-center align-items-start">
    <form method="post" class="auth-form"><?= csrf_field() ?>
      <h2 class="h3 fw-bold mb-1">Create your account</h2>
      <p class="text-secondary mb-4">Already registered? <a href="login.php" class="fw-semibold">Sign in</a></p>
      <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2 mb-2"><?= e($er) ?></div><?php endforeach; ?>

      <h3 class="auth-sec"><i class="bi bi-person-vcard"></i> Personal details</h3>
      <div class="row g-3 mb-4">
        <div class="col-md-5"><label class="form-label">First name</label><input name="first_name" class="form-control" required value="<?= val($f,'first_name') ?>"></div>
        <div class="col-md-4"><label class="form-label">Middle name</label><input name="middle_name" class="form-control" value="<?= val($f,'middle_name') ?>"></div>
        <div class="col-md-3"><label class="form-label">Suffix</label><select name="suffix" class="form-select">
          <?php foreach (['' => 'None', 'Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'II' => 'II', 'III' => 'III', 'IV' => 'IV', 'V' => 'V'] as $k => $l): ?><option value="<?= $k ?>" <?= $f['suffix'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="form-label">Surname</label><input name="surname" class="form-control" required value="<?= val($f,'surname') ?>"></div>
        <div class="col-sm-8"><label class="form-label">Birth date</label><input type="date" id="birth" name="birth_date" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= val($f,'birth_date') ?>"></div>
        <div class="col-sm-4"><label class="form-label">Age</label><input id="age" class="form-control" readonly tabindex="-1" placeholder="Auto"></div>
      </div>

      <h3 class="auth-sec"><i class="bi bi-geo-alt"></i> Contact</h3>
      <div class="row g-3 mb-4">
        <div class="col-12"><label class="form-label">Address</label><input name="address" class="form-control" required value="<?= val($f,'address') ?>"></div>
        <div class="col-md-6"><label class="form-label">Contact number</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-telephone"></i></span><input name="contact_no" class="form-control" required placeholder="09123456789" value="<?= val($f,'contact_no') ?>"></div></div>
        <div class="col-md-6"><label class="form-label">Email address</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-envelope"></i></span><input type="email" name="email" class="form-control" required value="<?= val($f,'email') ?>"></div></div>
      </div>

      <h3 class="auth-sec"><i class="bi bi-shield-lock"></i> Account</h3>
      <div class="row g-3">
        <div class="col-12"><label class="form-label">Username</label>
          <div class="input-group"><span class="input-group-text"><i class="bi bi-at"></i></span><input name="username" class="form-control" required value="<?= val($f,'username') ?>"></div></div>
        <div class="col-md-6"><label class="form-label">Password</label>
          <div class="input-group"><input type="password" name="password" id="pw1" class="form-control" required minlength="8" maxlength="64" pattern="(?=.*\d).{8,64}" title="At least 8 characters, with at least one number">
          <button type="button" class="btn btn-outline-secondary" data-pw="#pw1" aria-label="Show password"><i class="bi bi-eye"></i></button></div></div>
        <div class="col-md-6"><label class="form-label">Confirm password</label>
          <div class="input-group"><input type="password" name="confirm" id="pw2" class="form-control" required minlength="8" maxlength="64">
          <button type="button" class="btn btn-outline-secondary" data-pw="#pw2" aria-label="Show password"><i class="bi bi-eye"></i></button></div></div>
        <div class="col-12 form-text mt-1">At least 8 characters, with at least one number.</div>
      </div>
      <button class="btn btn-brand btn-lg w-100 mt-4">Submit request</button>
    </form>
  </main>
</div>
<script src="assets/app.js"></script></body></html>
