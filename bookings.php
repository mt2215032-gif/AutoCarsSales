<?php
require __DIR__ . '/includes/bootstrap.php';

$user = require_login();
$today = date('Y-m-d');

function customer_can_cancel(array $booking, string $today): bool
{
    return in_array($booking['status'], ['pending', 'confirmed'], true)
        && $booking['start_date'] > $today;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    csrf_check();

    $booking = q(
        'SELECT * FROM bookings WHERE id = ? AND user_id = ?',
        [(int) $_POST['id'], $user['id']]
    )->fetch();

    if ($booking && customer_can_cancel($booking, $today)) {
        q("UPDATE bookings SET status = 'cancelled' WHERE id = ?", [$booking['id']]);
        flash('Reservation #' . $booking['id'] . ' has been cancelled.');
    } else {
        flash('That reservation can no longer be cancelled online. Please contact the pickup office.', 'error');
    }

    redirect('bookings.php');
}

$bookings = q(
    'SELECT b.*,
            c.make, c.model, c.year, c.category,
            po.city AS pickup_city, po.name AS pickup_name,
            ro.city AS return_city, ro.name AS return_name,
            (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id) AS paid
     FROM bookings b
     JOIN cars c     ON c.id  = b.car_id
     JOIN offices po ON po.id = b.pickup_office_id
     JOIN offices ro ON ro.id = b.return_office_id
     WHERE b.user_id = ?
     ORDER BY b.start_date DESC',
    [$user['id']]
)->fetchAll();

$pageTitle = 'My bookings';
require __DIR__ . '/includes/header.php';
?>

<h1>My bookings</h1>

<?php if (!$bookings): ?>
  <div class="card empty">You have no reservations yet. <a href="<?= e(url('')) ?>">Find a car</a>.</div>
<?php else: ?>

<div class="card table-wrap">
<table class="table">
  <thead>
    <tr><th>#</th><th>Car</th><th>Pickup</th><th>Return</th><th>Days</th><th>Total</th><th>Paid</th><th>Status</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($bookings as $booking): ?>
    <tr>
      <td><?= (int) $booking['id'] ?></td>
      <td><?= car_icon($booking['category']) ?> <?= e($booking['make'] . ' ' . $booking['model'] . ' ' . $booking['year']) ?></td>
      <td>
        <?= e($booking['start_date']) ?><br>
        <span class="muted small"><?= e($booking['pickup_city'] . ' — ' . $booking['pickup_name']) ?></span>
      </td>
      <td>
        <?= e($booking['end_date']) ?><br>
        <span class="muted small"><?= e($booking['return_city'] . ' — ' . $booking['return_name']) ?></span>
      </td>
      <td><?= (int) $booking['days'] ?></td>
      <td>
        <?= money($booking['total_amount']) ?>
        <?php if ($booking['one_way_fee'] > 0): ?>
          <br><span class="muted small">incl. one-way <?= money($booking['one_way_fee']) ?></span>
        <?php endif; ?>
      </td>
      <td><?= money($booking['paid']) ?></td>
      <td><?= status_badge($booking['status']) ?></td>
      <td>
        <?php if (customer_can_cancel($booking, $today)): ?>
          <form method="post" onsubmit="return confirm('Cancel reservation #<?= (int) $booking['id'] ?>?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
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
