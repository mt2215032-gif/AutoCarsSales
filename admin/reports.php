<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

const REPORTS = [
    'period'   => 'Reservations in a period',
    'cars'     => 'Car status on a day',
    'customer' => 'Reservations of a customer',
    'payments' => 'Daily payments',
];

$report = (string) ($_GET['report'] ?? 'period');
if (!isset(REPORTS[$report])) {
    $report = 'period';
}

$from = (string) ($_GET['from'] ?? date('Y-m-01'));
$to   = (string) ($_GET['to'] ?? date('Y-m-d'));
$day  = (string) ($_GET['day'] ?? date('Y-m-d'));
$customerId = (int) ($_GET['customer'] ?? 0);

if (!valid_date($from)) {
    $from = date('Y-m-01');
}
if (!valid_date($to)) {
    $to = date('Y-m-d');
}
if (!valid_date($day)) {
    $day = date('Y-m-d');
}
if ($to < $from) {
    $temp = $from;
    $from = $to;
    $to = $temp;
}

$rows = [];
$customer = null;
$customers = [];

if ($report === 'period') {
    $rows = q(
        'SELECT b.id, b.start_date, b.end_date, b.days, b.total_amount, b.status,
                u.name, u.email, u.phone, u.country, u.license_number,
                c.make, c.model, c.year, c.category, c.plate_number, c.color, c.daily_rate,
                po.city AS pickup_city, ro.city AS return_city
         FROM bookings b
         JOIN users u    ON u.id = b.user_id
         JOIN cars c     ON c.id = b.car_id
         JOIN offices po ON po.id = b.pickup_office_id
         JOIN offices ro ON ro.id = b.return_office_id
         WHERE b.start_date <= ? AND b.end_date >= ?
         ORDER BY b.start_date',
        [$to, $from]
    )->fetchAll();
}

if ($report === 'cars') {
    $rows = q(
        "SELECT c.id, c.make, c.model, c.year, c.plate_number, c.category, o.city, o.country,
                CASE
                    WHEN c.status <> 'available' THEN c.status
                    WHEN c.id IN (SELECT car_id FROM bookings
                                  WHERE status IN ('confirmed', 'active', 'completed')
                                    AND start_date <= ? AND end_date > ?) THEN 'rented'
                    ELSE 'available'
                END AS day_status
         FROM cars c
         JOIN offices o ON o.id = c.office_id
         ORDER BY o.country, o.city, c.make, c.model",
        [$day, $day]
    )->fetchAll();
}

if ($report === 'customer') {
    $customers = q("SELECT id, name, email FROM users WHERE role = 'customer' ORDER BY name")->fetchAll();

    if ($customerId > 0) {
        $customer = q('SELECT * FROM users WHERE id = ?', [$customerId])->fetch();
    }
    if ($customer) {
        $rows = q(
            'SELECT b.id, b.start_date, b.end_date, b.days, b.total_amount, b.status,
                    c.make, c.model, c.plate_number, po.city AS pickup_city, ro.city AS return_city
             FROM bookings b
             JOIN cars c     ON c.id = b.car_id
             JOIN offices po ON po.id = b.pickup_office_id
             JOIN offices ro ON ro.id = b.return_office_id
             WHERE b.user_id = ?
             ORDER BY b.start_date DESC',
            [$customerId]
        )->fetchAll();
    }
}

if ($report === 'payments') {
    $dayAfterTo = date('Y-m-d', strtotime($to . ' +1 day'));
    $rows = q(
        'SELECT DATE(paid_at) AS pay_day, COUNT(*) AS payments, SUM(amount) AS total
         FROM payments
         WHERE paid_at >= ? AND paid_at < ?
         GROUP BY DATE(paid_at)
         ORDER BY pay_day',
        [$from . ' 00:00:00', $dayAfterTo . ' 00:00:00']
    )->fetchAll();
}

$grandTotal = 0;
$statusCounts = [];
foreach ($rows as $row) {
    if ($report === 'payments') {
        $grandTotal += $row['total'];
    }
    if ($report === 'cars') {
        $status = $row['day_status'];
        if (!isset($statusCounts[$status])) {
            $statusCounts[$status] = 0;
        }
        $statusCounts[$status]++;
    }
}

$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
?>

<h1>Reports</h1>

<div class="card inline-filters">
  <?php foreach (REPORTS as $key => $label): ?>
    <a class="btn <?= $key === $report ? '' : 'btn-ghost' ?>" href="<?= e(url('admin/reports.php?report=' . $key)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<form class="card inline-filters" method="get">
  <input type="hidden" name="report" value="<?= e($report) ?>">
  <?php if ($report === 'period' || $report === 'payments'): ?>
    <label class="inline-label">From <input type="date" name="from" value="<?= e($from) ?>"></label>
    <label class="inline-label">To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <?php elseif ($report === 'cars'): ?>
    <label class="inline-label">Day <input type="date" name="day" value="<?= e($day) ?>"></label>
  <?php else: ?>
    <select name="customer">
      <option value="">Choose a customer</option>
      <?php foreach ($customers as $person): ?>
        <option value="<?= (int) $person['id'] ?>"<?= (int) $person['id'] === $customerId ? ' selected' : '' ?>><?= e($person['name'] . ' (' . $person['email'] . ')') ?></option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>
  <button class="btn" type="submit">Show</button>
