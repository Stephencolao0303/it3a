
<?php
session_start();

require_once __DIR__ . '/../functions/activity.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/redirect.php';
require_once __DIR__ . '/../functions/sessions.php';
require_once __DIR__ . '/../functions/csrf.php';
require_once __DIR__ . '/../functions/csv.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../functions/betting.php';
require_once __DIR__ . '/../functions/flash.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

// Base URL
define('BASE_URL', 'http://localhost/it3a-main');

// Database configuration
if (
    empty($_ENV['DB_HOST']) ||
    empty($_ENV['DB_NAME']) ||
    empty($_ENV['DB_USER'])
) {
    die('Configuration Error: Please check your .env file.');
}

define('DB_HOST', $_ENV['DB_HOST']);
define('DB_NAME', $_ENV['DB_NAME']);
define('DB_USER', $_ENV['DB_USER']);
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

// Google OAuth configuration
define('GOOGLE_CLIENT_ID', $_ENV['GOOGLE_CLIENT_ID'] ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');

define(
    'GOOGLE_REDIRECT_URI',
    $_ENV['GOOGLE_REDIRECT_URI'] ?? BASE_URL . 'http://localhost/it3a-main/auth/google-callback.php'
);

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}
