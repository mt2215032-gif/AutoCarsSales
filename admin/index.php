<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$stats = [
    'Fleet size'        => q("SELECT COUNT(*) FROM cars WHERE status <> 'retired'")->fetchColumn(),
    'In maintenance'    => q("SELECT COUNT(*) FROM cars WHERE status = 'maintenance'")->fetchColumn(),
    'Pending bookings'  => q("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn(),
    'Cars out today'    => q("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed','active') AND start_date <= ? AND end_date > ?", [$today, $today])->fetchColumn(),
    'Revenue this month'=> money(q('SELECT COALESCE(SUM(amount),0) FROM payments WHERE paid_at >= ?', [$monthStart])->fetchColumn()),
    'Outstanding balance'=> money(q("SELECT COALESCE(SUM(b.total_amount - (SELECT COALESCE(SUM(p.amount),0) FROM payments p WHERE p.booking_id = b.id)),0)
                                      FROM bookings b WHERE b.status IN ('confirmed','active','completed')")->fetchColumn()),
];

$pickups = q("SELECT b.id, b.start_date, u.name, c.make, c.model, c.plate_number, o.city
              FROM bookings b JOIN users u ON u.id = b.user_id JOIN cars c ON c.id = b.car_id JOIN offices o ON o.id = b.pickup_office_id
              WHERE b.status IN ('pending','confirmed') AND b.start_date BETWEEN ? AND ? ORDER BY b.start_date LIMIT 10",
             [$today, date('Y-m-d', strtotime('+7 days'))])->fetchAll();
$returns = q("SELECT b.id, b.end_date, u.name, c.make, c.model, c.plate_number, o.city
              FROM bookings b JOIN users u ON u.id = b.user_id JOIN cars c ON c.id = b.car_id JOIN offices o ON o.id = b.return_office_id
              WHERE b.status = 'active' AND b.end_date <= ? ORDER BY b.end_date LIMIT 10",
             [date('Y-m-d', strtotime('+7 days'))])->fetchAll();
$recent = q('SELECT b.id, b.status, b.total_amount, b.created_at, u.name, c.make, c.model
             FROM bookings b JOIN users u ON u.id = b.user_id JOIN cars c ON c.id = b.car_id
             ORDER BY b.id DESC LIMIT 8')->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1>Dashboard</h1>
<div class="stats">
  <?php foreach ($stats as $label => $value): ?>
    <div class="card stat"><div class="stat-value"><?= e($value) ?></div><div class="muted"><?= e($label) ?></div></div>
  <?php endforeach; ?>
</div>

<div class="two-col">
  <div class="card">
    <h2>Pickups in the next 7 days</h2>
    <?php if (!$pickups): ?><p class="muted">None scheduled.</p><?php else: ?>
    <table class="table"><tr><th>#</th><th>Date</th><th>Customer</th><th>Car</th><th>Office</th></tr>
      <?php foreach ($pickups as $r): ?>
        <tr><td><a href="<?= e(url('admin/bookings.php?id=' . $r['id'])) ?>"><?= (int) $r['id'] ?></a></td><td><?= e($r['start_date']) ?></td><td><?= e($r['name']) ?></td>
            <td><?= e($r['make'] . ' ' . $r['model']) ?> <span class="muted small"><?= e($r['plate_number']) ?></span></td><td><?= e($r['city']) ?></td></tr>
      <?php endforeach; ?>
    </table><?php endif; ?>
  </div>
  <div class="card">
    <h2>Returns due (next 7 days &amp; overdue)</h2>
    <?php if (!$returns): ?><p class="muted">No returns due.</p><?php else: ?>
    <table class="table"><tr><th>#</th><th>Due</th><th>Customer</th><th>Car</th><th>Office</th></tr>
      <?php foreach ($returns as $r): ?>
        <tr class="<?= $r['end_date'] < $today ? 'overdue' : '' ?>"><td><a href="<?= e(url('admin/bookings.php?id=' . $r['id'])) ?>"><?= (int) $r['id'] ?></a></td><td><?= e($r['end_date']) ?></td><td><?= e($r['name']) ?></td>
            <td><?= e($r['make'] . ' ' . $r['model']) ?> <span class="muted small"><?= e($r['plate_number']) ?></span></td><td><?= e($r['city']) ?></td></tr>
      <?php endforeach; ?>
    </table><?php endif; ?>
  </div>
</div>

<div class="card">
  <h2>Latest bookings</h2>
  <table class="table"><tr><th>#</th><th>Created</th><th>Customer</th><th>Car</th><th>Total</th><th>Status</th></tr>
    <?php foreach ($recent as $r): ?>
      <tr><td><a href="<?= e(url('admin/bookings.php?id=' . $r['id'])) ?>"><?= (int) $r['id'] ?></a></td><td><?= e(substr((string) $r['created_at'], 0, 16)) ?></td>
          <td><?= e($r['name']) ?></td><td><?= e($r['make'] . ' ' . $r['model']) ?></td><td><?= money($r['total_amount']) ?></td><td><?= status_badge($r['status']) ?></td></tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
