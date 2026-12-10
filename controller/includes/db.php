<?php
require_once __DIR__ . "/../config.php";
function get_db_connection() {
try {
$conn = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
return $conn;
} catch (PDOException $e) {
// Em um ambiente de produção, você logaria o erro e mostraria uma mensagem genérica.
// Para fins didáticos, exibimos o erro.
die("Erro de Conexão com o Banco de Dados: " . $e->getMessage());
}
}
?>