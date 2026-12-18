<?php
require __DIR__ . '/../includes/bootstrap.php';
$staff = require_staff();

// Allowed status transitions for the admin desk.
const TRANSITIONS = [
    'pending'   => ['confirmed' => 'Confirm', 'cancelled' => 'Cancel'],
    'confirmed' => ['active' => 'Hand over car (start rental)', 'cancelled' => 'Cancel'],
    'active'    => ['completed' => 'Car returned (complete)'],
    'completed' => [],
    'cancelled' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $b = q('SELECT * FROM bookings WHERE id = ?', [$id])->fetch();
    if (!$b) { flash('Booking not found.', 'error'); redirect('admin/bookings.php'); }

    switch ($_POST['action'] ?? '') {
        case 'status':
            $to = (string) ($_POST['to'] ?? '');
            if (!isset(TRANSITIONS[$b['status']][$to])) {
                flash("Cannot move a {$b['status']} booking to $to.", 'error');
                break;
            }
            if ($to === 'confirmed' && !car_is_free((int) $b['car_id'], $b['start_date'], $b['end_date'], (int) $b['id'])) {
                flash('Cannot confirm: the car is already held by another booking for these dates.', 'error');
                break;
            }
            $pdo = db();
            $pdo->beginTransaction();
            q('UPDATE bookings SET status = ? WHERE id = ?', [$to, $id]);
            if ($to === 'completed') {
                // The car now lives at the office it was returned to.
                $mileage = trim((string) ($_POST['mileage'] ?? ''));
                q('UPDATE cars SET office_id = ? WHERE id = ?', [$b['return_office_id'], $b['car_id']]);
                if ($mileage !== '' && ctype_digit($mileage)) {
                    q('UPDATE cars SET mileage = ? WHERE id = ? AND mileage <= ?', [(int) $mileage, $b['car_id'], (int) $mileage]);
                }
            }
            $pdo->commit();
            flash("Booking #$id is now $to.");
            break;

        case 'payment':
            $amount = (float) ($_POST['amount'] ?? 0);
            $method = (string) ($_POST['method'] ?? '');
            if ($amount <= 0 || !isset(PAYMENT_METHODS[$method])) {
                flash('Enter a positive amount and a payment method.', 'error');
                break;
            }
            $ref = trim((string) ($_POST['reference'] ?? ''));
            q('INSERT INTO payments (booking_id, amount, method, reference, paid_at, recorded_by) VALUES (?, ?, ?, ?, ?, ?)',
              [$id, round($amount, 2), $method, $ref !== '' ? $ref : null, date('Y-m-d H:i:s'), $staff['id']]);
            flash('Payment of ' . money($amount) . " recorded for booking #$id.");
            break;

        case 'notes':
            $notes = trim((string) ($_POST['notes'] ?? ''));
            q('UPDATE bookings SET notes = ? WHERE id = ?', [$notes !== '' ? $notes : null, $id]);
            flash('Notes saved.');
            break;
    }
    redirect('admin/bookings.php?id=' . $id);
}

