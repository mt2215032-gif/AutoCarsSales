<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'role') {
    csrf_check();
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);
    $role = (string) ($_POST['role'] ?? '');
    if ($id === (int) $me['id']) {
        flash('You cannot change your own role.', 'error');
    } elseif (in_array($role, ['customer', 'staff', 'admin'], true)) {
        q('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
        flash('Role updated.');
    }
    redirect('admin/customers.php');
}

$fq = trim((string) ($_GET['q'] ?? ''));
$fr = (string) ($_GET['role'] ?? '');
$where = ['1=1']; $params = [];
if ($fq !== '') { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)'; array_push($params, "%$fq%", "%$fq%", "%$fq%"); }
if (in_array($fr, ['customer', 'staff', 'admin'], true)) { $where[] = 'u.role = ?'; $params[] = $fr; }

$rows = q("SELECT u.*,
             (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS bookings,
             (SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE b.user_id = u.id) AS spent
           FROM users u WHERE " . implode(' AND ', $where) . ' ORDER BY u.created_at DESC, u.id DESC', $params)->fetchAll();
$isAdmin = $me['role'] === 'admin';

$pageTitle = 'Customers';
require __DIR__ . '/../includes/header.php';
?>
<h1>Customers &amp; users</h1>
<form class="card inline-filters" method="get">
  <input name="q" placeholder="Name, email or phone" value="<?= e($fq) ?>">
  <select name="role"><option value="">All roles</option><?= select_options(['customer' => 'Customer', 'staff' => 'Staff', 'admin' => 'Admin'], $fr, true) ?></select>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="card table-wrap">
<table class="table">
  <thead><tr><th>Name</th><th>Contact</th><th>Licence</th><th>Bookings</th><th>Paid</th><th>Joined</th><th>Role</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $u): ?>
    <tr>
      <td><?= e($u['name']) ?><?= $u['country'] ? '<br><span class="muted small">' . e($u['country']) . '</span>' : '' ?></td>
      <td class="small"><a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a><br><?= e($u['phone'] ?? '') ?></td>
      <td class="small"><?= e($u['license_number'] ?? '') ?></td>
      <td><a href="<?= e(url('admin/bookings.php?q=' . urlencode($u['email']))) ?>"><?= (int) $u['bookings'] ?></a></td>
      <td><?= money($u['spent']) ?></td>
      <td class="small"><?= e(substr((string) $u['created_at'], 0, 10)) ?></td>
      <td>
        <?php if ($isAdmin && (int) $u['id'] !== (int) $me['id']): ?>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <select name="role" onchange="this.form.submit()"><?= select_options(['customer' => 'Customer', 'staff' => 'Staff', 'admin' => 'Admin'], $u['role'], true) ?></select>
          </form>
        <?php else: ?>
          <?= e(ucfirst($u['role'])) ?>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No users found.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
