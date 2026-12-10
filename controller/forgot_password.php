<?php
require_once __DIR__ . '/./config.php';
require_once __DIR__ . '/../model/Usuario.php';
require_once __DIR__ . '/../model/TokenRecuperacao.php';
$conn = get_db_connection();
$usuario = new Usuario($conn);
$tokenRecuperacao = new TokenRecuperacao($conn);
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken(($_POST['csrf_token'] ?? null))) {
        $message = 'Erro de segurança. Tente novamente.';
        log_activity(null, 'CSRF Token Mismatch on Forgot Password', false, $_SERVER['REMOTE_ADDR']);
    } else {
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        if (!$email) {
            $message = 'Por favor, insira um e-mail válido.';
        } else {
           $user = $usuario->buscarEmailAtivo($email);
            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expiration = date('Y-m-d H:i:s', time() + PASSWORD_RESET_TOKEN_EXPIRATION);
                $tokenCriado = $tokenRecuperacao->criarToken($user['id'], $token, $expiration);
                $reset_link = rtrim(BASE_URL, '/') . '/view/reset_password.php?token=' . rawurlencode($token);
                $subject = 'Recuperação de Senha - Sistema de Autenticação';
                $body = "Olá {$user['nome']},<br><br>Você solicitou a recuperação de senha para sua conta no
Sistema de Autenticação.<br>Clique no link abaixo para redefinir sua senha:<br><br><a href=\"{$reset_link}
\">Redefinir Senha</a><br><br>Este link expirará em 1 hora.<br><br>Se você não solicitou esta recuperação, por
favor, ignore este e-mail.<br><br>Atenciosamente,<br>Equipe do Sistema";
                if (send_email($email, $user['nome'], $subject, $body)) {
                    $message = 'Um link de recuperação de senha foi enviado para o seu e-mail.';
                    log_activity($user['id'], 'Password reset link sent', true, $_SERVER['REMOTE_ADDR']);
                } else {
                    $message = 'Erro ao enviar e-mail de recuperação. Tente novamente mais tarde.';
                    log_activity(
                        $user['id'],
                        'Failed to send password reset email',
                        false,
                        $_SERVER['REMOTE_ADDR']
                    );
                }
            } else {
                $message = 'Se o e-mail estiver cadastrado, um link de recuperação será enviado.'; // Mensagem genérica por segurança
            }
        }
    }
}
