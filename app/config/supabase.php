<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use Dotenv\Dotenv;

try {
    $dotenv = Dotenv::createImmutable(dirname(__DIR__, 2));
    $dotenv->load();

    $host     = $_ENV['DB_HOST'];
    $port     = $_ENV['DB_PORT'] ?? '5432';
    $dbname   = $_ENV['DB_NAME'] ?? 'postgres';
    $user     = $_ENV['DB_USER'] ?? 'postgres';
    $password = $_ENV['DB_PASS'];

    $dsn = "pgsql:host={$host};port={$port};dbname={$dbname};";

    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, 
    ]);

} catch (PDOException $e) {
    die("Erro na conexão com a base de dados: " . $e->getMessage());
} catch (Exception $e) {
    die("Erro ao carregar o ficheiro de configuração (.env): " . $e->getMessage());
}