<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

$today        = date('Y-m-d');
$inSevenDays  = date('Y-m-d', strtotime('+7 days'));
$startOfMonth = date('Y-m-01');

$fleetSize = q("SELECT COUNT(*) FROM cars WHERE status <> 'retired'")->fetchColumn();

$inMaintenance = q("SELECT COUNT(*) FROM cars WHERE status = 'maintenance'")->fetchColumn();

$pendingBookings = q("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();

$carsOutToday = q(
    "SELECT COUNT(*) FROM bookings
     WHERE status IN ('confirmed', 'active') AND start_date <= ? AND end_date > ?",
    [$today, $today]
)->fetchColumn();

$revenueThisMonth = q(
    'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE paid_at >= ?',
    [$startOfMonth]
)->fetchColumn();

$outstandingBalance = q(
    "SELECT COALESCE(SUM(
         b.total_amount - (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id)
     ), 0)
     FROM bookings b
     WHERE b.status IN ('confirmed', 'active', 'completed')"
)->fetchColumn();

$stats = [
    'Fleet size'          => $fleetSize,
    'In maintenance'      => $inMaintenance,
    'Pending bookings'    => $pendingBookings,
    'Cars out today'      => $carsOutToday,
    'Revenue this month'  => money($revenueThisMonth),
    'Outstanding balance' => money($outstandingBalance),
];

$pickups = q(
    "SELECT b.id, b.start_date, u.name, c.make, c.model, c.plate_number, o.city
     FROM bookings b
     JOIN users u   ON u.id = b.user_id
     JOIN cars c    ON c.id = b.car_id
     JOIN offices o ON o.id = b.pickup_office_id
     WHERE b.status IN ('pending', 'confirmed')
       AND b.start_date BETWEEN ? AND ?
     ORDER BY b.start_date
     LIMIT 10",
    [$today, $inSevenDays]
)->fetchAll();

$returns = q(
    "SELECT b.id, b.end_date, u.name, c.make, c.model, c.plate_number, o.city
     FROM bookings b
     JOIN users u   ON u.id = b.user_id
     JOIN cars c    ON c.id = b.car_id
     JOIN offices o ON o.id = b.return_office_id
     WHERE b.status = 'active'
       AND b.end_date <= ?
     ORDER BY b.end_date
     LIMIT 10",
    [$inSevenDays]
)->fetchAll();

$latestBookings = q(
    'SELECT b.id, b.status, b.total_amount, b.created_at, u.name, c.make, c.model
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN cars c  ON c.id = b.car_id
     ORDER BY b.id DESC
     LIMIT 8'
)->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<h1>Dashboard</h1>

<div class="stats">
  <?php foreach ($stats as $label => $value): ?>
    <div class="card stat">
      <div class="stat-value"><?= e($value) ?></div>
      <div class="muted"><?= e($label) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="two-col">

  <div class="card">
    <h2>Pickups in the next 7 days</h2>
    <?php if (!$pickups): ?>
      <p class="muted">None scheduled.</p>
    <?php else: ?>
      <table class="table">
        <tr><th>#</th><th>Date</th><th>Customer</th><th>Car</th><th>Office</th></tr>
        <?php foreach ($pickups as $row): ?>
          <tr>
            <td><a href="<?= e(url('admin/bookings.php?id=' . $row['id'])) ?>"><?= (int) $row['id'] ?></a></td>
            <td><?= e($row['start_date']) ?></td>
            <td><?= e($row['name']) ?></td>
            <td><?= e($row['make'] . ' ' . $row['model']) ?> <span class="muted small"><?= e($row['plate_number']) ?></span></td>
            <td><?= e($row['city']) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Returns due (next 7 days &amp; overdue)</h2>
    <?php if (!$returns): ?>
      <p class="muted">No returns due.</p>
    <?php else: ?>
      <table class="table">
        <tr><th>#</th><th>Due</th><th>Customer</th><th>Car</th><th>Office</th></tr>
        <?php foreach ($returns as $row): ?>
          <tr class="<?= $row['end_date'] < $today ? 'overdue' : '' ?>">
            <td><a href="<?= e(url('admin/bookings.php?id=' . $row['id'])) ?>"><?= (int) $row['id'] ?></a></td>
            <td><?= e($row['end_date']) ?></td>
            <td><?= e($row['name']) ?></td>
            <td><?= e($row['make'] . ' ' . $row['model']) ?> <span class="muted small"><?= e($row['plate_number']) ?></span></td>
            <td><?= e($row['city']) ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

</div>

<div class="card">
  <h2>Latest bookings</h2>
  <table class="table">
    <tr><th>#</th><th>Created</th><th>Customer</th><th>Car</th><th>Total</th><th>Status</th></tr>
    <?php foreach ($latestBookings as $row): ?>
      <tr>
        <td><a href="<?= e(url('admin/bookings.php?id=' . $row['id'])) ?>"><?= (int) $row['id'] ?></a></td>
        <td><?= e(substr((string) $row['created_at'], 0, 16)) ?></td>
        <td><?= e($row['name']) ?></td>
        <td><?= e($row['make'] . ' ' . $row['model']) ?></td>
        <td><?= money($row['total_amount']) ?></td>
        <td><?= status_badge($row['status']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
