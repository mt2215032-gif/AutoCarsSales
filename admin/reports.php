<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

$from = (string) ($_GET['from'] ?? date('Y-01-01'));
$to   = (string) ($_GET['to'] ?? date('Y-m-d'));
if (!valid_date($from)) { $from = date('Y-01-01'); }
if (!valid_date($to))   { $to = date('Y-m-d'); }
if ($to < $from) { [$from, $to] = [$to, $from]; }
$toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));
$periodDays = rental_days($from, $toExclusive);
$payRange = [$from . ' 00:00:00', $toExclusive . ' 00:00:00'];

// Revenue collected, by pickup office
$byOffice = q('SELECT o.city, o.country, COUNT(DISTINCT b.id) AS bookings, COALESCE(SUM(p.amount), 0) AS revenue
               FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN offices o ON o.id = b.pickup_office_id
               WHERE p.paid_at >= ? AND p.paid_at < ? GROUP BY o.id, o.city, o.country ORDER BY revenue DESC', $payRange)->fetchAll();

// Revenue by month
$byMonth = q('SELECT SUBSTR(CAST(p.paid_at AS CHAR), 1, 7) AS month, SUM(p.amount) AS revenue, COUNT(*) AS payments
              FROM payments p WHERE p.paid_at >= ? AND p.paid_at < ? GROUP BY month ORDER BY month', $payRange)->fetchAll();
$maxMonth = max([1] + array_map(fn($r) => (float) $r['revenue'], $byMonth));

// Bookings (by start date) by status
$byStatus = q('SELECT status, COUNT(*) AS n, SUM(total_amount) AS value FROM bookings
               WHERE start_date >= ? AND start_date <= ? GROUP BY status', [$from, $to])->fetchAll();

// Utilisation by category: rented car-days in the period / available car-days.
$fleet = q("SELECT category, COUNT(*) AS n FROM cars WHERE status <> 'retired' GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
$rentals = q("SELECT c.category, b.start_date, b.end_date FROM bookings b JOIN cars c ON c.id = b.car_id
              WHERE b.status IN ('confirmed','active','completed') AND b.start_date < ? AND b.end_date > ?", [$toExclusive, $from])->fetchAll();
$rentedDays = [];
foreach ($rentals as $r) {
    $s = max($r['start_date'], $from);
    $e = min($r['end_date'], $toExclusive);
    $rentedDays[$r['category']] = ($rentedDays[$r['category']] ?? 0) + max(0, rental_days($s, $e));
}

// Top cars by booked value
$topCars = q("SELECT c.make, c.model, c.plate_number, o.city, COUNT(b.id) AS bookings, SUM(b.days) AS days, SUM(b.total_amount) AS value
              FROM bookings b JOIN cars c ON c.id = b.car_id JOIN offices o ON o.id = c.office_id
              WHERE b.status IN ('confirmed','active','completed') AND b.start_date >= ? AND b.start_date <= ?
              GROUP BY c.id, c.make, c.model, c.plate_number, o.city ORDER BY value DESC LIMIT 10", [$from, $to])->fetchAll();

// Outstanding balances
$outstanding = q("SELECT b.id, u.name, b.total_amount, b.end_date, b.status,
                         b.total_amount - (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.booking_id = b.id) AS balance
                  FROM bookings b JOIN users u ON u.id = b.user_id
                  WHERE b.status IN ('confirmed','active','completed')
                    AND b.total_amount - (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.booking_id = b.id) > 0.005
                  ORDER BY b.end_date")->fetchAll();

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
    <?php if (!$byMonth): ?><p class="muted">No payments in this period.</p><?php endif; ?>
    <div class="bars">
      <?php foreach ($byMonth as $m): ?>
        <div class="bar-row">
          <span class="bar-label"><?= e($m['month']) ?></span>
          <span class="bar"><span style="width: <?= round($m['revenue'] / $maxMonth * 100, 1) ?>%"></span></span>
          <span class="bar-value"><?= money($m['revenue']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <h2>Revenue by office</h2>
    <table class="table"><tr><th>Office</th><th>Bookings paid</th><th>Revenue</th></tr>
      <?php foreach ($byOffice as $r): ?>
        <tr><td><?= e($r['city'] . ', ' . $r['country']) ?></td><td><?= (int) $r['bookings'] ?></td><td><?= money($r['revenue']) ?></td></tr>
      <?php endforeach; ?>
      <tr class="total"><td>Total</td><td><?= array_sum(array_column($byOffice, 'bookings')) ?></td><td><?= money(array_sum(array_column($byOffice, 'revenue'))) ?></td></tr>
    </table>
  </div>
</div>

<div class="two-col">
  <div class="card">
    <h2>Fleet utilisation by category</h2>
    <table class="table"><tr><th>Category</th><th>Cars</th><th>Rented days</th><th>Utilisation</th></tr>
      <?php foreach (CATEGORIES as $cat): if (empty($fleet[$cat])) { continue; }
        $pct = $periodDays > 0 ? ($rentedDays[$cat] ?? 0) / ($fleet[$cat] * $periodDays) * 100 : 0; ?>
        <tr><td><?= car_icon($cat) ?> <?= e($cat) ?></td><td><?= (int) $fleet[$cat] ?></td><td><?= (int) ($rentedDays[$cat] ?? 0) ?></td>
            <td><span class="bar small-bar"><span style="width: <?= min(100, round($pct, 1)) ?>%"></span></span> <?= number_format($pct, 1) ?>%</td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h2>Bookings by status <span class="muted small">(pickup in period)</span></h2>
    <table class="table"><tr><th>Status</th><th>Bookings</th><th>Value</th></tr>
      <?php foreach ($byStatus as $r): ?>
        <tr><td><?= status_badge($r['status']) ?></td><td><?= (int) $r['n'] ?></td><td><?= money($r['value']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$byStatus): ?><tr><td colspan="3" class="muted">No bookings.</td></tr><?php endif; ?>
    </table>
  </div>
</div>

<div class="two-col">
  <div class="card">
    <h2>Top cars</h2>
    <table class="table"><tr><th>Car</th><th>Office</th><th>Bookings</th><th>Days</th><th>Value</th></tr>
      <?php foreach ($topCars as $r): ?>
        <tr><td><?= e($r['make'] . ' ' . $r['model']) ?> <span class="muted small"><?= e($r['plate_number']) ?></span></td><td><?= e($r['city']) ?></td>
            <td><?= (int) $r['bookings'] ?></td><td><?= (int) $r['days'] ?></td><td><?= money($r['value']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$topCars): ?><tr><td colspan="5" class="muted">No rentals.</td></tr><?php endif; ?>
    </table>
  </div>
  <div class="card">
    <h2>Outstanding balances <span class="muted small">(all time)</span></h2>
    <table class="table"><tr><th>#</th><th>Customer</th><th>Return</th><th>Status</th><th>Balance</th></tr>
      <?php foreach ($outstanding as $r): ?>
        <tr><td><a href="<?= e(url('admin/bookings.php?id=' . $r['id'])) ?>"><?= (int) $r['id'] ?></a></td><td><?= e($r['name']) ?></td>
            <td><?= e($r['end_date']) ?></td><td><?= status_badge($r['status']) ?></td><td class="text-danger"><?= money($r['balance']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$outstanding): ?><tr><td colspan="5" class="muted">Everything is paid up.</td></tr><?php endif; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
