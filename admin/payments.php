<?php
require __DIR__ . '/../includes/bootstrap.php';
$staff = require_staff();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    require_admin();
    q('DELETE FROM payments WHERE id = ?', [(int) ($_POST['id'] ?? 0)]);
    flash('Payment removed.');
    redirect('admin/payments.php');
}

$from   = (string) ($_GET['from'] ?? date('Y-m-01'));
$to     = (string) ($_GET['to'] ?? date('Y-m-d'));
$method = (string) ($_GET['method'] ?? '');

if (!valid_date($from)) {
    $from = date('Y-m-01');
}
if (!valid_date($to)) {
    $to = date('Y-m-d');
}

$dayAfterTo = date('Y-m-d', strtotime($to . ' +1 day'));

$conditions = ['p.paid_at >= ?', 'p.paid_at < ?'];
$params     = [$from . ' 00:00:00', $dayAfterTo . ' 00:00:00'];

if (isset(PAYMENT_METHODS[$method])) {
    $conditions[] = 'p.method = ?';
    $params[] = $method;
}

$payments = q(
    'SELECT p.*, b.id AS booking_id, u.name AS customer, c.make, c.model, o.city, r.name AS recorded_name
     FROM payments p
     JOIN bookings b ON b.id = p.booking_id
     JOIN users u    ON u.id = b.user_id
     JOIN cars c     ON c.id = b.car_id
     JOIN offices o  ON o.id = b.pickup_office_id
     LEFT JOIN users r ON r.id = p.recorded_by
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY p.paid_at DESC',
    $params
)->fetchAll();

$total = 0;
$totalByMethod = [];
foreach ($payments as $payment) {
    $total += $payment['amount'];
    $key = $payment['method'];
    if (!isset($totalByMethod[$key])) {
        $totalByMethod[$key] = 0;
    }
    $totalByMethod[$key] += $payment['amount'];
}

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="payments_' . $from . '_' . $to . '.csv"');

    $file = fopen('php://output', 'w');
    fputcsv($file, ['Payment ID', 'Paid at', 'Booking', 'Customer', 'Car', 'Office', 'Method', 'Reference', 'Amount', 'Recorded by']);
    foreach ($payments as $payment) {
        fputcsv($file, [
            $payment['id'],
            $payment['paid_at'],
            $payment['booking_id'],
            $payment['customer'],
            $payment['make'] . ' ' . $payment['model'],
            $payment['city'],
            $payment['method'],
            $payment['reference'],
            $payment['amount'],
            $payment['recorded_name'],
        ]);
    }
    exit;
}

$isAdmin = $staff['role'] === 'admin';
$exportLink = url('admin/payments.php?' . http_build_query([
    'from' => $from, 'to' => $to, 'method' => $method, 'export' => 'csv',
]));

$pageTitle = 'Payments';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <h1>Payments</h1>
  <a class="btn btn-ghost" href="<?= e($exportLink) ?>">Export CSV</a>
</div>

<form class="card inline-filters" method="get">
  <label class="inline-label">From <input type="date" name="from" value="<?= e($from) ?>"></label>
  <label class="inline-label">To <input type="date" name="to" value="<?= e($to) ?>"></label>
  <select name="method"><option value="">All methods</option><?= select_options(PAYMENT_METHODS, $method, true) ?></select>
  <button class="btn" type="submit">Filter</button>
</form>

<div class="stats">
  <div class="card stat">
    <div class="stat-value"><?= money($total) ?></div>
    <div class="muted">Collected (<?= count($payments) ?> payments)</div>
  </div>
  <?php foreach ($totalByMethod as $methodKey => $amount): ?>
    <div class="card stat">
      <div class="stat-value"><?= money($amount) ?></div>
      <div class="muted"><?= e(PAYMENT_METHODS[$methodKey] ?? $methodKey) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<p class="muted small">To record a new payment, open the booking from the <a href="<?= e(url('admin/bookings.php')) ?>">Bookings</a> page.</p>

<div class="card table-wrap">
<table class="table">
  <thead>
    <tr>
      <th>Paid at</th><th>Booking</th><th>Customer</th><th>Car</th><th>Office</th>
      <th>Method</th><th>Reference</th><th>Amount</th><th>By</th>
      <?php if ($isAdmin): ?><th></th><?php endif; ?>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($payments as $payment): ?>
    <tr>
      <td class="nowrap"><?= e(substr((string) $payment['paid_at'], 0, 16)) ?></td>
      <td><a href="<?= e(url('admin/bookings.php?id=' . $payment['booking_id'])) ?>">#<?= (int) $payment['booking_id'] ?></a></td>
      <td><?= e($payment['customer']) ?></td>
      <td><?= e($payment['make'] . ' ' . $payment['model']) ?></td>
      <td><?= e($payment['city']) ?></td>
      <td><?= e(PAYMENT_METHODS[$payment['method']] ?? $payment['method']) ?></td>
      <td><?= e($payment['reference'] ?? '') ?></td>
      <td><?= money($payment['amount']) ?></td>
      <td><?= e($payment['recorded_name'] ?? '') ?></td>
      <?php if ($isAdmin): ?>
        <td>
          <form method="post" onsubmit="return confirm('Remove this payment?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $payment['id'] ?>">
            <button class="btn btn-small btn-danger" type="submit">Remove</button>
          </form>
        </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>

  <?php if (!$payments): ?>
    <tr><td colspan="10" class="muted">No payments in this period.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
