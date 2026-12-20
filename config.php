<?php

function env(string $key, $default = null)
{
    $value = getenv($key);

    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
}

define('APP_NAME', env('APP_NAME', 'AutoCarsSales'));
define('CURRENCY', env('CURRENCY', '$'));

define('ONE_WAY_FEE', (float) env('ONE_WAY_FEE', 75));

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'autocarssales'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

define('DB_DSN', env('DB_DSN', sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    DB_HOST, DB_PORT, DB_NAME
)));

if (env('BASE_URL') !== null) {
    define('BASE_URL', rtrim(env('BASE_URL'), '/'));
} else {
    $webRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($webRoot === false) {
        $webRoot = '';
    }
    $webRoot   = str_replace('\\', '/', $webRoot);
    $appFolder = str_replace('\\', '/', __DIR__);

    $appIsInsideWebRoot = $webRoot !== '' && strpos($appFolder, $webRoot) === 0;

    define('BASE_URL', $appIsInsideWebRoot
        ? rtrim(substr($appFolder, strlen($webRoot)), '/')
        : '');
}