</form>

<?php if ($report === 'period'): ?>
  <h2><?= count($rows) ?> reservations from <?= e($from) ?> to <?= e($to) ?></h2>
  <div class="card table-wrap">
  <table class="table">
    <thead>
      <tr>
        <th>#</th><th>Dates</th><th>Customer</th><th>Contact</th><th>Licence</th>
        <th>Car</th><th>Plate</th><th>Details</th><th>Route</th><th>Total</th><th>Status</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><a href="<?= e(url('admin/bookings.php?id=' . $row['id'])) ?>">#<?= (int) $row['id'] ?></a></td>
        <td class="nowrap"><?= e($row['start_date']) ?><br><?= e($row['end_date']) ?> (<?= (int) $row['days'] ?> d)</td>
        <td><?= e($row['name']) ?><br><span class="muted small"><?= e($row['country'] ?? '') ?></span></td>
        <td><?= e($row['email']) ?><br><span class="muted small"><?= e($row['phone'] ?? '') ?></span></td>
        <td><?= e($row['license_number'] ?? '') ?></td>
        <td><?= e($row['make'] . ' ' . $row['model'] . ' ' . $row['year']) ?></td>
        <td class="nowrap"><?= e($row['plate_number']) ?></td>
        <td><?= e($row['category'] . ', ' . $row['color']) ?><br><span class="muted small"><?= money($row['daily_rate']) ?>/day</span></td>
        <td><?= e($row['pickup_city'] . ' → ' . $row['return_city']) ?></td>
        <td><?= money($row['total_amount']) ?></td>
        <td><?= status_badge($row['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="11" class="muted">No reservations in this period.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>

<?php if ($report === 'cars'): ?>
  <div class="stats">
    <?php foreach ($statusCounts as $status => $count): ?>
      <div class="card stat">
        <div class="stat-value"><?= (int) $count ?></div>
        <div class="muted"><?= e(ucfirst($status)) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card table-wrap">
  <table class="table">
    <thead><tr><th>Car</th><th>Plate</th><th>Category</th><th>Office</th><th>Status on <?= e($day) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['make'] . ' ' . $row['model'] . ' ' . $row['year']) ?></td>
        <td class="nowrap"><?= e($row['plate_number']) ?></td>
        <td><?= e($row['category']) ?></td>
        <td><?= e($row['city'] . ', ' . $row['country']) ?></td>
        <td><?= status_badge($row['day_status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>

<?php if ($report === 'customer' && $customer): ?>
  <div class="card">
    <h2><?= e($customer['name']) ?></h2>
    <p>
      <?= e($customer['email']) ?> · <?= e($customer['phone'] ?? '') ?> · <?= e($customer['country'] ?? '') ?><br>
      <span class="muted">Licence: <?= e($customer['license_number'] ?? '—') ?> · Registered <?= e(substr((string) $customer['created_at'], 0, 10)) ?></span>
    </p>
  </div>
  <div class="card table-wrap">
  <table class="table">
    <thead><tr><th>#</th><th>Dates</th><th>Car model</th><th>Plate</th><th>Route</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><a href="<?= e(url('admin/bookings.php?id=' . $row['id'])) ?>">#<?= (int) $row['id'] ?></a></td>
        <td class="nowrap"><?= e($row['start_date'] . ' → ' . $row['end_date']) ?></td>
        <td><?= e($row['make'] . ' ' . $row['model']) ?></td>
        <td class="nowrap"><?= e($row['plate_number']) ?></td>
        <td><?= e($row['pickup_city'] . ' → ' . $row['return_city']) ?></td>
        <td><?= money($row['total_amount']) ?></td>
        <td><?= status_badge($row['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="7" class="muted">This customer has no reservations.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>

<?php if ($report === 'payments'): ?>
  <div class="card table-wrap">
  <table class="table">
    <thead><tr><th>Day</th><th>Payments</th><th>Total</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $row): ?>
      <tr>
        <td><?= e($row['pay_day']) ?></td>
        <td><?= (int) $row['payments'] ?></td>
        <td><?= money($row['total']) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?>
      <tr><td colspan="3" class="muted">No payments in this period.</td></tr>
    <?php else: ?>
      <tr><td><b>Total</b></td><td></td><td><b><?= money($grandTotal) ?></b></td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
