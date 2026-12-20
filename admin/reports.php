<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

$from = (string) ($_GET['from'] ?? date('Y-01-01'));
$to   = (string) ($_GET['to'] ?? date('Y-m-d'));

if (!valid_date($from)) {
    $from = date('Y-01-01');
}
if (!valid_date($to)) {
    $to = date('Y-m-d');
}
if ($to < $from) {
    $temp = $from;
    $from = $to;
    $to = $temp;
}

$dayAfterTo = date('Y-m-d', strtotime($to . ' +1 day'));
$periodDays = rental_days($from, $dayAfterTo);
$paymentRange = [$from . ' 00:00:00', $dayAfterTo . ' 00:00:00'];

$revenueByOffice = q(
    'SELECT o.city, o.country, COUNT(DISTINCT b.id) AS bookings, SUM(p.amount) AS revenue
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     JOIN offices o  ON o.id = b.pickup_office_id
     WHERE p.paid_at >= ? AND p.paid_at < ?
     GROUP BY o.id, o.city, o.country
     ORDER BY revenue DESC',
    $paymentRange
)->fetchAll();

$officeBookingsTotal = 0;
$officeRevenueTotal = 0;
foreach ($revenueByOffice as $row) {
    $officeBookingsTotal += $row['bookings'];
    $officeRevenueTotal += $row['revenue'];
}

$revenueByMonth = q(
    'SELECT SUBSTR(CAST(p.paid_at AS CHAR), 1, 7) AS month, SUM(p.amount) AS revenue
     FROM payments p
     WHERE p.paid_at >= ? AND p.paid_at < ?
     GROUP BY month
     ORDER BY month',
    $paymentRange
)->fetchAll();

$biggestMonth = 1;
foreach ($revenueByMonth as $row) {
    if ($row['revenue'] > $biggestMonth) {
        $biggestMonth = (float) $row['revenue'];
    }
}

$bookingsByStatus = q(
    'SELECT status, COUNT(*) AS bookings, SUM(total_amount) AS value
     FROM bookings
     WHERE start_date >= ? AND start_date <= ?
     GROUP BY status',
    [$from, $to]
)->fetchAll();

$carsPerCategory = [];
$rows = q("SELECT category, COUNT(*) AS cars FROM cars WHERE status <> 'retired' GROUP BY category")->fetchAll();
foreach ($rows as $row) {
    $carsPerCategory[$row['category']] = (int) $row['cars'];
}

$rentals = q(
    "SELECT c.category, b.start_date, b.end_date
     FROM bookings b
     JOIN cars c ON c.id = b.car_id
     WHERE b.status IN ('confirmed', 'active', 'completed')
       AND b.start_date < ? AND b.end_date > ?",
    [$dayAfterTo, $from]
)->fetchAll();

$rentedDaysPerCategory = [];
foreach ($rentals as $rental) {
    $start = max($rental['start_date'], $from);
    $end   = min($rental['end_date'], $dayAfterTo);
    $days  = max(0, rental_days($start, $end));

    $category = $rental['category'];
    if (!isset($rentedDaysPerCategory[$category])) {
        $rentedDaysPerCategory[$category] = 0;
    }
    $rentedDaysPerCategory[$category] += $days;
}

$utilisation = [];
foreach (CATEGORIES as $category) {
    if (empty($carsPerCategory[$category])) {
        continue;
    }
    $cars = $carsPerCategory[$category];
    $rentedDays = $rentedDaysPerCategory[$category] ?? 0;
    $percent = $periodDays > 0 ? $rentedDays / ($cars * $periodDays) * 100 : 0;

    $utilisation[] = [
        'category'    => $category,
        'cars'        => $cars,
        'rented_days' => $rentedDays,
        'percent'     => $percent,
    ];
}

$topCars = q(
    "SELECT c.make, c.model, c.plate_number, o.city,
            COUNT(b.id) AS bookings, SUM(b.days) AS days, SUM(b.total_amount) AS value
     FROM bookings b
     JOIN cars c    ON c.id = b.car_id
     JOIN offices o ON o.id = c.office_id
     WHERE b.status IN ('confirmed', 'active', 'completed')
       AND b.start_date >= ? AND b.start_date <= ?
     GROUP BY c.id, c.make, c.model, c.plate_number, o.city
     ORDER BY value DESC
     LIMIT 10",
    [$from, $to]
)->fetchAll();

$unpaidBookings = q(
    "SELECT b.id, u.name, b.total_amount, b.end_date, b.status,
            (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.booking_id = b.id) AS paid
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     WHERE b.status IN ('confirmed', 'active', 'completed')
     ORDER BY b.end_date"
)->fetchAll();

