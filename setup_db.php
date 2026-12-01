<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$host = (string) config('database.connections.mysql.host', '127.0.0.1');
$port = (string) config('database.connections.mysql.port', '3306');
$dbName = (string) config('database.connections.mysql.database', '');
$username = (string) config('database.connections.mysql.username', '');
$password = (string) config('database.connections.mysql.password', '');

if ($dbName === '' || $username === '') {
    echo "ERROR: DB_DATABASE and DB_USERNAME must be configured in .env.\n";
    exit(1);
}

try {
    $pdo = new PDO("mysql:host={$host};port={$port}", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    echo "SUCCESS: Database `{$dbName}` is ready.\n";
} catch (PDOException $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