/* ---------- Detail view ---------- */
if (isset($_GET['id'])) {
    $b = q('SELECT b.*, u.name, u.email, u.phone, u.license_number, u.country AS customer_country,
                   c.make, c.model, c.year, c.plate_number, c.category, c.mileage,
                   po.city AS pickup_city, po.name AS pickup_name, ro.city AS return_city, ro.name AS return_name
            FROM bookings b JOIN users u ON u.id = b.user_id JOIN cars c ON c.id = b.car_id
            JOIN offices po ON po.id = b.pickup_office_id JOIN offices ro ON ro.id = b.return_office_id
            WHERE b.id = ?', [(int) $_GET['id']])->fetch();
    if (!$b) { flash('Booking not found.', 'error'); redirect('admin/bookings.php'); }
    $payments = q('SELECT p.*, u.name AS recorded_name FROM payments p LEFT JOIN users u ON u.id = p.recorded_by WHERE p.booking_id = ? ORDER BY p.paid_at', [$b['id']])->fetchAll();
    $paid = array_sum(array_column($payments, 'amount'));
    $balance = (float) $b['total_amount'] - $paid;

    $pageTitle = 'Booking #' . $b['id'];
    require __DIR__ . '/../includes/header.php';
    ?>
    <p><a href="<?= e(url('admin/bookings.php')) ?>">← All bookings</a></p>
    <div class="page-head"><h1>Booking #<?= (int) $b['id'] ?> <?= status_badge($b['status']) ?></h1></div>
    <div class="two-col">
      <div class="card">
        <h2>Rental</h2>
        <table class="spec-table">
          <tr><th>Car</th><td><?= car_icon($b['category']) ?> <?= e($b['make'] . ' ' . $b['model'] . ' ' . $b['year']) ?> <code><?= e($b['plate_number']) ?></code></td></tr>
          <tr><th>Pickup</th><td><?= e($b['start_date']) ?> — <?= e($b['pickup_city'] . ', ' . $b['pickup_name']) ?></td></tr>
          <tr><th>Return</th><td><?= e($b['end_date']) ?> — <?= e($b['return_city'] . ', ' . $b['return_name']) ?></td></tr>
          <tr><th>Price</th><td><?= (int) $b['days'] ?> days × <?= money($b['daily_rate']) ?><?= $b['one_way_fee'] > 0 ? ' + one-way ' . money($b['one_way_fee']) : '' ?> = <strong><?= money($b['total_amount']) ?></strong></td></tr>
          <tr><th>Booked</th><td><?= e($b['created_at']) ?></td></tr>
        </table>
        <h3>Customer</h3>
        <p><?= e($b['name']) ?><br><a href="mailto:<?= e($b['email']) ?>"><?= e($b['email']) ?></a><br><?= e($b['phone'] ?? '') ?>
          <?= $b['license_number'] ? '<br>Licence: ' . e($b['license_number']) : '' ?><?= $b['customer_country'] ? '<br>' . e($b['customer_country']) : '' ?></p>

        <?php if (TRANSITIONS[$b['status']]): ?>
          <h3>Update status</h3>
          <div class="actions">
          <?php foreach (TRANSITIONS[$b['status']] as $to => $label): ?>
            <form method="post" class="inline">
              <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><input type="hidden" name="to" value="<?= e($to) ?>">
              <?php if ($to === 'completed'): ?>
                <input type="number" name="mileage" min="<?= (int) $b['mileage'] ?>" placeholder="Odometer (km), now <?= (int) $b['mileage'] ?>" class="mileage-input">
              <?php endif; ?>
              <button class="btn <?= $to === 'cancelled' ? 'btn-danger' : '' ?>" type="submit"><?= e($label) ?></button>
            </form>
          <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <h3>Notes</h3>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="notes"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <textarea name="notes" rows="3" maxlength="500"><?= e($b['notes'] ?? '') ?></textarea>
          <button class="btn btn-small btn-ghost" type="submit">Save notes</button>
        </form>
      </div>

      <div class="card">
        <h2>Payments</h2>
        <p>Total <strong><?= money($b['total_amount']) ?></strong> · Paid <strong><?= money($paid) ?></strong> ·
           Balance <strong class="<?= $balance > 0.005 ? 'text-danger' : 'text-ok' ?>"><?= money($balance) ?></strong></p>
        <?php if ($payments): ?>
          <table class="table"><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>By</th></tr>
            <?php foreach ($payments as $p): ?>
              <tr><td><?= e(substr((string) $p['paid_at'], 0, 16)) ?></td><td><?= money($p['amount']) ?></td><td><?= e(PAYMENT_METHODS[$p['method']] ?? $p['method']) ?></td>
                  <td><?= e($p['reference'] ?? '') ?></td><td><?= e($p['recorded_name'] ?? '') ?></td></tr>
            <?php endforeach; ?>
          </table>
        <?php else: ?><p class="muted">No payments yet.</p><?php endif; ?>

        <?php if ($b['status'] !== 'cancelled'): ?>
        <h3>Record a payment</h3>
        <form method="post" class="form-grid">
          <?= csrf_field() ?><input type="hidden" name="action" value="payment"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <label>Amount<input type="number" name="amount" step="0.01" min="0.01" required value="<?= $balance > 0 ? e(number_format($balance, 2, '.', '')) : '' ?>"></label>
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

/* ---------- List view ---------- */
$f = [
    'q'      => trim((string) ($_GET['q'] ?? '')),
    'status' => (string) ($_GET['status'] ?? ''),
    'office' => (string) ($_GET['office'] ?? ''),
    'from'   => (string) ($_GET['from'] ?? ''),
    'to'     => (string) ($_GET['to'] ?? ''),
];
$where = ['1=1']; $params = [];
if ($f['q'] !== '') {
    $where[] = '(u.name LIKE ? OR u.email LIKE ? OR c.plate_number LIKE ? OR c.make LIKE ? OR c.model LIKE ? OR CAST(b.id AS CHAR) = ?)';
    $like = '%' . $f['q'] . '%';
    array_push($params, $like, $like, $like, $like, $like, $f['q']);
}
if ($f['status'] !== '') { $where[] = 'b.status = ?'; $params[] = $f['status']; }
if ($f['office'] !== '') { $where[] = '(b.pickup_office_id = ? OR b.return_office_id = ?)'; array_push($params, $f['office'], $f['office']); }
if (valid_date($f['from'])) { $where[] = 'b.end_date >= ?'; $params[] = $f['from']; }
if (valid_date($f['to']))   { $where[] = 'b.start_date <= ?'; $params[] = $f['to']; }

$rows = q('SELECT b.*, u.name, c.make, c.model, c.plate_number, po.city AS pickup_city, ro.city AS return_city,
                  (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id) AS paid
           FROM bookings b JOIN users u ON u.id = b.user_id JOIN cars c ON c.id = b.car_id
           JOIN offices po ON po.id = b.pickup_office_id JOIN offices ro ON ro.id = b.return_office_id
           WHERE ' . implode(' AND ', $where) . ' ORDER BY b.start_date DESC, b.id DESC', $params)->fetchAll();
$officeOpts = [];
foreach (offices() as $o) { $officeOpts[$o['id']] = $o['city']; }

$pageTitle = 'Bookings';
require __DIR__ . '/../includes/header.php';
?>
<h1>Bookings</h1>
<form class="card inline-filters" method="get">
  <input name="q" placeholder="Customer, plate, car or #" value="<?= e($f['q']) ?>">
  <select name="status"><option value="">Any status</option><?= select_options(BOOKING_STATUSES, $f['status']) ?></select>
  <select name="office"><option value="">All offices</option><?= select_options($officeOpts, $f['office'], true) ?></select>
  <label class="inline-label">From <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
  <label class="inline-label">To <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
  <button class="btn" type="submit">Filter</button>
</form>
<div class="card table-wrap">
<table class="table">
  <thead><tr><th>#</th><th>Customer</th><th>Car</th><th>Dates</th><th>Route</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $b): ?>
    <tr>
      <td><a href="<?= e(url('admin/bookings.php?id=' . $b['id'])) ?>"><?= (int) $b['id'] ?></a></td>
      <td><?= e($b['name']) ?></td>
      <td><?= e($b['make'] . ' ' . $b['model']) ?> <span class="muted small"><?= e($b['plate_number']) ?></span></td>
      <td class="nowrap"><?= e($b['start_date']) ?> → <?= e($b['end_date']) ?></td>
      <td><?= e($b['pickup_city']) ?><?= $b['pickup_city'] !== $b['return_city'] ? ' → ' . e($b['return_city']) : '' ?></td>
      <td><?= money($b['total_amount']) ?></td>
      <td class="<?= $b['paid'] + 0.005 < $b['total_amount'] && $b['status'] !== 'cancelled' ? 'text-danger' : '' ?>"><?= money($b['paid']) ?></td>
      <td><?= status_badge($b['status']) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted">No bookings found.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
