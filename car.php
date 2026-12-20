<?php
require __DIR__ . '/includes/bootstrap.php';

$carId = (int) ($_GET['id'] ?? 0);

$car = q(
    'SELECT c.*, o.name AS office_name, o.city, o.country, o.address, o.phone AS office_phone
     FROM cars c
     JOIN offices o ON o.id = c.office_id
     WHERE c.id = ?',
    [$carId]
)->fetch();

if (!$car || $car['status'] === 'retired') {
    http_response_code(404);
    $pageTitle = 'Not found';
    require __DIR__ . '/includes/header.php';
    echo '<div class="card empty">That car could not be found. <a href="' . e(url('')) . '">Back to search</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$start = (string) ($_GET['start'] ?? '');
$end   = (string) ($_GET['end'] ?? '');

$reservedPeriods = q(
    'SELECT start_date, end_date
     FROM bookings
     WHERE car_id = ?
       AND status IN (' . placeholders(BLOCKING_STATUSES) . ')
       AND end_date >= ?
     ORDER BY start_date',
    array_merge([$carId], BLOCKING_STATUSES, [date('Y-m-d')])
)->fetchAll();

$features = [];
foreach (explode(',', (string) $car['features']) as $feature) {
    $feature = trim($feature);
    if ($feature !== '') {
        $features[] = $feature;
    }
}

$pageTitle = $car['make'] . ' ' . $car['model'];
require __DIR__ . '/includes/header.php';
?>

<p><a href="javascript:history.back()">← Back to results</a></p>

<div class="detail">

  <div class="card">
    <div class="car-art big cat-<?= e(strtolower($car['category'])) ?>"><span><?= car_icon($car['category']) ?></span></div>

    <div class="car-body">
      <h1><?= e($car['make'] . ' ' . $car['model']) ?> <small><?= e($car['year']) ?></small></h1>
      <p class="muted">📍 <?= e($car['office_name']) ?>, <?= e($car['city'] . ', ' . $car['country']) ?> — <?= e($car['address']) ?></p>

      <table class="spec-table">
        <tr><th>Category</th><td><?= e($car['category']) ?></td>      <th>Transmission</th><td><?= e($car['transmission']) ?></td></tr>
        <tr><th>Fuel</th>    <td><?= e($car['fuel_type']) ?></td>     <th>Seats</th>       <td><?= e($car['seats']) ?></td></tr>
        <tr><th>Doors</th>   <td><?= e($car['doors']) ?></td>         <th>Colour</th>      <td><?= e($car['color']) ?></td></tr>
        <tr><th>Mileage</th> <td><?= number_format((int) $car['mileage']) ?> km</td>
            <th>Daily rate</th><td><strong><?= money($car['daily_rate']) ?></strong></td></tr>
      </table>

      <?php if ($features): ?>
        <h3>Features</h3>
        <ul class="specs">
          <?php foreach ($features as $feature): ?><li><?= e($feature) ?></li><?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($reservedPeriods): ?>
        <h3>Already reserved</h3>
        <ul class="muted">
          <?php foreach ($reservedPeriods as $period): ?>
            <li><?= e($period['start_date']) ?> → <?= e($period['end_date']) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>

  <form class="card reserve" method="post" action="<?= e(url('reserve.php')) ?>">
    <h2>Reserve this car</h2>

    <?php if ($car['status'] !== 'available'): ?>
      <div class="alert alert-error">This car is currently in maintenance and cannot be reserved.</div>
    <?php else: ?>
      <?= csrf_field() ?>
      <input type="hidden" name="car_id" value="<?= (int) $car['id'] ?>">

      <label>Pickup office
        <input type="text" value="<?= e($car['city'] . ' — ' . $car['office_name']) ?>" disabled>
      </label>

      <label>Return office
        <select name="return_office_id">
          <?php foreach (offices() as $office): ?>
            <option value="<?= (int) $office['id'] ?>" <?= $office['id'] == $car['office_id'] ? 'selected' : '' ?>>
              <?= e($office['city'] . ', ' . $office['country'] . ' — ' . $office['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <p class="muted small">Returning to a different office adds a one-way fee of <?= money(ONE_WAY_FEE) ?>.</p>

      <div class="row2">
        <label>Pickup date<input type="date" name="start" required min="<?= date('Y-m-d') ?>" value="<?= e($start) ?>"></label>
        <label>Return date<input type="date" name="end" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($end) ?>"></label>
      </div>

      <label>Notes (optional)
        <textarea name="notes" rows="2" maxlength="500" placeholder="Flight number, child seat…"></textarea>
      </label>

      <p class="estimate muted"
         data-rate="<?= e($car['daily_rate']) ?>"
         data-fee="<?= e(ONE_WAY_FEE) ?>"
         data-home="<?= (int) $car['office_id'] ?>"></p>

      <?php if (current_user()): ?>
        <button class="btn btn-block" type="submit">Reserve now</button>
      <?php else: ?>
        <button class="btn btn-block" type="submit">Sign in &amp; reserve</button>
        <p class="muted small">You'll be asked to sign in or create an account first.</p>
      <?php endif; ?>
    <?php endif; ?>
  </form>
</div>

<script>
(function () {
  var form = document.querySelector('form.reserve');
  if (!form) return;
  var estimate = form.querySelector('.estimate');
  if (!estimate) return;

  var currency = <?= json_encode(CURRENCY) ?>;
  var dailyRate = parseFloat(estimate.dataset.rate);
  var oneWayFee = parseFloat(estimate.dataset.fee);
  var homeOfficeId = estimate.dataset.home;

  function updateEstimate() {
    var start = form.start.value;
    var end = form.end.value;

    if (!start || !end) {
      estimate.textContent = '';
      return;
    }

    var days = Math.round((new Date(end) - new Date(start)) / 86400000);
    if (days < 1) {
      estimate.textContent = 'Return date must be after pickup date.';
      return;
    }

    var fee = (form.return_office_id.value !== homeOfficeId) ? oneWayFee : 0;
    var total = days * dailyRate + fee;

    estimate.textContent = days + (days > 1 ? ' days' : ' day') + ' × ' + currency + dailyRate.toFixed(2)
      + (fee ? ' + one-way fee ' + currency + fee.toFixed(2) : '')
      + ' = ' + currency + total.toFixed(2);
  }

  form.addEventListener('change', updateEstimate);
  updateEstimate();
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
