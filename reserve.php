<?php
require __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('');
}

csrf_check();

$carId          = (int) ($_POST['car_id'] ?? 0);
$start          = (string) ($_POST['start'] ?? '');
$end            = (string) ($_POST['end'] ?? '');
$returnOfficeId = (int) ($_POST['return_office_id'] ?? 0);
$notes          = trim((string) ($_POST['notes'] ?? ''));

$backToCar = 'car.php?id=' . $carId . '&start=' . urlencode($start) . '&end=' . urlencode($end);

$user = current_user();

if (!$user) {
    $_SESSION['after_login'] = url($backToCar);
    flash('Please sign in or create an account to complete your reservation.', 'info');
    redirect('login.php');
}

$car          = q('SELECT * FROM cars WHERE id = ?', [$carId])->fetch();
$returnOffice = q('SELECT id FROM offices WHERE id = ?', [$returnOfficeId])->fetch();

$error = null;

if (!$car || $car['status'] !== 'available') {
    $error = 'This car is not available for reservation.';
} elseif (!$returnOffice) {
    $error = 'Please choose a valid return office.';
} elseif (!valid_date($start) || !valid_date($end)) {
    $error = 'Please choose valid pickup and return dates.';
} elseif ($start < date('Y-m-d')) {
    $error = 'The pickup date cannot be in the past.';
} elseif (rental_days($start, $end) < 1) {
    $error = 'The return date must be after the pickup date.';
} elseif (rental_days($start, $end) > 90) {
    $error = 'Reservations are limited to 90 days. Please contact an office for longer rentals.';
}

if ($error !== null) {
    flash($error, 'error');
    redirect($backToCar);
}

$days      = rental_days($start, $end);
$dailyRate = (float) $car['daily_rate'];

$pickupOfficeId = (int) $car['office_id'];
$oneWayFee      = ($returnOfficeId !== $pickupOfficeId) ? ONE_WAY_FEE : 0.0;

$total = round($days * $dailyRate + $oneWayFee, 2);

$pdo = db();
$pdo->beginTransaction();

try {
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        q('SELECT id FROM cars WHERE id = ? FOR UPDATE', [$carId]);
    }

    if (!car_is_free($carId, $start, $end)) {
        $pdo->rollBack();
        flash('Sorry, this car is already reserved for some of those dates. Please pick other dates or another car.', 'error');
        redirect($backToCar);
    }

    q(
        'INSERT INTO bookings
            (user_id, car_id, pickup_office_id, return_office_id, start_date, end_date,
             days, daily_rate, one_way_fee, total_amount, status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $user['id'], $carId, $pickupOfficeId, $returnOfficeId, $start, $end,
            $days, $dailyRate, $oneWayFee, $total, 'pending', ($notes !== '' ? $notes : null),
        ]
    );
    $bookingId = (int) $pdo->lastInsertId();

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    throw $exception;
}

flash("Reservation #$bookingId received! Total " . money($total) . '. Our staff will confirm it shortly.');
redirect('bookings.php');
