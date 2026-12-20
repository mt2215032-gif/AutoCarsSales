<?php
require __DIR__ . '/includes/bootstrap.php';

$officeList = q(
    "SELECT o.*,
            (SELECT COUNT(*) FROM cars c WHERE c.office_id = o.id AND c.status = 'available') AS car_count
     FROM offices o
     ORDER BY o.country, o.city"
)->fetchAll();

$pageTitle = 'Locations';
require __DIR__ . '/includes/header.php';
?>

<h1>Our offices</h1>
<p class="muted">Pick up from any office and return to any other — a one-way fee of <?= money(ONE_WAY_FEE) ?> applies.</p>

<div class="grid">
  <?php foreach ($officeList as $office): ?>
    <div class="card office">
      <h3><?= e($office['city']) ?>, <?= e($office['country']) ?></h3>
      <p><strong><?= e($office['name']) ?></strong><br><?= e($office['address']) ?></p>
      <p class="muted small"><?= e($office['phone'] ?? '') ?><br><?= e($office['email'] ?? '') ?></p>

      <?php $carWord = ($office['car_count'] == 1) ? 'car' : 'cars'; ?>
      <a class="btn btn-small" href="<?= e(url('?office=' . $office['id'])) ?>">See <?= (int) $office['car_count'] ?> <?= $carWord ?></a>
    </div>
  <?php endforeach; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
