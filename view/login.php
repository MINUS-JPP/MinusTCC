<?php
require_once __DIR__ . '/../controller/validaLogin.php';
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minus - Login</title>
     <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssLogin.css">
    <script src="<?php echo BASE_URL; ?>/./public/js/scripts.js"></script>
</body>

</head>

<body>

    <div class="login-container">

        <svg viewBox="0 0 1038 586" preserveAspectRatio="none" class="svg-curva">
            <defs>
                <linearGradient id="gradSwoosh" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#4E881E"/>
                    <stop offset="100%" stop-color="#77BB30"/>
                </linearGradient>
            </defs>

            <path fill="#ffffff" d="M 460,0 C 480,65 505,125 515,190 C 528,275 510,355 485,430 C 465,490 438,545 410,586 L 1038,586 L 1038,0 Z" />
            <path fill="url(#gradSwoosh)" d="M 460,0 C 480,65 505,125 515,190 C 528,275 510,355 485,430 C 465,490 438,545 410,586 L 458,586 C 480,535 495,480 503,430 C 520,350 528,270 528,190 C 528,120 545,60 560,0 Z" />
        </svg>

        <div class="lado-esquerdo">
            <img src="<?php echo BASE_URL; ?>/./public/img/MinusHorizontal.png" class="logo" alt="Minus">

            <h1>
                Gestão inteligente<br>para sua fazenda.
            </h1>
        </div>

        <div class="lado-direito">
            <div class="login-box">

                <h2>Bem-vindo de volta</h2>
                <p class="subtitulo">
                    Acesse sua conta para continuar
                </p>

                <?php echo get_flash_message(); ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">

                    <div class="form-group">
                        <input type="email" id="email" name="email" placeholder="E-mail" required>
                    </div>

                    

<div class="form-group">
    <div class="campo-senha">
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Senha"
            required
        >

        <button
            type="button"
            class="btn-mostrar-senha"
            onclick="alternarSenha('password', this)"
            aria-label="Mostrar senha"
        >
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="20" height="20"
                 viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        </button>
    </div>
</div>


                    <div class="opcoes">

                        <a href="<?php echo BASE_URL; ?>/./view/recupera_senha.php">
                            Esqueci a senha
                        </a>
                    </div>

                    <button type="submit"> Entrar na conta </button>
                </form>

                <div class="ou">
                    <span></span>
                    <p>ou</p> 
                    <span></span>
                </div>

                <a href="<?php echo BASE_URL; ?>/./view/cadastro.php" class="criar-conta"> Criar conta nova </a>

            </div>
        </div>

    </div>


</body>


</body>


</html>