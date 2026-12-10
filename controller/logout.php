<?php
// ATENÇÃO: Remova ou comente as 3 linhas abaixo quando for para produção!
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 1. Carrega as configurações globais
require_once __DIR__ . '/./config.php';

// Garante que a sessão está ativa antes de limpá-la (evita warnings)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Limpa todas as variáveis de sessão
$_SESSION = array();

// 3. Apaga o cookie de sessão
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. Destrói a sessão no servidor
session_destroy();

// 5. Redireciona o usuário (com fallback caso a BASE_URL falhe)
$redirect_url = (defined('BASE_URL')) ? BASE_URL . "/./view/login.php" : "login.php";

header("Location: " . $redirect_url);
exit;
?>