$outstanding = [];
foreach ($unpaidBookings as $booking) {
    $balance = $booking['total_amount'] - $booking['paid'];
    if ($balance > 0.005) {
        $booking['balance'] = $balance;
        $outstanding[] = $booking;
    }
}

$pageTitle = 'Reports';
require __DIR__ . '/../includes/header.php';
?>

<h1>Reports</h1>

<form class="card inline-filters" method="get">
  <label class="inline-label">From <input type="date" name="from" value="<?= e($from) ?>"></label>
  <label class="inline-label">To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <button class="btn" type="submit">Update</button>
  <span class="muted small"><?= $periodDays ?> days</span>
</form>

<div class="two-col">
  <div class="card">
    <h2>Revenue by month</h2>
    <?php if (!$revenueByMonth): ?>
      <p class="muted">No payments in this period.</p>
    <?php endif; ?>
    <div class="bars">
      <?php foreach ($revenueByMonth as $row): ?>
        <?php $barWidth = round($row['revenue'] / $biggestMonth * 100, 1); ?>
        <div class="bar-row">
          <span class="bar-label"><?= e($row['month']) ?></span>
          <span class="bar"><span style="width: <?= $barWidth ?>%"></span></span>
          <span class="bar-value"><?= money($row['revenue']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2>Revenue by office</h2>
    <table class="table">
      <tr><th>Office</th><th>Bookings paid</th><th>Revenue</th></tr>
      <?php foreach ($revenueByOffice as $row): ?>
        <tr>
          <td><?= e($row['city'] . ', ' . $row['country']) ?></td>
          <td><?= (int) $row['bookings'] ?></td>
          <td><?= money($row['revenue']) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="total">
        <td>Total</td>
        <td><?= $officeBookingsTotal ?></td>
        <td><?= money($officeRevenueTotal) ?></td>
      </tr>
    </table>
  </div>
</div>

<div class="two-col">
  <div class="card">
    <h2>Fleet utilisation by category</h2>
    <table class="table">
      <tr><th>Category</th><th>Cars</th><th>Rented days</th><th>Utilisation</th></tr>
      <?php foreach ($utilisation as $row): ?>
        <tr>
          <td><?= car_icon($row['category']) ?> <?= e($row['category']) ?></td>
          <td><?= $row['cars'] ?></td>
          <td><?= $row['rented_days'] ?></td>
          <td>
            <span class="bar small-bar"><span style="width: <?= min(100, round($row['percent'], 1)) ?>%"></span></span>
            <?= number_format($row['percent'], 1) ?>%
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card">
    <h2>Bookings by status <span class="muted small">(pickup in period)</span></h2>
    <table class="table">
      <tr><th>Status</th><th>Bookings</th><th>Value</th></tr>
      <?php foreach ($bookingsByStatus as $row): ?>
        <tr>
          <td><?= status_badge($row['status']) ?></td>
          <td><?= (int) $row['bookings'] ?></td>
          <td><?= money($row['value']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$bookingsByStatus): ?>
        <tr><td colspan="3" class="muted">No bookings.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</div>

<div class="two-col">
  <div class="card">
    <h2>Top cars</h2>
    <table class="table">
      <tr><th>Car</th><th>Office</th><th>Bookings</th><th>Days</th><th>Value</th></tr>
      <?php foreach ($topCars as $row): ?>
        <tr>
          <td><?= e($row['make'] . ' ' . $row['model']) ?> <span class="muted small"><?= e($row['plate_number']) ?></span></td>
          <td><?= e($row['city']) ?></td>
          <td><?= (int) $row['bookings'] ?></td>
          <td><?= (int) $row['days'] ?></td>
          <td><?= money($row['value']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$topCars): ?>
        <tr><td colspan="5" class="muted">No rentals.</td></tr>
      <?php endif; ?>
    </table>
  </div>

  <div class="card">
    <h2>Outstanding balances <span class="muted small">(all time)</span></h2>
    <table class="table">
      <tr><th>#</th><th>Customer</th><th>Return</th><th>Status</th><th>Balance</th></tr>
      <?php foreach ($outstanding as $row): ?>
        <tr>
          <td><a href="<?= e(url('admin/bookings.php?id=' . $row['id'])) ?>"><?= (int) $row['id'] ?></a></td>
          <td><?= e($row['name']) ?></td>
          <td><?= e($row['end_date']) ?></td>
          <td><?= status_badge($row['status']) ?></td>
          <td class="text-danger"><?= money($row['balance']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$outstanding): ?>
        <tr><td colspan="5" class="muted">Everything is paid up.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
