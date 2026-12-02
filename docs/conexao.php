<?php
// Os dados de acesso ficam no config.php, que não vai para o GitHub
if (!file_exists(__DIR__ . "/config.php")) {
    die("Falta o arquivo config.php. Copie o config.exemplo.php, renomeie para config.php e preencha a senha do seu MySQL.");
}
require __DIR__ . "/config.php";   // define $host, $banco, $usuario e $senha

try {
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $usuario, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erro na conexão: " . $e->getMessage());
}