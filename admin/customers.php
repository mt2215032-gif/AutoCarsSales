<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_staff();
$isAdmin = $me['role'] === 'admin';

$roles = [
    'customer' => 'Customer',
    'staff'    => 'Staff',
    'admin'    => 'Admin',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'role') {
    csrf_check();
    require_admin();

    $userId  = (int) ($_POST['id'] ?? 0);
    $newRole = (string) ($_POST['role'] ?? '');

    if ($userId === (int) $me['id']) {
        flash('You cannot change your own role.', 'error');
    } elseif (isset($roles[$newRole])) {
        q('UPDATE users SET role = ? WHERE id = ?', [$newRole, $userId]);
        flash('Role updated.');
    }
    redirect('admin/customers.php');
}

$searchText = trim((string) ($_GET['q'] ?? ''));
$roleFilter = (string) ($_GET['role'] ?? '');

$conditions = ['1=1'];
$params = [];

if ($searchText !== '') {
    $conditions[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $searchText . '%';
    array_push($params, $like, $like, $like);
}
if (isset($roles[$roleFilter])) {
    $conditions[] = 'u.role = ?';
    $params[] = $roleFilter;
}

$users = q(
    'SELECT u.*,
            (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS bookings,
            (SELECT COALESCE(SUM(p.amount), 0)
             FROM payments p
             JOIN bookings b ON b.id = p.booking_id
             WHERE b.user_id = u.id) AS spent
     FROM users u
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY u.created_at DESC, u.id DESC',
    $params
)->fetchAll();

$pageTitle = 'Customers';
require __DIR__ . '/../includes/header.php';
?>

<h1>Customers &amp; users</h1>

<form class="card inline-filters" method="get">
  <input name="q" placeholder="Name, email or phone" value="<?= e($searchText) ?>">
  <select name="role"><option value="">All roles</option><?= select_options($roles, $roleFilter, true) ?></select>
  <button class="btn" type="submit">Filter</button>
</form>

<div class="card table-wrap">
<table class="table">
  <thead>
    <tr><th>Name</th><th>Contact</th><th>Licence</th><th>Bookings</th><th>Paid</th><th>Joined</th><th>Role</th></tr>
  </thead>
  <tbody>
  <?php foreach ($users as $user): ?>
    <tr>
      <td>
        <?= e($user['name']) ?>
        <?php if ($user['country']): ?><br><span class="muted small"><?= e($user['country']) ?></span><?php endif; ?>
      </td>
      <td class="small"><a href="mailto:<?= e($user['email']) ?>"><?= e($user['email']) ?></a><br><?= e($user['phone'] ?? '') ?></td>
      <td class="small"><?= e($user['license_number'] ?? '') ?></td>
      <td><a href="<?= e(url('admin/bookings.php?q=' . urlencode($user['email']))) ?>"><?= (int) $user['bookings'] ?></a></td>
      <td><?= money($user['spent']) ?></td>
      <td class="small"><?= e(substr((string) $user['created_at'], 0, 10)) ?></td>
      <td>
        <?php if ($isAdmin && (int) $user['id'] !== (int) $me['id']): ?>
          <form method="post" class="inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="role">
            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
            <select name="role" onchange="this.form.submit()"><?= select_options($roles, $user['role'], true) ?></select>
          </form>
        <?php else: ?>
          <?= e(ucfirst($user['role'])) ?>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>

  <?php if (!$users): ?>
    <tr><td colspan="7" class="muted">No users found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
