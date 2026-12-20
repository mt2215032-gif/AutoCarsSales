<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const CATEGORIES    = ['Economy', 'Compact', 'Sedan', 'SUV', 'Luxury', 'Sports', 'Van', 'Electric'];
const TRANSMISSIONS = ['Automatic', 'Manual'];
const FUEL_TYPES    = ['Petrol', 'Diesel', 'Hybrid', 'Electric'];
const CAR_STATUSES  = ['available', 'maintenance', 'retired'];

const BOOKING_STATUSES = ['pending', 'confirmed', 'active', 'completed', 'cancelled'];

const BLOCKING_STATUSES = ['pending', 'confirmed', 'active'];

const PAYMENT_METHODS = [
    'card'          => 'Card',
    'cash'          => 'Cash',
    'bank_transfer' => 'Bank transfer',
];

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        try {
            $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $error) {
            http_response_code(500);
            exit('Database connection failed. Check config.php / DB_* environment variables.');
        }
    }

    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function placeholders(array $items): string
{
    $marks = [];
    foreach ($items as $item) {
        $marks[] = '?';
    }
    return implode(',', $marks);
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function money($amount): string
{
    return CURRENCY . number_format((float) $amount, 2);
}

function flash(?string $message = null, string $type = 'success')
{
    if ($message !== null) {
        $_SESSION['flash'][] = ['msg' => $message, 'type' => $type];
        return null;
    }

    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sentToken = (string) ($_POST['csrf'] ?? '');

    if (!hash_equals(csrf_token(), $sentToken)) {
        http_response_code(400);
        exit('Invalid form token. Please go back and try again.');
    }
}

function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $found = q(
                'SELECT id, name, email, phone, country, license_number, role FROM users WHERE id = ?',
                [$_SESSION['user_id']]
            )->fetch();
            if ($found) {
                $user = $found;
            }
        }
    }

    return $user;
}

function is_staff(): bool
{
    $user = current_user();
    return $user !== null && in_array($user['role'], ['staff', 'admin'], true);
}

function require_login(): array
{
    $user = current_user();

    if ($user === null) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? url();
        flash('Please sign in to continue.', 'info');
        redirect('login.php');
    }

    return $user;
}

function require_staff(): array
{
    $user = require_login();

    if (!is_staff()) {
        http_response_code(403);
        exit('Staff access only.');
    }

    return $user;
}

function require_admin(): array
{
    $user = require_staff();

    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Administrator access only.');
    }

    return $user;
}

function is_safe_local_path(string $path): bool
{
    return $path !== ''
        && $path[0] === '/'
        && !str_starts_with($path, '//');
}

function valid_date(string $date): bool
{
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

function rental_days(string $start, string $end): int
{
    $interval = (new DateTime($start))->diff(new DateTime($end));
    return (int) $interval->format('%r%a');
}

function car_is_free(int $carId, string $start, string $end, ?int $ignoreBookingId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM bookings
            WHERE car_id = ?
              AND status IN (' . placeholders(BLOCKING_STATUSES) . ')
              AND start_date < ?
              AND end_date > ?';
    $params = array_merge([$carId], BLOCKING_STATUSES, [$end, $start]);

    if ($ignoreBookingId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $ignoreBookingId;
    }

    $overlappingBookings = (int) q($sql, $params)->fetchColumn();
    return $overlappingBookings === 0;
}

function offices(): array
{
    static $list = null;

    if ($list === null) {
        $list = q('SELECT * FROM offices ORDER BY country, city')->fetchAll();
    }

    return $list;
}

function office_options(): array
{
    $options = [];
    foreach (offices() as $office) {
        $options[$office['id']] = $office['city'] . ' — ' . $office['name'];
    }
    return $options;
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function car_icon(string $category): string
{
    $icons = [
        'Economy'  => '🚗',
        'Compact'  => '🚙',
        'Sedan'    => '🚘',
        'SUV'      => '🚙',
        'Luxury'   => '🏎️',
        'Sports'   => '🏎️',
        'Van'      => '🚐',
        'Electric' => '⚡',
    ];
    return $icons[$category] ?? '🚗';
}

function select_options(array $options, $selected, bool $useKeys = false): string
{
    $html = '';

    foreach ($options as $key => $label) {
        $value = $useKeys ? $key : $label;
        $isSelected = ((string) $value === (string) $selected) ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $isSelected . '>' . e($label) . '</option>';
    }

    return $html;
}
