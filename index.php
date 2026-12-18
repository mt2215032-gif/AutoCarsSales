<?php
require __DIR__ . '/includes/bootstrap.php';

$f = [
    'q'            => trim((string) ($_GET['q'] ?? '')),
    'make'         => (string) ($_GET['make'] ?? ''),
    'category'     => (string) ($_GET['category'] ?? ''),
    'transmission' => (string) ($_GET['transmission'] ?? ''),
    'fuel'         => (string) ($_GET['fuel'] ?? ''),
    'seats'        => (string) ($_GET['seats'] ?? ''),
    'doors'        => (string) ($_GET['doors'] ?? ''),
    'color'        => (string) ($_GET['color'] ?? ''),
    'year_min'     => (string) ($_GET['year_min'] ?? ''),
    'year_max'     => (string) ($_GET['year_max'] ?? ''),
    'price_min'    => (string) ($_GET['price_min'] ?? ''),
    'price_max'    => (string) ($_GET['price_max'] ?? ''),
    'mileage_max'  => (string) ($_GET['mileage_max'] ?? ''),
    'country'      => (string) ($_GET['country'] ?? ''),
    'office'       => (string) ($_GET['office'] ?? ''),
    'start'        => (string) ($_GET['start'] ?? ''),
    'end'          => (string) ($_GET['end'] ?? ''),
    'sort'         => (string) ($_GET['sort'] ?? 'price_asc'),
];

$where  = ["c.status = 'available'"];
$params = [];
$errors = [];

if ($f['q'] !== '') {
    $where[] = '(c.make LIKE ? OR c.model LIKE ? OR c.features LIKE ? OR o.city LIKE ?)';
    $like = '%' . $f['q'] . '%';
    array_push($params, $like, $like, $like, $like);
}
$exact = ['make' => 'c.make', 'category' => 'c.category', 'transmission' => 'c.transmission',
          'fuel' => 'c.fuel_type', 'color' => 'c.color', 'country' => 'o.country', 'office' => 'c.office_id'];
foreach ($exact as $key => $col) {
    if ($f[$key] !== '') { $where[] = "$col = ?"; $params[] = $f[$key]; }
}
$ranges = ['seats' => ['c.seats', '>='], 'doors' => ['c.doors', '>='], 'year_min' => ['c.year', '>='],
           'year_max' => ['c.year', '<='], 'price_min' => ['c.daily_rate', '>='],
           'price_max' => ['c.daily_rate', '<='], 'mileage_max' => ['c.mileage', '<=']];
foreach ($ranges as $key => [$col, $op]) {
    if ($f[$key] !== '' && is_numeric($f[$key])) { $where[] = "$col $op ?"; $params[] = $f[$key] + 0; }
}

$days = null;
if ($f['start'] !== '' || $f['end'] !== '') {
    if (!valid_date($f['start']) || !valid_date($f['end'])) {
        $errors[] = 'Please choose both a pickup and a return date.';
    } elseif (($days = rental_days($f['start'], $f['end'])) < 1) {
        $errors[] = 'The return date must be after the pickup date.';
        $days = null;
    } elseif ($f['start'] < date('Y-m-d')) {
        $errors[] = 'The pickup date cannot be in the past.';
        $days = null;
    } else {
        $in = implode(',', array_fill(0, count(BLOCKING_STATUSES), '?'));
        $where[] = "NOT EXISTS (SELECT 1 FROM bookings b WHERE b.car_id = c.id AND b.status IN ($in) AND b.start_date < ? AND b.end_date > ?)";
        array_push($params, ...BLOCKING_STATUSES);
        array_push($params, $f['end'], $f['start']);
    }
}

$sorts = [
    'price_asc'  => 'c.daily_rate ASC',
    'price_desc' => 'c.daily_rate DESC',
    'year_desc'  => 'c.year DESC, c.daily_rate ASC',
    'seats_desc' => 'c.seats DESC, c.daily_rate ASC',
    'make'       => 'c.make ASC, c.model ASC',
];
$order = $sorts[$f['sort']] ?? $sorts['price_asc'];

