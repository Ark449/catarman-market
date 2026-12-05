<?php
session_start();
date_default_timezone_set('Asia/Manila');
const DB_HOST = 'localhost', DB_NAME = 'catarman_market', DB_USER = 'root', DB_PASS = '';
try {
  $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (PDOException $ex) { die('Cannot connect to the database. Import schema.sql and check config.php.'); }

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function peso($n) { return '₱' . number_format((float)$n, 2); }
function csrf() { if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(16)); return $_SESSION['t']; }
function csrf_field() { return '<input type="hidden" name="_t" value="' . csrf() . '">'; }
function check_csrf() {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['t'] ?? '', $_POST['_t'] ?? '')) die('Invalid form token. Go back and try again.');
}
function require_login() {
  global $pdo;
  if (!empty($_SESSION['uid'])) {
    $s = $pdo->prepare('SELECT status, role FROM users WHERE id=?'); $s->execute([$_SESSION['uid']]); $u = $s->fetch();
    if ($u && $u['status'] === 'approved') { $_SESSION['role'] = $u['role']; return; }
    session_destroy(); session_start();
  }
  header('Location: login.php'); exit;
}
function is_admin() { return ($_SESSION['role'] ?? '') === 'admin'; }
function flash($msg = null, $type = 'success') {
  if ($msg) { $_SESSION['f'] = [$msg, $type]; return null; }
  $f = $_SESSION['f'] ?? null; unset($_SESSION['f']); return $f;
}
function back($to) { header('Location: ' . $to); exit; }

function gen_user_code($pdo) {
  $y = date('Y');
  $s = $pdo->prepare('SELECT MAX(user_code) FROM users WHERE user_code LIKE ?'); $s->execute([$y . '-%']);
  $m = $s->fetchColumn();
  return sprintf('%s-%04d', $y, $m ? ((int)substr($m, 5)) + 1 : 1);
}
function make_full_name($f, $m, $s, $x) {
  return trim(implode(' ', array_filter([$f, $m !== '' ? mb_substr($m, 0, 1) . '.' : '', $s, $x])));
}
function valid_password($p) { return (bool)preg_match('/^(?=.*\d).{8,64}$/', $p); }
const PASSWORD_RULE = 'Password must be at least 8 characters and include at least one number.';
function age_from($d) { return $d ? (new DateTime($d))->diff(new DateTime('today'))->y : ''; }
