<?php
require __DIR__ . '/includes/bootstrap.php';

$filterNames = [
    'q', 'make', 'category', 'transmission', 'fuel', 'seats', 'doors', 'color',
    'year_min', 'year_max', 'price_min', 'price_max', 'mileage_max',
    'country', 'office', 'start', 'end',
];

$filters = [];
foreach ($filterNames as $name) {
    $filters[$name] = trim((string) ($_GET[$name] ?? ''));
}
$filters['sort'] = (string) ($_GET['sort'] ?? 'price_asc');

$conditions = ["c.status = 'available'"];
$params     = [];
$errors     = [];

if ($filters['q'] !== '') {
    $conditions[] = '(c.make LIKE ? OR c.model LIKE ? OR c.features LIKE ? OR o.city LIKE ?)';
    $keyword = '%' . $filters['q'] . '%';
    array_push($params, $keyword, $keyword, $keyword, $keyword);
}

$exactFilters = [
    'make'         => 'c.make',
    'category'     => 'c.category',
    'transmission' => 'c.transmission',
    'fuel'         => 'c.fuel_type',
    'color'        => 'c.color',
    'country'      => 'o.country',
    'office'       => 'c.office_id',
];
foreach ($exactFilters as $name => $column) {
    if ($filters[$name] !== '') {
        $conditions[] = "$column = ?";
        $params[] = $filters[$name];
    }
}

$numberFilters = [
    'seats'       => ['c.seats',      '>='],
    'doors'       => ['c.doors',      '>='],
    'year_min'    => ['c.year',       '>='],
    'year_max'    => ['c.year',       '<='],
    'price_min'   => ['c.daily_rate', '>='],
    'price_max'   => ['c.daily_rate', '<='],
    'mileage_max' => ['c.mileage',    '<='],
];
foreach ($numberFilters as $name => $rule) {
    $column = $rule[0];
    $operator = $rule[1];

    if ($filters[$name] !== '' && is_numeric($filters[$name])) {
        $conditions[] = "$column $operator ?";
        $params[] = $filters[$name] + 0;
    }
}

$days = null;
$datesGiven = $filters['start'] !== '' || $filters['end'] !== '';

if ($datesGiven) {
    if (!valid_date($filters['start']) || !valid_date($filters['end'])) {
        $errors[] = 'Please choose both a pickup and a return date.';
    } elseif (rental_days($filters['start'], $filters['end']) < 1) {
        $errors[] = 'The return date must be after the pickup date.';
    } elseif ($filters['start'] < date('Y-m-d')) {
        $errors[] = 'The pickup date cannot be in the past.';
    } else {
        $days = rental_days($filters['start'], $filters['end']);

        $conditions[] = 'NOT EXISTS (
            SELECT 1 FROM bookings b
            WHERE b.car_id = c.id
              AND b.status IN (' . placeholders(BLOCKING_STATUSES) . ')
              AND b.start_date < ?
              AND b.end_date > ?
        )';
        foreach (BLOCKING_STATUSES as $status) {
            $params[] = $status;
        }
        $params[] = $filters['end'];
        $params[] = $filters['start'];
    }
}

$sortOptions = [
    'price_asc'  => 'c.daily_rate ASC',
    'price_desc' => 'c.daily_rate DESC',
    'year_desc'  => 'c.year DESC, c.daily_rate ASC',
    'seats_desc' => 'c.seats DESC, c.daily_rate ASC',
    'make'       => 'c.make ASC, c.model ASC',
];
$orderBy = $sortOptions[$filters['sort']] ?? $sortOptions['price_asc'];

$sql = 'SELECT c.*, o.name AS office_name, o.city, o.country
        FROM cars c
        JOIN offices o ON o.id = c.office_id
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY ' . $orderBy;

$cars = q($sql, $params)->fetchAll();

$makes     = q("SELECT DISTINCT make  FROM cars WHERE status = 'available' ORDER BY make")->fetchAll(PDO::FETCH_COLUMN);
$colors    = q("SELECT DISTINCT color FROM cars WHERE status = 'available' ORDER BY color")->fetchAll(PDO::FETCH_COLUMN);
$countries = q('SELECT DISTINCT country FROM offices ORDER BY country')->fetchAll(PDO::FETCH_COLUMN);

$sortLabels = [
    'price_asc'  => 'Price: low to high',
    'price_desc' => 'Price: high to low',
    'year_desc'  => 'Newest first',
    'seats_desc' => 'Most seats',
    'make'       => 'Make A–Z',
];

$dateQuery = '';
if ($days !== null) {
    $dateQuery = '&start=' . urlencode($filters['start']) . '&end=' . urlencode($filters['end']);
}

