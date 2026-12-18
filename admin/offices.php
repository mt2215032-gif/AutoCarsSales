<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

$fields = ['name', 'city', 'country', 'address', 'phone', 'email'];
$errors = [];
$office = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_admin();
    $id = (int) ($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        $inUse = q('SELECT (SELECT COUNT(*) FROM cars WHERE office_id = ?) + (SELECT COUNT(*) FROM bookings WHERE pickup_office_id = ? OR return_office_id = ?)', [$id, $id, $id])->fetchColumn();
        if ($inUse > 0) {
            flash('This office still has cars or bookings and cannot be deleted. Move its cars first.', 'error');
        } else {
            q('DELETE FROM offices WHERE id = ?', [$id]);
            flash('Office deleted.');
        }
        redirect('admin/offices.php');
    }

    $office = ['id' => $id];
    foreach ($fields as $k) { $office[$k] = trim((string) ($_POST[$k] ?? '')); }
    foreach (['name', 'city', 'country', 'address'] as $k) {
        if ($office[$k] === '') { $errors[] = ucfirst($k) . ' is required.'; }
    }
    if ($office['email'] !== '' && !filter_var($office['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Email is not valid.'; }

    if (!$errors) {
        $values = array_map(fn($k) => $office[$k] === '' ? null : $office[$k], $fields);
        if ($id) {
            q('UPDATE offices SET name = ?, city = ?, country = ?, address = ?, phone = ?, email = ? WHERE id = ?', array_merge($values, [$id]));
            flash('Office updated.');
        } else {
            q('INSERT INTO offices (name, city, country, address, phone, email) VALUES (?, ?, ?, ?, ?, ?)', $values);
            flash('Office added.');
        }
        redirect('admin/offices.php');
    }
} elseif (isset($_GET['edit'])) {
    $office = q('SELECT * FROM offices WHERE id = ?', [(int) $_GET['edit']])->fetch() ?: null;
}
$office = $office ?? array_fill_keys(array_merge(['id'], $fields), '');

$rows = q("SELECT o.*,
             (SELECT COUNT(*) FROM cars c WHERE c.office_id = o.id AND c.status <> 'retired') AS cars,
             (SELECT COUNT(*) FROM bookings b WHERE b.pickup_office_id = o.id AND b.status IN ('pending','confirmed','active')) AS open_bookings
           FROM offices o ORDER BY o.country, o.city")->fetchAll();
$isAdmin = current_user()['role'] === 'admin';

$pageTitle = 'Offices';
require __DIR__ . '/../includes/header.php';
?>
<h1>Offices</h1>
<div class="card table-wrap">
<table class="table">
  <thead><tr><th>Office</th><th>Location</th><th>Contact</th><th>Cars</th><th>Open bookings</th><?= $isAdmin ? '<th></th>' : '' ?></tr></thead>
  <tbody>
  <?php foreach ($rows as $o): ?>
    <tr>
      <td><strong><?= e($o['name']) ?></strong><br><span class="muted small"><?= e($o['address']) ?></span></td>
      <td><?= e($o['city'] . ', ' . $o['country']) ?></td>
      <td class="small"><?= e($o['phone'] ?? '') ?><br><?= e($o['email'] ?? '') ?></td>
      <td><a href="<?= e(url('admin/cars.php?office=' . $o['id'])) ?>"><?= (int) $o['cars'] ?></a></td>
      <td><?= (int) $o['open_bookings'] ?></td>
      <?php if ($isAdmin): ?>
      <td class="nowrap">
        <a class="btn btn-small btn-ghost" href="<?= e(url('admin/offices.php?edit=' . $o['id'])) ?>#form">Edit</a>
        <form method="post" class="inline" onsubmit="return confirm('Delete this office?');">
          <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $o['id'] ?>">
          <button class="btn btn-small btn-danger" type="submit">Delete</button>
        </form>
      </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>

<?php if ($isAdmin): ?>
<form id="form" class="card form-grid" method="post">
  <h2 class="span-all"><?= $office['id'] ? 'Edit office' : 'Add an office' ?></h2>
  <?php foreach ($errors as $err): ?><div class="alert alert-error span-all"><?= e($err) ?></div><?php endforeach; ?>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $office['id'] ?>">
  <label>Name<input name="name" required value="<?= e($office['name']) ?>"></label>
  <label>City<input name="city" required value="<?= e($office['city']) ?>"></label>
  <label>Country<input name="country" required value="<?= e($office['country']) ?>"></label>
  <label>Phone<input name="phone" value="<?= e($office['phone']) ?>"></label>
  <label class="span-all">Address<input name="address" required value="<?= e($office['address']) ?>"></label>
  <label>Email<input type="email" name="email" value="<?= e($office['email']) ?>"></label>
  <div class="actions span-all">
    <button class="btn" type="submit">Save office</button>
    <?php if ($office['id']): ?><a class="btn btn-ghost" href="<?= e(url('admin/offices.php')) ?>">Cancel</a><?php endif; ?>
  </div>
</form>
<?php else: ?>
<p class="muted">Only administrators can add or change offices.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
