<?php
require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/Usuario.php';
require_once __DIR__ . '/../model/TokenRecuperacao.php';

$conn = get_db_connection();

$usuario = new Usuario($conn);
$tokenRecuperacao = new TokenRecuperacao($conn);
$message = '';
$reset_token = null;
$token = $_GET['token'] ?? '';
if (empty($token)) {
    $message = 'Token de recuperação inválido ou ausente.';
} else {
    $reset_token = $tokenRecuperacao->buscarTokenValido($token);
    if (!$reset_token) {
        $message = 'Token de recuperação inválido, expirado ou já utilizado.';
    } else {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!validateCsrfToken(($_POST['csrf_token'] ?? null))) {
                $message = 'Erro de segurança. Tente novamente.';
                log_activity(null, 'CSRF Token Mismatch on Password Reset', false, $_SERVER['REMOTE_ADDR']);
            } else {
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                if (!is_strong_password($new_password)) {
                    $message = 'A nova senha deve ter no mínimo 8 caracteres, incluindo letras maiúsculas,
minúsculas, números e caracteres especiais.';
                } elseif ($new_password !== $confirm_password) {
                    $message = 'As senhas não coincidem.';
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    try {
                        $conn->beginTransaction(); // Atualizar senha do usuário
                        if (!$usuario->atualizarSenha(
                            $reset_token['usuario_id'],
                            $hashed_password
                        )) {
                            throw new Exception('Não foi possível atualizar a senha.');
                        }
                        // Invalidar o token
                        $tokenRecuperacao->marcarComoUsado($reset_token['id']);
                        $conn->commit();
                        $message = 'Sua senha foi redefinida com sucesso. Você já pode fazer login.';
                        log_activity(
                            $reset_token['usuario_id'],
                            'Password reset successful',
                            true,
                            $_SERVER['REMOTE_ADDR']
                        );
                        redirect(BASE_URL . '/view/login.php?reset=success');
                    } catch (PDOException $e) {
                        $conn->rollBack();
                        $message = 'Erro ao redefinir a senha. Tente novamente.';
                        error_log('Password reset failed: ' . $e->getMessage());
                        log_activity(
                            $reset_token['usuario_id'],
                            'Password reset failed',
                            false,
                            $_SERVER['REMOTE_ADDR']
                        );
                    }
                }
            }
        }
    }
}
