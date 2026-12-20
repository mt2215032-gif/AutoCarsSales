<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();

const CAR_FIELDS = [
    'office_id', 'make', 'model', 'year', 'category', 'transmission', 'fuel_type',
    'seats', 'doors', 'color', 'mileage', 'plate_number', 'daily_rate', 'status', 'features',
];

function validate_car(array $car, int $carId): array
{
    $errors = [];
    $nextYear = (int) date('Y') + 1;

    if (!q('SELECT 1 FROM offices WHERE id = ?', [(int) $car['office_id']])->fetch()) {
        $errors[] = 'Choose an office.';
    }
    if ($car['make'] === '' || $car['model'] === '') {
        $errors[] = 'Make and model are required.';
    }
    if (!ctype_digit($car['year']) || $car['year'] < 1990 || $car['year'] > $nextYear) {
        $errors[] = 'Enter a valid year.';
    }
    if (!in_array($car['category'], CATEGORIES, true)) {
        $errors[] = 'Choose a category.';
    }
    if (!in_array($car['transmission'], TRANSMISSIONS, true)) {
        $errors[] = 'Choose a transmission.';
    }
    if (!in_array($car['fuel_type'], FUEL_TYPES, true)) {
        $errors[] = 'Choose a fuel type.';
    }
    if (!in_array($car['status'], CAR_STATUSES, true)) {
        $errors[] = 'Choose a status.';
    }
    if (!ctype_digit($car['seats']) || $car['seats'] < 1 || $car['seats'] > 20) {
        $errors[] = 'Seats must be 1–20.';
    }
    if (!ctype_digit($car['doors']) || $car['doors'] < 2 || $car['doors'] > 6) {
        $errors[] = 'Doors must be 2–6.';
    }
    if (!ctype_digit($car['mileage'])) {
        $errors[] = 'Mileage must be a whole number.';
    }
    if (!is_numeric($car['daily_rate']) || $car['daily_rate'] <= 0) {
        $errors[] = 'Daily rate must be positive.';
    }
    if ($car['color'] === '') {
        $errors[] = 'Colour is required.';
    }

    if ($car['plate_number'] === '') {
        $errors[] = 'Plate number is required.';
    } elseif (q('SELECT 1 FROM cars WHERE plate_number = ? AND id <> ?', [$car['plate_number'], $carId])->fetch()) {
        $errors[] = 'Another car already uses that plate number.';
    }

    return $errors;
}

