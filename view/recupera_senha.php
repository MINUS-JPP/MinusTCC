<?php
require_once __DIR__ . '/../controller/forgot_password.php';

// O controller existente processa o POST e define a mensagem de resposta.
$mensagemRecuperacao = trim((string) ($message ?? ''));
$emailDigitado = trim((string) ($_POST['email'] ?? ''));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minus - Recuperar Senha</title>

    <!-- Mesma fonte e mesmo CSS da tela de login. -->
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssLogin.css">

    <!-- Estilo adicional apenas para a mensagem retornada pelo controller. -->
    <style>
        .login-box .mensagem-recuperacao {
            padding: 12px 14px;
            margin-bottom: 18px;
            border: 1px solid #c8dfbf;
            border-radius: 7px;
            background: #f0f7ec;
            color: #123f29;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            line-height: 1.5;
            text-align: left;
            overflow-wrap: anywhere;
        }
    </style>
</head>
<body>
    <div class="login-container">

        <!-- Curva branca e faixa verde copiadas da tela de login. -->
        <svg viewBox="0 0 1038 586" preserveAspectRatio="none" class="svg-curva" aria-hidden="true">
            <defs>
                <linearGradient id="gradSwoosh" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#4E881E"/>
                    <stop offset="100%" stop-color="#77BB30"/>
                </linearGradient>
            </defs>
            <path fill="#ffffff" d="M 460,0 C 480,65 505,125 515,190 C 528,275 510,355 485,430 C 465,490 438,545 410,586 L 1038,586 L 1038,0 Z" />
            <path fill="url(#gradSwoosh)" d="M 460,0 C 480,65 505,125 515,190 C 528,275 510,355 485,430 C 465,490 438,545 410,586 L 458,586 C 480,535 495,480 503,430 C 520,350 528,270 528,190 C 528,120 545,60 560,0 Z" />
        </svg>

        <!-- Lado esquerdo idêntico ao login. -->
        <div class="lado-esquerdo">
            <img src="<?php echo BASE_URL; ?>/public/img/MinusHorizontal.png" class="logo" alt="Minus">
            <h1>
                Gestão inteligente<br>para sua fazenda.
            </h1>
        </div>

        <!-- Só a área do formulário mudou. -->
        <div class="lado-direito">
            <div class="login-box">
                <h2>Esqueceu sua senha?</h2>
                <p class="subtitulo">
                    Informe seu e-mail cadastrado para receber um link de recuperação.
                </p>

                <?php if ($mensagemRecuperacao !== ''): ?>
                    <div class="mensagem-recuperacao" role="status">
                        <?php echo htmlspecialchars($mensagemRecuperacao, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endif; ?>

                <form action="recupera_senha.php" method="POST">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="form-group">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="E-mail"
                            autocomplete="email"
                            maxlength="100"
                            value="<?php echo htmlspecialchars($emailDigitado, ENT_QUOTES, 'UTF-8'); ?>"
                            aria-label="E-mail cadastrado"
                            required>
                    </div>

                    <button type="submit">Enviar link de recuperação</button>
                </form>

                <div class="ou">
                    <span></span>
                    <p>ou</p>
                    <span></span>
                </div>

                <a href="<?php echo BASE_URL; ?>/view/login.php" class="criar-conta">
                    Voltar para o login
                </a>
            </div>
        </div>
    </div>
</body>
</html>
