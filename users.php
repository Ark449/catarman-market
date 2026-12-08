<?php
require 'config.php'; require_login();
if (!is_admin()) { flash('Only administrators can manage users.', 'danger'); back('index.php'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  check_csrf();
  $id = (int)($_POST['id'] ?? 0); $act = $_POST['action'] ?? '';
  try {
    if ($id === (int)$_SESSION['uid'] && $act !== 'reset') throw new RuntimeException('You cannot change your own account here.');
    $set = ['approve' => 'approved', 'reject' => 'rejected', 'disable' => 'disabled'];
    if (isset($set[$act])) {
      $pdo->prepare('UPDATE users SET status=? WHERE id=?')->execute([$set[$act], $id]); flash('User ' . $set[$act] . '.');
    } elseif ($act === 'role') {
      $pdo->prepare("UPDATE users SET role=IF(role='admin','staff','admin') WHERE id=?")->execute([$id]); flash('Role updated.');
    } elseif ($act === 'reset') {
      if (!valid_password($_POST['password'] ?? '')) throw new RuntimeException(PASSWORD_RULE);
      $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]); flash('Password reset.');
    } elseif ($act === 'delete') {
      $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); flash('User deleted.');
    }
  } catch (RuntimeException $ex) { flash($ex->getMessage(), 'danger'); }
  catch (PDOException $ex) { flash('Database error.', 'danger'); }
  back('users.php');
}
$rows = $pdo->query("SELECT id, user_code, username, full_name, contact_no, email, birth_date, role, status, created_at FROM users ORDER BY FIELD(status,'pending','approved','disabled','rejected'), created_at DESC")->fetchAll();
$badge = ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger', 'disabled' => 'secondary'];
$title = 'Users'; include 'includes/header.php';
function act($id, $a, $label, $cls) {
  return '<form method="post" class="d-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="action" value="' . $a . '"><button class="btn btn-sm btn-outline-' . $cls . '">' . $label . '</button></form> ';
}
?>
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h3 m-0">Users</h1><input id="search" class="form-control w-auto" placeholder="Search users"></div>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle m-0" id="tbl">
<thead><tr><th>ID</th><th>Name</th><th>Age</th><th>Contact</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $me = $r['id'] == $_SESSION['uid']; ?><tr>
  <td class="text-nowrap"><?= e($r['user_code']) ?></td>
  <td><div class="fw-semibold"><?= e($r['full_name']) ?><?= $me ? ' <span class="text-secondary small fw-normal">(you)</span>' : '' ?></div>
      <div class="small text-secondary">@<?= e($r['username']) ?> · requested <?= e(date('M j, Y', strtotime($r['created_at']))) ?></div></td>
  <td><?= e(age_from($r['birth_date'])) ?></td>
  <td><?= e($r['contact_no']) ?><div class="small text-secondary"><?= e($r['email']) ?></div></td>
  <td><?= e($r['role']) ?></td>
  <td><span class="badge text-bg-<?= $badge[$r['status']] ?>"><?= e($r['status']) ?></span></td>
  <td><div class="d-flex flex-wrap gap-1 justify-content-end user-actions">
    <?php if (!$me): ?>
      <?php if (in_array($r['status'], ['pending', 'rejected', 'disabled'])) echo act($r['id'], 'approve', $r['status'] === 'pending' ? 'Approve' : 'Re-enable', 'success'); ?>
      <?php if ($r['status'] === 'pending') echo act($r['id'], 'reject', 'Reject', 'danger'); ?>
      <?php if ($r['status'] === 'approved') echo act($r['id'], 'disable', 'Disable', 'secondary'); ?>
      <?php if ($r['status'] === 'approved') echo act($r['id'], 'role', $r['role'] === 'admin' ? 'Make staff' : 'Make admin', 'primary'); ?>
    <?php endif; ?>
    <button class="btn btn-sm btn-outline-dark" data-bs-toggle="modal" data-bs-target="#fm" data-row='<?= e(json_encode(['id' => $r['id'], 'who' => $r['full_name']])) ?>'><i class="bi bi-key"></i> Reset password</button>
    <?php if (!$me): ?><form method="post" class="d-inline" data-confirm="Delete <?= e($r['username']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger" title="Delete user"><i class="bi bi-trash"></i></button></form><?php endif; ?>
  </div></td></tr>
<?php endforeach; ?></tbody></table></div></div>

<div class="modal fade" id="fm" data-label="password"><div class="modal-dialog"><form method="post" class="modal-content"><?= csrf_field() ?>
  <input type="hidden" name="action" value="reset"><input type="hidden" name="id"><input type="hidden" name="who">
  <div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><label class="form-label">New password</label><input type="password" name="password" class="form-control" required minlength="8" maxlength="64" pattern="(?=.*\d).{8,64}"><div class="form-text">At least 8 characters, with at least one number.</div></div>
  <div class="modal-footer"><button class="btn btn-brand">Reset password</button></div></form></div></div>
<?php include 'includes/footer.php'; ?>
