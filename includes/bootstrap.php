<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

const CATEGORIES    = ['Economy', 'Compact', 'Sedan', 'SUV', 'Luxury', 'Sports', 'Van', 'Electric'];
const TRANSMISSIONS = ['Automatic', 'Manual'];
const FUEL_TYPES    = ['Petrol', 'Diesel', 'Hybrid', 'Electric'];
const CAR_STATUSES  = ['available', 'maintenance', 'retired'];
const BOOKING_STATUSES = ['pending', 'confirmed', 'active', 'completed', 'cancelled'];
const BLOCKING_STATUSES = ['pending', 'confirmed', 'active']; // statuses that hold a car
const PAYMENT_METHODS = ['card' => 'Card', 'cash' => 'Cash', 'bank_transfer' => 'Bank transfer'];

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Database connection failed. Check config.php / DB_* environment variables.');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function e($v): string {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void {
    header('Location: ' . url($path));
    exit;
}

function money($amount): string {
    return CURRENCY . number_format((float) $amount, 2);
}

function flash(?string $msg = null, string $type = 'success') {
    if ($msg !== null) {
        $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

/* ---------- CSRF ---------- */

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void {
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid form token. Please go back and try again.');
    }
}

/* ---------- Auth ---------- */

function current_user(): ?array {
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = q('SELECT id, name, email, phone, country, license_number, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null;
        }
    }
    return $user;
}

function is_staff(): bool {
    $u = current_user();
    return $u !== null && in_array($u['role'], ['staff', 'admin'], true);
}

function require_login(): array {
    $u = current_user();
    if ($u === null) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url();
        flash('Please sign in to continue.', 'info');
        redirect('login.php');
    }
    return $u;
}

function require_staff(): array {
    $u = require_login();
    if (!is_staff()) {
        http_response_code(403);
        exit('Staff access only.');
    }
    return $u;
}

function require_admin(): array {
    $u = require_staff();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Administrator access only.');
    }
    return $u;
}

/* ---------- Domain helpers ---------- */

function valid_date(string $d): bool {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function rental_days(string $start, string $end): int {
    return (int) (new DateTime($start))->diff(new DateTime($end))->format('%r%a');
}

/** True when the car has no blocking booking that overlaps [start, end). */
function car_is_free(int $carId, string $start, string $end, ?int $ignoreBookingId = null): bool {
    $in = implode(',', array_fill(0, count(BLOCKING_STATUSES), '?'));
    $sql = "SELECT COUNT(*) FROM bookings WHERE car_id = ? AND status IN ($in) AND start_date < ? AND end_date > ?";
    $params = array_merge([$carId], BLOCKING_STATUSES, [$end, $start]);
    if ($ignoreBookingId) {
        $sql .= ' AND id <> ?';
        $params[] = $ignoreBookingId;
    }
    return (int) q($sql, $params)->fetchColumn() === 0;
}

function offices(): array {
    static $list = null;
    return $list ??= q('SELECT * FROM offices ORDER BY country, city')->fetchAll();
}

function amount_paid(int $bookingId): float {
    return (float) q('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = ?', [$bookingId])->fetchColumn();
}

function status_badge(string $status): string {
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function car_icon(string $category): string {
    $icons = ['Economy' => '🚗', 'Compact' => '🚙', 'Sedan' => '🚘', 'SUV' => '🚙', 'Luxury' => '🏎️',
              'Sports' => '🏎️', 'Van' => '🚐', 'Electric' => '⚡'];
    return $icons[$category] ?? '🚗';
}

function select_options(array $options, $selected, bool $assoc = false): string {
    $html = '';
    foreach ($options as $k => $label) {
        $value = $assoc ? $k : $label;
        $sel = ((string) $value === (string) $selected) ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $sel . '>' . e($label) . '</option>';
    }
    return $html;
}
