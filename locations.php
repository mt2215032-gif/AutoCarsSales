<?php
require __DIR__ . '/includes/bootstrap.php';

$rows = q("SELECT o.*, (SELECT COUNT(*) FROM cars c WHERE c.office_id = o.id AND c.status = 'available') AS car_count
           FROM offices o ORDER BY o.country, o.city")->fetchAll();

$pageTitle = 'Locations';
require __DIR__ . '/includes/header.php';
?>
<h1>Our offices</h1>
<p class="muted">Pick up from any office and return to any other — a one-way fee of <?= money(ONE_WAY_FEE) ?> applies.</p>
<div class="grid">
  <?php foreach ($rows as $o): ?>
    <div class="card office">
      <h3><?= e($o['city']) ?>, <?= e($o['country']) ?></h3>
      <p><strong><?= e($o['name']) ?></strong><br><?= e($o['address']) ?></p>
      <p class="muted small"><?= e($o['phone'] ?? '') ?><br><?= e($o['email'] ?? '') ?></p>
      <a class="btn btn-small" href="<?= e(url('?office=' . $o['id'])) ?>">See <?= (int) $o['car_count'] ?> car<?= $o['car_count'] == 1 ? '' : 's' ?></a>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
