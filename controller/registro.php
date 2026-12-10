<?php
require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/Usuario.php';

use Src\Validator; //Validador de CPF

$conn = get_db_connection();
$usuario = new Usuario($conn);
if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}
$error_message = '';
$success_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken(($_POST['csrf_token'] ?? null))) {
        $error_message = 'Erro de segurança. Tente novamente.';
        log_activity(null, 'CSRF Token Mismatch on Registration', false, $_SERVER['REMOTE_ADDR']);
    } else {
        $nome = filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $cpf = filter_input(INPUT_POST, 'cpf', FILTER_CALLBACK, [
            'options' => function ($value) {
                return preg_replace('/[^0-9]/', '', $value);
            }
        ]);
        $telefone = filter_input(INPUT_POST, 'telefone', FILTER_CALLBACK, [
            'options' => function ($value) {
                // Remove tudo o que não for número (parênteses, espaços, hífens)
                return preg_replace('/[^0-9]/', '', $value);
            }
        ]);
        $senha = $_POST['senha'];
        $confirmar_senha = $_POST['confirmar_senha'];
        if (!$nome || !$email || !$senha || !$confirmar_senha) {
            $error_message = 'Por favor, preencha todos os campos.';
        } 
        elseif (!Validator::validate($cpf)) { //Biblioteca para verificação de cpf 
            $error_message = 'CPF inválido.';
        } 
        elseif (!preg_match('/^\d{10,11}$/', $telefone)) { //Garante que o usuario não vai digitar menos caracteres que o exigido
            $error_message = 'Telefone inválido.';
        }
        elseif (!is_strong_password($senha)) { //senha forte
            $error_message = 'A senha deve ter no mínimo 8 caracteres, incluindo letras maiúsculas, minúsculas, números e caracteres especiais.';
        } 
        elseif ($senha !== $confirmar_senha) { //confirmar senha correta
            $error_message = 'As senhas não coincidem.';
        } 
        else {
          
            if ($usuario->emailExiste($email)) {  //chamando a função para veriicar se o email está cadastrado no banco
                $error_message = 'Este e-mail já está cadastrado.';
            } elseif ($usuario->cpfExiste($cpf)) {
                $error_message = 'Este CPF já está cadastrado.';
            } else {
                $hashed_password = password_hash($senha, PASSWORD_DEFAULT); //criptografia hash para a senha
                $dadosUsu = $usuario->registraUsu($nome, $email, $cpf, $telefone, $hashed_password); //Verfica se o usuário foi cadastrado ou não

                if ($dadosUsu !== false) {
                    log_activity($dadosUsu, 'User registered', true, $_SERVER['REMOTE_ADDR']);

                    // Enviar e-mail de confirmação (exemplo simples)
                    $subject = 'Confirmação de Cadastro';
                    $body = "Olá $nome,<br><br>Seu cadastro no Sistema de Autenticação foi realizado com sucesso. Você já pode fazer login.<br><br>Atenciosamente,<br>Equipe do Sistema";
                    send_email($email, $nome, $subject, $body);
                    redirect(BASE_URL . '/./view/login.php?registered=true');
                } else {
                    $error_message = 'Erro ao cadastrar usuário. Tente novamente.';
                    log_activity(null, 'User registration failed', false, $_SERVER['REMOTE_ADDR']);
                }
            }
        }
    }
}
