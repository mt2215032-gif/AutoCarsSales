<?php
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    csrf_check();
    $b = q('SELECT * FROM bookings WHERE id = ? AND user_id = ?', [(int) $_POST['id'], $user['id']])->fetch();
    if ($b && in_array($b['status'], ['pending', 'confirmed'], true) && $b['start_date'] > date('Y-m-d')) {
        q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$b['id']]);
        flash('Reservation #' . $b['id'] . ' has been cancelled.');
    } else {
        flash('That reservation can no longer be cancelled online. Please contact the pickup office.', 'error');
    }
    redirect('bookings.php');
}

$rows = q('SELECT b.*, c.make, c.model, c.year, c.category,
                  po.city AS pickup_city, po.name AS pickup_name, ro.city AS return_city, ro.name AS return_name,
                  (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id) AS paid
           FROM bookings b
           JOIN cars c ON c.id = b.car_id
           JOIN offices po ON po.id = b.pickup_office_id
           JOIN offices ro ON ro.id = b.return_office_id
           WHERE b.user_id = ? ORDER BY b.start_date DESC', [$user['id']])->fetchAll();

$pageTitle = 'My bookings';
require __DIR__ . '/includes/header.php';
?>
<h1>My bookings</h1>
<?php if (!$rows): ?>
  <div class="card empty">You have no reservations yet. <a href="<?= e(url('')) ?>">Find a car</a>.</div>
<?php else: ?>
<div class="card table-wrap">
<table class="table">
  <thead><tr><th>#</th><th>Car</th><th>Pickup</th><th>Return</th><th>Days</th><th>Total</th><th>Paid</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
    <tr>
      <td><?= (int) $b['id'] ?></td>
      <td><?= car_icon($b['category']) ?> <?= e($b['make'] . ' ' . $b['model'] . ' ' . $b['year']) ?></td>
      <td><?= e($b['start_date']) ?><br><span class="muted small"><?= e($b['pickup_city'] . ' — ' . $b['pickup_name']) ?></span></td>
      <td><?= e($b['end_date']) ?><br><span class="muted small"><?= e($b['return_city'] . ' — ' . $b['return_name']) ?></span></td>
      <td><?= (int) $b['days'] ?></td>
      <td><?= money($b['total_amount']) ?><?= $b['one_way_fee'] > 0 ? '<br><span class="muted small">incl. one-way ' . money($b['one_way_fee']) . '</span>' : '' ?></td>
      <td><?= money($b['paid']) ?></td>
      <td><?= status_badge($b['status']) ?></td>
      <td>
        <?php if (in_array($b['status'], ['pending', 'confirmed'], true) && $b['start_date'] > date('Y-m-d')): ?>
          <form method="post" onsubmit="return confirm('Cancel reservation #<?= (int) $b['id'] ?>?');">
            <?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
            <button class="btn btn-small btn-danger" type="submit">Cancel</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