$cars = q('SELECT c.*, o.name AS office_name, o.city, o.country FROM cars c JOIN offices o ON o.id = c.office_id
           WHERE ' . implode(' AND ', $where) . " ORDER BY $order", $params)->fetchAll();

$makes     = q("SELECT DISTINCT make FROM cars WHERE status = 'available' ORDER BY make")->fetchAll(PDO::FETCH_COLUMN);
$colors    = q("SELECT DISTINCT color FROM cars WHERE status = 'available' ORDER BY color")->fetchAll(PDO::FETCH_COLUMN);
$countries = q('SELECT DISTINCT country FROM offices ORDER BY country')->fetchAll(PDO::FETCH_COLUMN);
$officeOpts = [];
foreach (offices() as $o) { $officeOpts[$o['id']] = $o['city'] . ' — ' . $o['name']; }

$dateQuery = ($days !== null) ? '&start=' . urlencode($f['start']) . '&end=' . urlencode($f['end']) : '';

$pageTitle = 'Find a car';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <h1>Rent the right car, anywhere in the world</h1>
  <p>Search our fleet by any specification and pick it up from any of our <?= count(offices()) ?> offices.</p>
</section>

<div class="search-layout">
  <form class="card filters" method="get" action="<?= e(url('')) ?>">
    <h2>Search</h2>
    <label>Keyword<input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Make, model, feature, city"></label>
    <div class="row2">
      <label>Pickup date<input type="date" name="start" value="<?= e($f['start']) ?>" min="<?= date('Y-m-d') ?>"></label>
      <label>Return date<input type="date" name="end" value="<?= e($f['end']) ?>" min="<?= date('Y-m-d') ?>"></label>
    </div>
    <label>Country<select name="country"><option value="">Any country</option><?= select_options($countries, $f['country']) ?></select></label>
    <label>Office<select name="office"><option value="">Any office</option><?= select_options($officeOpts, $f['office'], true) ?></select></label>
    <label>Make<select name="make"><option value="">Any make</option><?= select_options($makes, $f['make']) ?></select></label>
    <label>Category<select name="category"><option value="">Any category</option><?= select_options(CATEGORIES, $f['category']) ?></select></label>
    <div class="row2">
      <label>Transmission<select name="transmission"><option value="">Any</option><?= select_options(TRANSMISSIONS, $f['transmission']) ?></select></label>
      <label>Fuel<select name="fuel"><option value="">Any</option><?= select_options(FUEL_TYPES, $f['fuel']) ?></select></label>
    </div>
    <div class="row2">
      <label>Min. seats<input type="number" name="seats" min="1" max="20" value="<?= e($f['seats']) ?>"></label>
      <label>Min. doors<input type="number" name="doors" min="2" max="5" value="<?= e($f['doors']) ?>"></label>
    </div>
    <div class="row2">
      <label>Year from<input type="number" name="year_min" min="1990" max="2100" value="<?= e($f['year_min']) ?>"></label>
      <label>Year to<input type="number" name="year_max" min="1990" max="2100" value="<?= e($f['year_max']) ?>"></label>
    </div>
    <div class="row2">
      <label>Price/day from<input type="number" name="price_min" min="0" step="1" value="<?= e($f['price_min']) ?>"></label>
      <label>Price/day to<input type="number" name="price_max" min="0" step="1" value="<?= e($f['price_max']) ?>"></label>
    </div>
    <div class="row2">
      <label>Colour<select name="color"><option value="">Any</option><?= select_options($colors, $f['color']) ?></select></label>
      <label>Max. mileage<input type="number" name="mileage_max" min="0" step="1000" value="<?= e($f['mileage_max']) ?>"></label>
    </div>
    <label>Sort by<select name="sort"><?= select_options([
        'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low',
        'year_desc' => 'Newest first', 'seats_desc' => 'Most seats', 'make' => 'Make A–Z'], $f['sort'], true) ?></select></label>
    <div class="actions">
      <button class="btn" type="submit">Search</button>
      <a class="btn btn-ghost" href="<?= e(url('')) ?>">Reset</a>
    </div>
  </form>

  <section class="results">
    <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
    <p class="muted"><?= count($cars) ?> car<?= count($cars) === 1 ? '' : 's' ?> found<?= $days ? ' available for ' . $days . ' day' . ($days > 1 ? 's' : '') . ' (' . e($f['start']) . ' → ' . e($f['end']) . ')' : '' ?>.</p>
    <?php if (!$cars): ?>
      <div class="card empty">No cars match your search. Try widening the filters.</div>
    <?php endif; ?>
    <div class="grid">
      <?php foreach ($cars as $c): ?>
        <article class="card car">
          <div class="car-art cat-<?= e(strtolower($c['category'])) ?>"><span><?= car_icon($c['category']) ?></span></div>
          <div class="car-body">
            <h3><?= e($c['make'] . ' ' . $c['model']) ?> <small><?= e($c['year']) ?></small></h3>
            <p class="muted">📍 <?= e($c['city'] . ', ' . $c['country']) ?></p>
            <ul class="specs">
              <li><?= e($c['category']) ?></li><li><?= e($c['transmission']) ?></li>
              <li><?= e($c['fuel_type']) ?></li><li><?= e($c['seats']) ?> seats</li><li><?= e($c['color']) ?></li>
            </ul>
            <div class="price-row">
              <div><strong><?= money($c['daily_rate']) ?></strong><span class="muted">/day</span>
                <?php if ($days): ?><div class="muted small"><?= money($c['daily_rate'] * $days) ?> total</div><?php endif; ?>
              </div>
              <a class="btn" href="<?= e(url('car.php?id=' . $c['id'] . $dateQuery)) ?>">View &amp; reserve</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