$action = $_GET['action'] ?? 'list';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $carId = (int) ($_POST['id'] ?? 0);

    if (($_POST['action'] ?? '') === 'delete') {
        $hasBookings = q('SELECT 1 FROM bookings WHERE car_id = ? LIMIT 1', [$carId])->fetch();

        if ($hasBookings) {
            q("UPDATE cars SET status = 'retired' WHERE id = ?", [$carId]);
            flash('This car has booking history, so it was retired instead of deleted.', 'info');
        } else {
            q('DELETE FROM cars WHERE id = ?', [$carId]);
            flash('Car deleted.');
        }
        redirect('admin/cars.php');
    }

    $car = [];
    foreach (CAR_FIELDS as $field) {
        $car[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $car['plate_number'] = strtoupper($car['plate_number']);

    $errors = validate_car($car, $carId);

    if (!$errors) {
        $values = [];
        foreach (CAR_FIELDS as $field) {
            $values[] = ($field === 'features' && $car[$field] === '') ? null : $car[$field];
        }

        if ($carId) {
            $setParts = [];
            foreach (CAR_FIELDS as $field) {
                $setParts[] = "$field = ?";
            }
            $setPart = implode(', ', $setParts);
            q("UPDATE cars SET $setPart WHERE id = ?", array_merge($values, [$carId]));
            flash('Car updated.');
        } else {
            $columns = implode(', ', CAR_FIELDS);
            q("INSERT INTO cars ($columns) VALUES (" . placeholders(CAR_FIELDS) . ')', $values);
            flash('Car added to the fleet.');
        }
        redirect('admin/cars.php');
    }

    $action = 'edit';
    $car['id'] = $carId;
}

if ($action === 'edit' || $action === 'new') {
    if (!isset($car)) {
        $car = null;
        if ($action === 'edit') {
            $car = q('SELECT * FROM cars WHERE id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
        }
        if (!$car) {
            $car = [];
            foreach (CAR_FIELDS as $field) {
                $car[$field] = '';
            }
            $car['id']     = 0;
            $car['doors']  = 4;
            $car['status'] = 'available';
            $car['year']   = date('Y');
        }
    }

    $pageTitle = $car['id'] ? 'Edit car' : 'Add car';
    require __DIR__ . '/../includes/header.php';
    ?>

    <p><a href="<?= e(url('admin/cars.php')) ?>">← All vehicles</a></p>

    <form class="card form-grid" method="post" action="<?= e(url('admin/cars.php')) ?>">
      <h1 class="span-all"><?= e($pageTitle) ?></h1>

      <?php foreach ($errors as $error): ?>
        <div class="alert alert-error span-all"><?= e($error) ?></div>
      <?php endforeach; ?>

      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $car['id'] ?>">

      <label>Make<input name="make" required value="<?= e($car['make']) ?>"></label>
      <label>Model<input name="model" required value="<?= e($car['model']) ?>"></label>
      <label>Year<input type="number" name="year" required value="<?= e($car['year']) ?>"></label>
      <label>Plate number<input name="plate_number" required value="<?= e($car['plate_number']) ?>"></label>
      <label>Category<select name="category"><?= select_options(CATEGORIES, $car['category']) ?></select></label>
      <label>Transmission<select name="transmission"><?= select_options(TRANSMISSIONS, $car['transmission']) ?></select></label>
      <label>Fuel<select name="fuel_type"><?= select_options(FUEL_TYPES, $car['fuel_type']) ?></select></label>
      <label>Colour<input name="color" required value="<?= e($car['color']) ?>"></label>
      <label>Seats<input type="number" name="seats" min="1" max="20" required value="<?= e($car['seats']) ?>"></label>
      <label>Doors<input type="number" name="doors" min="2" max="6" required value="<?= e($car['doors']) ?>"></label>
      <label>Mileage (km)<input type="number" name="mileage" min="0" required value="<?= e($car['mileage']) ?>"></label>
      <label>Daily rate<input type="number" name="daily_rate" min="1" step="0.01" required value="<?= e($car['daily_rate']) ?>"></label>
      <label>Office<select name="office_id"><?= select_options(office_options(), $car['office_id'], true) ?></select></label>
      <label>Status<select name="status"><?= select_options(CAR_STATUSES, $car['status']) ?></select></label>
      <label class="span-all">Features (comma separated)<input name="features" value="<?= e($car['features']) ?>"></label>

      <div class="actions span-all"><button class="btn" type="submit">Save</button></div>
    </form>

    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$searchText   = trim((string) ($_GET['q'] ?? ''));
$officeFilter = (string) ($_GET['office'] ?? '');
$statusFilter = (string) ($_GET['status'] ?? '');

$conditions = ['1=1'];
$params     = [];

if ($searchText !== '') {
    $conditions[] = '(c.make LIKE ? OR c.model LIKE ? OR c.plate_number LIKE ?)';
    array_push($params, "%$searchText%", "%$searchText%", "%$searchText%");
}
if ($officeFilter !== '') {
    $conditions[] = 'c.office_id = ?';
    $params[] = $officeFilter;
}
if ($statusFilter !== '') {
    $conditions[] = 'c.status = ?';
    $params[] = $statusFilter;
}

$cars = q(
    'SELECT c.*, o.city
     FROM cars c
     JOIN offices o ON o.id = c.office_id
     WHERE ' . implode(' AND ', $conditions) . '
     ORDER BY o.city, c.make, c.model',
    $params
)->fetchAll();

$officeCities = [];
foreach (offices() as $office) {
    $officeCities[$office['id']] = $office['city'];
}

$pageTitle = 'Vehicles';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
  <h1>Vehicles</h1>
  <a class="btn" href="<?= e(url('admin/cars.php?action=new')) ?>">+ Add car</a>
</div>

<form class="card inline-filters" method="get">
  <input name="q" placeholder="Make, model or plate" value="<?= e($searchText) ?>">
  <select name="office"><option value="">All offices</option><?= select_options($officeCities, $officeFilter, true) ?></select>
  <select name="status"><option value="">Any status</option><?= select_options(CAR_STATUSES, $statusFilter) ?></select>
  <button class="btn" type="submit">Filter</button>
</form>

<div class="card table-wrap">
<table class="table">
  <thead>
    <tr><th>Plate</th><th>Car</th><th>Specs</th><th>Office</th><th>Rate</th><th>Status</th><th></th></tr>
  </thead>
  <tbody>
  <?php foreach ($cars as $car): ?>
    <tr>
      <td><code><?= e($car['plate_number']) ?></code></td>
      <td><?= car_icon($car['category']) ?> <?= e($car['make'] . ' ' . $car['model'] . ' ' . $car['year']) ?></td>
      <td class="small">
        <?= e($car['category'] . ' · ' . $car['transmission'] . ' · ' . $car['fuel_type'] . ' · ' . $car['seats'] . ' seats · ' . $car['color']) ?>
      </td>
      <td><?= e($car['city']) ?></td>
      <td><?= money($car['daily_rate']) ?></td>
      <td><?= status_badge($car['status']) ?></td>
      <td class="nowrap">
        <a class="btn btn-small btn-ghost" href="<?= e(url('admin/cars.php?action=edit&id=' . $car['id'])) ?>">Edit</a>
        <form method="post" class="inline" onsubmit="return confirm('Delete or retire this car?');">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int) $car['id'] ?>">
          <button class="btn btn-small btn-danger" type="submit">Delete</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>

  <?php if (!$cars): ?>
    <tr><td colspan="7" class="muted">No vehicles found.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
