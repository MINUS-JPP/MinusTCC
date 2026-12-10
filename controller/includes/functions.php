<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../config.php';
// Função para registrar atividades no log de auditoria
function log_activity($usuario_id, $acao, $sucesso, $ip = null)
{
    $conn = get_db_connection();
    $ip = $ip ?? $_SERVER['REMOTE_ADDR'];
    $stmt = $conn->prepare("INSERT INTO logs_acesso (usuario_id, ip, acao, sucesso) VALUES (?, ?, ?, ?)");
    $stmt->execute([$usuario_id, $ip, $acao, $sucesso]);
}
// Função para enviar e-mails
function send_email($to_email, $to_name, $subject, $body)
{
    $mail = new PHPMailer(true);
    try {
        // Configurações do Servidor
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = MAIL_PORT;
        // Remetente
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        // Conteúdo
        $mail->isHTML(true);
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Encoding = PHPMailer::ENCODING_BASE64;
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->AltBody = strip_tags($body);
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Logar erro de e-mail
        error_log("Erro ao enviar e-mail para $to_email: {$mail->ErrorInfo}");
        return false;
    }
}
// Função para verificar se o usuário está logado
function is_logged_in()
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }

    $conn = get_db_connection();

    $stmt = $conn->prepare("
        SELECT id
        FROM usuario
        WHERE id = ?
        AND ativo = TRUE
        LIMIT 1
    ");

    $stmt->execute([$_SESSION['user_id']]);

    $usuario = $stmt->fetch();

    if (!$usuario) {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        return false;
    }

    return true;
}
// Função para obter o ID do usuário logado
function get_current_user_id()
{
    return $_SESSION['user_id'] ?? null;
}
// Função para redirecionar
function redirect($url)
{
    header("Location: " . $url);
    exit();
}
// Função para exibir mensagens flash
function set_flash_message($message, $type = 'success')
{
    $_SESSION['flash_message'] = ['message' => $message, 'type' => $type];
}
function get_flash_message()
{
    if (!isset($_SESSION['flash_message'])) {
        return '';
    }

    $flash = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);

    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $type = is_array($flash) ? ($flash['type'] ?? 'info') : 'info';
    if (!in_array($type, $allowedTypes, true)) {
        $type = 'info';
    }

    $message = is_array($flash) ? ($flash['message'] ?? '') : '';
    $safeMessage = htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8');
    return '<div class="alert alert-' . $type . '">' . $safeMessage . '</div>';
}
// Função para validar a força da senha
function is_strong_password($password)
{
    // Mínimo de 8 caracteres, pelo menos uma letra maiúscula, uma minúscula, um número e um caractere especial
    return preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^\da-zA-Z]).{8,}$/", $password);
}
// Função para registrar tentativas de login falhas
function record_failed_login_attempt($email, $ip)
{
    $conn = get_db_connection();
    $stmt = $conn->prepare("INSERT INTO tentativas_login (email, ip, data_hora) VALUES (?, ?, NOW())");
    $stmt->execute([$email, $ip]);
}
// Função para verificar se o IP está bloqueado por muitas tentativas de login
function is_ip_locked($ip)
{
    $conn = get_db_connection();
    $stmt = $conn->prepare("SELECT COUNT(*) FROM tentativas_login WHERE ip = ? AND data_hora > NOW() -
INTERVAL ? SECOND");
    $stmt->execute([$ip, LOGIN_ATTEMPT_LOCKOUT_TIME]);
    $count = $stmt->fetchColumn();
    return $count >= MAX_LOGIN_ATTEMPTS;
}
// Função para limpar tentativas de login antigas
function clear_old_login_attempts()
{
    $conn = get_db_connection();
    $stmt = $conn->prepare("DELETE FROM tentativas_login WHERE data_hora < NOW() - INTERVAL ? SECOND");
    $stmt->execute([LOGIN_ATTEMPT_LOCKOUT_TIME]);
}
// Chamar a função de limpeza periodicamente (pode ser via cron job ou no início de cada requisição)
clear_old_login_attempts();
