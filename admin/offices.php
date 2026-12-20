<?php
require __DIR__ . '/../includes/bootstrap.php';
$user = require_staff();
$isAdmin = $user['role'] === 'admin';

$emptyOffice = [
    'id'      => 0,
    'name'    => '',
    'city'    => '',
    'country' => '',
    'address' => '',
    'phone'   => '',
    'email'   => '',
];
$office = $emptyOffice;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    require_admin();
    $officeId = (int) ($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        $carCount = q('SELECT COUNT(*) FROM cars WHERE office_id = ?', [$officeId])->fetchColumn();
        $bookingCount = q(
            'SELECT COUNT(*) FROM bookings WHERE pickup_office_id = ? OR return_office_id = ?',
            [$officeId, $officeId]
        )->fetchColumn();

        if ($carCount > 0 || $bookingCount > 0) {
            flash('This office still has cars or bookings and cannot be deleted. Move its cars first.', 'error');
        } else {
            q('DELETE FROM offices WHERE id = ?', [$officeId]);
            flash('Office deleted.');
        }
        redirect('admin/offices.php');
    }

    $office = ['id' => $officeId];
    foreach (['name', 'city', 'country', 'address', 'phone', 'email'] as $field) {
        $office[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    foreach (['name', 'city', 'country', 'address'] as $field) {
        if ($office[$field] === '') {
            $errors[] = ucfirst($field) . ' is required.';
        }
    }
    if ($office['email'] !== '' && !filter_var($office['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email is not valid.';
    }

    if (!$errors) {
        $phone = $office['phone'] !== '' ? $office['phone'] : null;
        $email = $office['email'] !== '' ? $office['email'] : null;

        if ($officeId) {
            q(
                'UPDATE offices SET name = ?, city = ?, country = ?, address = ?, phone = ?, email = ? WHERE id = ?',
                [$office['name'], $office['city'], $office['country'], $office['address'], $phone, $email, $officeId]
            );
            flash('Office updated.');
        } else {
            q(
                'INSERT INTO offices (name, city, country, address, phone, email) VALUES (?, ?, ?, ?, ?, ?)',
                [$office['name'], $office['city'], $office['country'], $office['address'], $phone, $email]
            );
            flash('Office added.');
        }
        redirect('admin/offices.php');
    }
} elseif (isset($_GET['edit'])) {
    $found = q('SELECT * FROM offices WHERE id = ?', [(int) $_GET['edit']])->fetch();
    if ($found) {
        $office = $found;
    }
}

$officeList = q(
    "SELECT o.*,
            (SELECT COUNT(*) FROM cars c WHERE c.office_id = o.id AND c.status <> 'retired') AS cars,
            (SELECT COUNT(*) FROM bookings b
             WHERE b.pickup_office_id = o.id AND b.status IN ('pending', 'confirmed', 'active')) AS open_bookings
     FROM offices o
     ORDER BY o.country, o.city"
)->fetchAll();

$pageTitle = 'Offices';
require __DIR__ . '/../includes/header.php';
?>

<h1>Offices</h1>

<div class="card table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>Office</th><th>Location</th><th>Contact</th><th>Cars</th><th>Open bookings</th>
      <?php if ($isAdmin): ?><th></th><?php endif; ?>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($officeList as $row): ?>
    <tr>
      <td><strong><?= e($row['name']) ?></strong><br><span class="muted small"><?= e($row['address']) ?></span></td>
      <td><?= e($row['city'] . ', ' . $row['country']) ?></td>
      <td class="small"><?= e($row['phone'] ?? '') ?><br><?= e($row['email'] ?? '') ?></td>
      <td><a href="<?= e(url('admin/cars.php?office=' . $row['id'])) ?>"><?= (int) $row['cars'] ?></a></td>
      <td><?= (int) $row['open_bookings'] ?></td>
      <?php if ($isAdmin): ?>
        <td class="nowrap">
          <a class="btn btn-small btn-ghost" href="<?= e(url('admin/offices.php?edit=' . $row['id'])) ?>#form">Edit</a>
          <form method="post" class="inline" onsubmit="return confirm('Delete this office?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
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

  <?php foreach ($errors as $error): ?>
    <div class="alert alert-error span-all"><?= e($error) ?></div>
  <?php endforeach; ?>

  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $office['id'] ?>">
  <label>Name<input name="name" required value="<?= e($office['name']) ?>"></label>
  <label>City<input name="city" required value="<?= e($office['city']) ?>"></label>
  <label>Country<input name="country" required value="<?= e($office['country']) ?>"></label>
  <label>Phone<input name="phone" value="<?= e($office['phone']) ?>"></label>
  <label class="span-all">Address<input name="address" required value="<?= e($office['address']) ?>"></label>
  <label>Email<input type="email" name="email" value="<?= e($office['email']) ?>"></label>

  <div class="actions span-all">
    <button class="btn" type="submit">Save office</button>
    <?php if ($office['id']): ?>
      <a class="btn btn-ghost" href="<?= e(url('admin/offices.php')) ?>">Cancel</a>
    <?php endif; ?>
  </div>
</form>
<?php else: ?>
<p class="muted">Only administrators can add or change offices.</p>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
