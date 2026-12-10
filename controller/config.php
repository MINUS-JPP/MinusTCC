<?php

// Configurações do Banco de Dados
define('DB_HOST', getenv('MINUS_DB_HOST') ?: 'localhost');
define('DB_USER', getenv('MINUS_DB_USER') ?: 'root');
define('DB_PASS', getenv('MINUS_DB_PASS') ?: '');
define('DB_NAME', getenv('MINUS_DB_NAME') ?: 'minus');
// Configurações de E-mail (PHPMailer)
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_USERNAME', 'minusteste2@gmail.com'); // Seu e-mail Gmail
define('MAIL_PASSWORD', getenv('notb kgkk uhvc fvzz') ?: ''); // Sua senha de aplicativo do Gmail
define('MAIL_PORT', 587);
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_FROM_EMAIL', 'minusteste2@gmail.com');
define('MAIL_FROM_NAME', 'Sistema de Autenticação');
// Configurações de Segurança
define('SESSION_LIFETIME', 3600); // Tempo de vida da sessão em segundos (1 hora)
define('MAX_LOGIN_ATTEMPTS', 5); // Máximo de tentativas de login
define('LOGIN_ATTEMPT_LOCKOUT_TIME', 300); // Tempo de bloqueio após tentativas falhas (5 minutos)
define('PASSWORD_RESET_TOKEN_EXPIRATION', 3600); // Expiração do token de recuperação de senha (1 hora)
// Caminhos
define('BASE_URL', 'http://localhost/MinusTCC'); // URL base do projeto
// Ativar/Desativar modo de depuração (para desenvolvimento)
define('DEBUG_MODE', getenv('MINUS_DEBUG') === '1');
if (DEBUG_MODE) {
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
}
// Iniciar sessão (se ainda não estiver iniciada)
if (session_status() == PHP_SESSION_NONE) {
session_start();
}
// Incluir funções de ajuda e classes (serão criadas posteriormente)
require_once __DIR__ . '/../controller/includes/db.php';
require_once __DIR__ . '/../controller/includes/functions.php';
require_once __DIR__ . '/../vendor/autoload.php'; // Autoload do Composer
// CSRF Token (para formulários)
if (empty($_SESSION['csrf_token'])) {
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function generateCsrfToken() {
return $_SESSION['csrf_token'];
}
function validateCsrfToken($token) {
if (!isset($_SESSION['csrf_token']) || !isset($token) || $_SESSION['csrf_token'] !== $token) {
// Logar tentativa de CSRF
log_activity(null, 'CSRF Attack Attempt', false, $_SERVER['REMOTE_ADDR']);
return false;
}
return true;
}
?>