$resultText = count($cars) . (count($cars) === 1 ? ' car' : ' cars') . ' found';
if ($days !== null) {
    $resultText .= ' available for ' . $days . ($days > 1 ? ' days' : ' day')
                 . ' (' . $filters['start'] . ' → ' . $filters['end'] . ')';
}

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

    <label>Keyword
      <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Make, model, feature, city">
    </label>

    <div class="row2">
      <label>Pickup date<input type="date" name="start" value="<?= e($filters['start']) ?>" min="<?= date('Y-m-d') ?>"></label>
      <label>Return date<input type="date" name="end" value="<?= e($filters['end']) ?>" min="<?= date('Y-m-d') ?>"></label>
    </div>

    <label>Country
      <select name="country"><option value="">Any country</option><?= select_options($countries, $filters['country']) ?></select>
    </label>
    <label>Office
      <select name="office"><option value="">Any office</option><?= select_options(office_options(), $filters['office'], true) ?></select>
    </label>
    <label>Make
      <select name="make"><option value="">Any make</option><?= select_options($makes, $filters['make']) ?></select>
    </label>
    <label>Category
      <select name="category"><option value="">Any category</option><?= select_options(CATEGORIES, $filters['category']) ?></select>
    </label>

    <div class="row2">
      <label>Transmission<select name="transmission"><option value="">Any</option><?= select_options(TRANSMISSIONS, $filters['transmission']) ?></select></label>
      <label>Fuel<select name="fuel"><option value="">Any</option><?= select_options(FUEL_TYPES, $filters['fuel']) ?></select></label>
    </div>
    <div class="row2">
      <label>Min. seats<input type="number" name="seats" min="1" max="20" value="<?= e($filters['seats']) ?>"></label>
      <label>Min. doors<input type="number" name="doors" min="2" max="5" value="<?= e($filters['doors']) ?>"></label>
    </div>
    <div class="row2">
      <label>Year from<input type="number" name="year_min" min="1990" max="2100" value="<?= e($filters['year_min']) ?>"></label>
      <label>Year to<input type="number" name="year_max" min="1990" max="2100" value="<?= e($filters['year_max']) ?>"></label>
    </div>
    <div class="row2">
      <label>Price/day from<input type="number" name="price_min" min="0" step="1" value="<?= e($filters['price_min']) ?>"></label>
      <label>Price/day to<input type="number" name="price_max" min="0" step="1" value="<?= e($filters['price_max']) ?>"></label>
    </div>
    <div class="row2">
      <label>Colour<select name="color"><option value="">Any</option><?= select_options($colors, $filters['color']) ?></select></label>
      <label>Max. mileage<input type="number" name="mileage_max" min="0" step="1000" value="<?= e($filters['mileage_max']) ?>"></label>
    </div>

    <label>Sort by
      <select name="sort"><?= select_options($sortLabels, $filters['sort'], true) ?></select>
    </label>

    <div class="actions">
      <button class="btn" type="submit">Search</button>
      <a class="btn btn-ghost" href="<?= e(url('')) ?>">Reset</a>
    </div>
  </form>

  <section class="results">

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <p class="muted"><?= e($resultText) ?>.</p>

    <?php if (!$cars): ?>
      <div class="card empty">No cars match your search. Try widening the filters.</div>
    <?php endif; ?>

    <div class="grid">
      <?php foreach ($cars as $car): ?>
        <article class="card car">
          <div class="car-art cat-<?= e(strtolower($car['category'])) ?>"><span><?= car_icon($car['category']) ?></span></div>

          <div class="car-body">
            <h3><?= e($car['make'] . ' ' . $car['model']) ?> <small><?= e($car['year']) ?></small></h3>
            <p class="muted">📍 <?= e($car['city'] . ', ' . $car['country']) ?></p>

            <ul class="specs">
              <li><?= e($car['category']) ?></li>
              <li><?= e($car['transmission']) ?></li>
              <li><?= e($car['fuel_type']) ?></li>
              <li><?= e($car['seats']) ?> seats</li>
              <li><?= e($car['color']) ?></li>
            </ul>

            <div class="price-row">
              <div>
                <strong><?= money($car['daily_rate']) ?></strong><span class="muted">/day</span>
                <?php if ($days): ?>
                  <div class="muted small"><?= money($car['daily_rate'] * $days) ?> total</div>
                <?php endif; ?>
              </div>
              <a class="btn" href="<?= e(url('car.php?id=' . $car['id'] . $dateQuery)) ?>">View &amp; reserve</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

  </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
