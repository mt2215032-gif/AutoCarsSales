<?php
require __DIR__ . '/../includes/bootstrap.php';
$staff = require_staff();

const NEXT_STATUSES = [
    'pending'   => ['confirmed' => 'Confirm',                      'cancelled' => 'Cancel'],
    'confirmed' => ['active'    => 'Hand over car (start rental)', 'cancelled' => 'Cancel'],
    'active'    => ['completed' => 'Car returned (complete)'],
    'completed' => [],
    'cancelled' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $bookingId = (int) ($_POST['id'] ?? 0);
    $booking   = q('SELECT * FROM bookings WHERE id = ?', [$bookingId])->fetch();

    if (!$booking) {
        flash('Booking not found.', 'error');
        redirect('admin/bookings.php');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $newStatus = (string) ($_POST['to'] ?? '');
        $allowed   = NEXT_STATUSES[$booking['status']];

        if (!isset($allowed[$newStatus])) {
            flash("Cannot move a {$booking['status']} booking to $newStatus.", 'error');
        } elseif ($newStatus === 'confirmed'
                  && !car_is_free((int) $booking['car_id'], $booking['start_date'], $booking['end_date'], (int) $booking['id'])) {
            flash('Cannot confirm: the car is already held by another booking for these dates.', 'error');
        } else {
            $pdo = db();
            $pdo->beginTransaction();

            q('UPDATE bookings SET status = ? WHERE id = ?', [$newStatus, $bookingId]);

            if ($newStatus === 'completed') {
                q('UPDATE cars SET office_id = ? WHERE id = ?', [$booking['return_office_id'], $booking['car_id']]);

                $newMileage = trim((string) ($_POST['mileage'] ?? ''));
                if ($newMileage !== '' && ctype_digit($newMileage)) {
                    q(
                        'UPDATE cars SET mileage = ? WHERE id = ? AND mileage <= ?',
                        [(int) $newMileage, $booking['car_id'], (int) $newMileage]
                    );
                }
            }

            $pdo->commit();
            flash("Booking #$bookingId is now $newStatus.");
        }
    }

    if ($action === 'payment') {
        $amount = (float) ($_POST['amount'] ?? 0);
        $method = (string) ($_POST['method'] ?? '');

        if ($amount <= 0 || !isset(PAYMENT_METHODS[$method])) {
            flash('Enter a positive amount and a payment method.', 'error');
        } else {
            $reference = trim((string) ($_POST['reference'] ?? ''));
            q(
                'INSERT INTO payments (booking_id, amount, method, reference, paid_at, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$bookingId, round($amount, 2), $method, ($reference !== '' ? $reference : null), date('Y-m-d H:i:s'), $staff['id']]
            );
            flash('Payment of ' . money($amount) . " recorded for booking #$bookingId.");
        }
    }

    if ($action === 'notes') {
        $notes = trim((string) ($_POST['notes'] ?? ''));
        q('UPDATE bookings SET notes = ? WHERE id = ?', [($notes !== '' ? $notes : null), $bookingId]);
        flash('Notes saved.');
    }

    redirect('admin/bookings.php?id=' . $bookingId);
}

