    <?php
    require_once __DIR__ . '/../controller/config.php';
    require_once __DIR__ . '/../model/Usuario.php';
    $conn = get_db_connection();
    $usuario = new Usuario($conn);
    if (is_logged_in()) {
        redirect(BASE_URL . '/index.php');
    }
    $error_message = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
            $error_message = 'Erro de segurança. Tente novamente.';
            log_activity(null, 'CSRF Token Mismatch on Login', false, $_SERVER['REMOTE_ADDR']);
        } else {
            $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $remember_me = isset($_POST['remember_me']);
            if (!$email || !$password) {
                $error_message = 'Por favor, preencha todos os campos.';
            } else {
                if (is_ip_locked($_SERVER['REMOTE_ADDR'])) {
                    $error_message = 'Muitas tentativas de login. Tente novamente em alguns minutos.';
                    log_activity(null, 'Login attempt from locked IP', false, $_SERVER['REMOTE_ADDR']);
                } else {


                    $user = $usuario->buscarPorEmail($email);



                    if ($user && password_verify($password, $user['senha'])) {
                        if (!$user['ativo']) {
                            $error_message = 'Sua conta está inativa. Entre em contato com o administrador.';
                            log_activity(
                                $user['id'],
                                'Login attempt - Inactive account',
                                false,
                                $_SERVER['REMOTE_ADDR']
                            );

                        } else {
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['nome'];
                            $_SESSION['user_email'] = $user['email'];
                                                        // Regenerar ID da sessão para prevenir Session Fixation
                            session_regenerate_id(true);
                            
                            // Atualizar último login
                            $usuario->atualizaUltimoLogin($user['id']);

                            log_activity($user['id'], 'Login successful', true, $_SERVER['REMOTE_ADDR']);
                            redirect(BASE_URL . '/index.php');
                        }
                    } else {
                        record_failed_login_attempt($email, $_SERVER['REMOTE_ADDR']);
                        $error_message = 'E-mail ou senha inválidos.';
                        log_activity(null, 'Login attempt - Invalid credentials', false, $_SERVER['REMOTE_ADDR']);
                    }
                }
            }
        }
    }
    ?>