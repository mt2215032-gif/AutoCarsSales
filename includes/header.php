<?php

$user = current_user();

$inAdmin = strpos($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') !== false;

$tabTitle = empty($pageTitle) ? APP_NAME : $pageTitle . ' · ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($tabTitle) ?></title>
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="<?= $inAdmin ? 'admin' : 'site' ?>">

<header class="topbar">
  <div class="wrap topbar-inner">

    <a class="brand" href="<?= e(url($inAdmin ? 'admin/' : '')) ?>">
      🚗 <?= e(APP_NAME) ?>
      <?php if ($inAdmin): ?><small>Admin desk</small><?php endif; ?>
    </a>

    <nav>
      <?php if ($inAdmin): ?>
        <a href="<?= e(url('admin/')) ?>">Dashboard</a>
        <a href="<?= e(url('admin/cars.php')) ?>">Vehicles</a>
        <a href="<?= e(url('admin/bookings.php')) ?>">Bookings</a>
        <a href="<?= e(url('admin/payments.php')) ?>">Payments</a>
        <a href="<?= e(url('admin/reports.php')) ?>">Reports</a>
        <a href="<?= e(url('admin/offices.php')) ?>">Offices</a>
        <a href="<?= e(url('admin/customers.php')) ?>">Customers</a>
        <a href="<?= e(url('')) ?>">View site</a>
      <?php else: ?>
        <a href="<?= e(url('')) ?>">Find a car</a>
        <a href="<?= e(url('locations.php')) ?>">Locations</a>
        <?php if ($user): ?>
          <a href="<?= e(url('bookings.php')) ?>">My bookings</a>
        <?php endif; ?>
        <?php if (is_staff()): ?>
          <a href="<?= e(url('admin/')) ?>">Admin desk</a>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($user): ?>
        <span class="who"><?= e($user['name']) ?></span>
        <a href="<?= e(url('logout.php')) ?>">Sign out</a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>">Sign in</a>
        <a class="btn btn-small" href="<?= e(url('register.php')) ?>">Register</a>
      <?php endif; ?>
    </nav>

  </div>
</header>

<main class="wrap">

<?php foreach (flash() as $flashMessage): ?>
  <div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['msg']) ?></div>
<?php endforeach; ?>