if (isset($_GET['id'])) {
    $booking = q(
        'SELECT b.*,
                u.name, u.email, u.phone, u.license_number, u.country AS customer_country,
                c.make, c.model, c.year, c.plate_number, c.category, c.mileage,
                po.city AS pickup_city, po.name AS pickup_name,
                ro.city AS return_city, ro.name AS return_name
         FROM bookings b
         JOIN users u    ON u.id  = b.user_id
         JOIN cars c     ON c.id  = b.car_id
         JOIN offices po ON po.id = b.pickup_office_id
         JOIN offices ro ON ro.id = b.return_office_id
         WHERE b.id = ?',
        [(int) $_GET['id']]
    )->fetch();

    if (!$booking) {
        flash('Booking not found.', 'error');
        redirect('admin/bookings.php');
    }

    $payments = q(
        'SELECT p.*, u.name AS recorded_name
         FROM payments p
         LEFT JOIN users u ON u.id = p.recorded_by
         WHERE p.booking_id = ?
         ORDER BY p.paid_at',
        [$booking['id']]
    )->fetchAll();

    $paid = 0;
    foreach ($payments as $payment) {
        $paid += $payment['amount'];
    }
    $balance = (float) $booking['total_amount'] - $paid;
    $nextStatuses = NEXT_STATUSES[$booking['status']];

    $pageTitle = 'Booking #' . $booking['id'];
    require __DIR__ . '/../includes/header.php';
    ?>

    <p><a href="<?= e(url('admin/bookings.php')) ?>">← All bookings</a></p>
    <div class="page-head"><h1>Booking #<?= (int) $booking['id'] ?> <?= status_badge($booking['status']) ?></h1></div>

    <div class="two-col">

      <div class="card">
        <h2>Rental</h2>
        <table class="spec-table">
          <tr><th>Car</th>
              <td><?= car_icon($booking['category']) ?> <?= e($booking['make'] . ' ' . $booking['model'] . ' ' . $booking['year']) ?>
                  <code><?= e($booking['plate_number']) ?></code></td></tr>
          <tr><th>Pickup</th><td><?= e($booking['start_date']) ?> — <?= e($booking['pickup_city'] . ', ' . $booking['pickup_name']) ?></td></tr>
          <tr><th>Return</th><td><?= e($booking['end_date']) ?> — <?= e($booking['return_city'] . ', ' . $booking['return_name']) ?></td></tr>
          <tr><th>Price</th>
              <td><?= (int) $booking['days'] ?> days × <?= money($booking['daily_rate']) ?>
                  <?= $booking['one_way_fee'] > 0 ? ' + one-way ' . money($booking['one_way_fee']) : '' ?>
                  = <strong><?= money($booking['total_amount']) ?></strong></td></tr>
          <tr><th>Booked</th><td><?= e($booking['created_at']) ?></td></tr>
        </table>

        <h3>Customer</h3>
        <p>
          <?= e($booking['name']) ?><br>
          <a href="mailto:<?= e($booking['email']) ?>"><?= e($booking['email']) ?></a><br>
          <?= e($booking['phone'] ?? '') ?>
          <?php if ($booking['license_number']): ?><br>Licence: <?= e($booking['license_number']) ?><?php endif; ?>
          <?php if ($booking['customer_country']): ?><br><?= e($booking['customer_country']) ?><?php endif; ?>
        </p>

        <?php if ($nextStatuses): ?>
          <h3>Update status</h3>
          <div class="actions">
            <?php foreach ($nextStatuses as $newStatus => $buttonText): ?>
              <form method="post" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
                <input type="hidden" name="to" value="<?= e($newStatus) ?>">

                <?php if ($newStatus === 'completed'): ?>
                  <input type="number" name="mileage" min="<?= (int) $booking['mileage'] ?>"
                         placeholder="Odometer (km), now <?= (int) $booking['mileage'] ?>" class="mileage-input">
                <?php endif; ?>

                <button class="btn <?= $newStatus === 'cancelled' ? 'btn-danger' : '' ?>" type="submit"><?= e($buttonText) ?></button>
              </form>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <h3>Notes</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="notes">
          <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
          <textarea name="notes" rows="3" maxlength="500"><?= e($booking['notes'] ?? '') ?></textarea>
          <button class="btn btn-small btn-ghost" type="submit">Save notes</button>
        </form>
      </div>

      <div class="card">
        <h2>Payments</h2>
        <p>
          Total <strong><?= money($booking['total_amount']) ?></strong> ·
          Paid <strong><?= money($paid) ?></strong> ·
          Balance <strong class="<?= $balance > 0.005 ? 'text-danger' : 'text-ok' ?>"><?= money($balance) ?></strong>
        </p>

        <?php if ($payments): ?>
          <table class="table">
            <tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>By</th></tr>
            <?php foreach ($payments as $payment): ?>
              <tr>
                <td><?= e(substr((string) $payment['paid_at'], 0, 16)) ?></td>
                <td><?= money($payment['amount']) ?></td>
                <td><?= e(PAYMENT_METHODS[$payment['method']] ?? $payment['method']) ?></td>
                <td><?= e($payment['reference'] ?? '') ?></td>
                <td><?= e($payment['recorded_name'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
        <?php else: ?>
          <p class="muted">No payments yet.</p>
        <?php endif; ?>

        <?php if ($booking['status'] !== 'cancelled'): ?>
          <h3>Record a payment</h3>
          <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="payment">
            <input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">

            <label>Amount
              <input type="number" name="amount" step="0.01" min="0.01" required
                     value="<?= $balance > 0 ? e(number_format($balance, 2, '.', '')) : '' ?>">
            </label>
            <label>Method<select name="method"><?= select_options(PAYMENT_METHODS, 'card', true) ?></select></label>
            <label class="span-all">Reference<input name="reference" placeholder="Transaction / receipt no."></label>
            <div class="actions span-all"><button class="btn" type="submit">Record payment</button></div>
          </form>
        <?php endif; ?>
      </div>

    </div>

    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$filters = [
    'q'      => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'office' => (string) ($_GET['office'] ?? ''),
    'from'   => (string) ($_GET['from'] ?? ''),
    'to'     => (string) ($_GET['to'] ?? ''),
];

$conditions = ['1=1'];
$params     = [];

if ($filters['q'] !== '') {
    $conditions[] = '(u.name LIKE ? OR u.email LIKE ? OR c.plate_number LIKE ? OR c.make LIKE ? OR c.model LIKE ? OR CAST(b.id AS CHAR) = ?)';
    $like = '%' . $filters['q'] . '%';
    array_push($params, $like, $like, $like, $like, $like, $filters['q']);
}
if ($filters['status'] !== '') {
    $conditions[] = 'b.status = ?';
    $params[] = $filters['status'];
}
if ($filters['office'] !== '') {
    $conditions[] = '(b.pickup_office_id = ? OR b.return_office_id = ?)';
    array_push($params, $filters['office'], $filters['office']);
}
if (valid_date($filters['from'])) {
    $conditions[] = 'b.end_date >= ?';
    $params[] = $filters['from'];
}
if (valid_date($filters['to'])) {
    $conditions[] = 'b.start_date <= ?';
    $params[] = $filters['to'];
}

$bookings = q(
    'SELECT b.*, u.name, c.make, c.model, c.plate_number,
            po.city AS pickup_city, ro.city AS return_city,
            (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id) AS paid
     FROM bookings b
     JOIN users u    ON u.id  = b.user_id
     JOIN cars c     ON c.id  = b.car_id
     JOIN offices po ON po.id = b.pickup_office_id
     JOIN offices ro ON ro.id = b.return_office_id
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY b.start_date DESC, b.id DESC',
    $params
)->fetchAll();

$officeCities = [];
foreach (offices() as $office) {
    $officeCities[$office['id']] = $office['city'];
}

$pageTitle = 'Bookings';
require __DIR__ . '/../includes/header.php';
?>

<h1>Bookings</h1>

<form class="card inline-filters" method="get">
  <input name="q" placeholder="Customer, plate, car or #" value="<?= e($filters['q']) ?>">
  <select name="status"><option value="">Any status</option><?= select_options(BOOKING_STATUSES, $filters['status']) ?></select>
  <select name="office"><option value="">All offices</option><?= select_options($officeCities, $filters['office'], true) ?></select>
  <label class="inline-label">From <input type="date" name="from" value="<?= e($filters['from']) ?>"></label>
  <label class="inline-label">To <input type="date" name="to" value="<?= e($filters['to']) ?>"></label>
  <button class="btn" type="submit">Filter</button>
</form>

<div class="card table-wrap">
<table class="table">
  <thead>
    <tr><th>#</th><th>Customer</th><th>Car</th><th>Dates</th><th>Route</th><th>Total</th><th>Paid</th><th>Status</th></tr>
  </thead>
  <tbody>
  <?php foreach ($bookings as $booking): ?>
    <?php
      $owesMoney = $booking['paid'] + 0.005 < $booking['total_amount'] && $booking['status'] !== 'cancelled';
      $isOneWay  = $booking['pickup_city'] !== $booking['return_city'];
    ?>
    <tr>
      <td><a href="<?= e(url('admin/bookings.php?id=' . $booking['id'])) ?>"><?= (int) $booking['id'] ?></a></td>
      <td><?= e($booking['name']) ?></td>
      <td><?= e($booking['make'] . ' ' . $booking['model']) ?> <span class="muted small"><?= e($booking['plate_number']) ?></span></td>
      <td class="nowrap"><?= e($booking['start_date']) ?> → <?= e($booking['end_date']) ?></td>
      <td><?= e($booking['pickup_city']) ?><?= $isOneWay ? ' → ' . e($booking['return_city']) : '' ?></td>
      <td><?= money($booking['total_amount']) ?></td>
      <td class="<?= $owesMoney ? 'text-danger' : '' ?>"><?= money($booking['paid']) ?></td>
      <td><?= status_badge($booking['status']) ?></td>
    </tr>
  <?php endforeach; ?>

  <?php if (!$bookings): ?>
    <tr><td colspan="8" class="muted">No bookings found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
