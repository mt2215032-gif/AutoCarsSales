<?php
/**
 * AutoCarsSales configuration.
 * Every value can be overridden with an environment variable of the same name.
 */

function env(string $key, $default = null) {
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

define('APP_NAME', env('APP_NAME', 'AutoCarsSales'));
define('CURRENCY', env('CURRENCY', '$'));

// One-way fee charged when the return office differs from the pickup office.
define('ONE_WAY_FEE', (float) env('ONE_WAY_FEE', 75));

// Database (MySQL). DB_DSN overrides the host/name pair entirely.
define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'autocarssales'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_DSN',  env('DB_DSN', sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME)));

// URL path the app is served under ('' at the web root, '/AutoCarsSales' in a subfolder).
// Detected automatically when not set.
if (env('BASE_URL') !== null) {
    define('BASE_URL', rtrim(env('BASE_URL'), '/'));
} else {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appDir  = str_replace('\\', '/', __DIR__);
    $docRoot = str_replace('\\', '/', $docRoot);
    define('BASE_URL', ($docRoot !== '' && strpos($appDir, $docRoot) === 0)
        ? rtrim(substr($appDir, strlen($docRoot)), '/')
        : '');
}
