<?php
require_once __DIR__ . '/../controller/registro.php';
?>

<?php
$dados = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];

$nome = htmlspecialchars($dados['nome'] ?? '', ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($dados['email'] ?? '', ENT_QUOTES, 'UTF-8');
$cpf = htmlspecialchars($dados['cpf'] ?? '', ENT_QUOTES, 'UTF-8');
$telefone = htmlspecialchars($dados['telefone'] ?? '', ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minus - Cadastro</title>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssLogin.css">
        <script src="<?php echo BASE_URL; ?>/./public/js/scripts.js"></script>
    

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
                Gestão inteligente<br>
                para sua fazenda.
            </h1>
        </div>



        <div class="lado-direito">

            <div class="login-box">

                <h2>Cadastre-se</h2>
                
                <p class="subtitulo"> Preencha os dados para criar sua conta</p>


                <?php echo get_flash_message(); ?>
                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>

                <?php endif; ?>



                <form action="cadastro.php" method="POST">

                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                    <div class="form-group">
                        <input type="text" id="nome" name="nome"
       placeholder="Nome" value="<?php echo $nome; ?>" required>
                    </div>


                    <div class="form-group">
                        <input type="email" id="email" name="email"
       placeholder="E-mail" value="<?php echo $email; ?>" required>
                    </div>


                    <div class="form-group">
                        <input type="text" id="cpf" name="cpf"
       placeholder="CPF" maxlength="14"
       value="<?php echo $cpf; ?>" required>
                    </div>


                    <div class="form-group">
                       <input type="text" id="telefone" name="telefone"
       placeholder="Telefone" maxlength="15"
       value="<?php echo $telefone; ?>" required>
                    </div>


<div class="form-group">
    <div class="campo-senha">
        <input
            type="password"
            id="senha"
            name="senha"
            placeholder="Senha"
            required
        >

        <button
            type="button"
            class="btn-mostrar-senha"
            onclick="alternarSenha('senha', this)"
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




<div class="form-group">
    <div class="campo-senha">
        <input
            type="password"
            id="confirmar_senha"
            name="confirmar_senha"
            placeholder="Confirmar senha"
            required
        >

        <button
            type="button"
            class="btn-mostrar-senha"
            onclick="alternarSenha('confirmar_senha', this)"
            aria-label="Mostrar senha"
        >
            <svg xmlns="http://www.w3.org/2000/svg"
                 width="20" height="20"
                 viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="2"
                 stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        </button>
    </div>
</div>

                    <button type="submit">Cadastrar</button>

                </form>


                <div class="ou">
                    <span></span>
                    <p>ou</p> <span></span>
                </div>

                <p ><a href="<?php echo BASE_URL; ?>/./view/login.php" class="criar-conta">Faça Login </a>
                  
                </p>

            </div>
        </div>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const inputCpf = document.getElementById('cpf');

            const inputTelefone = document.getElementById('telefone');


            // MÁSCARA CPF

            if (inputCpf) {

                inputCpf.addEventListener('input', function(e) {

                    let value = e.target.value.replace(/\D/g, '');

                    if (value.length > 11) {

                        value = value.slice(0, 11);

                    }

                    if (value.length > 9) {

                        value = value.replace(
                            /^(\d{3})(\d{3})(\d{3})(\d{2}).*/,
                            '$1.$2.$3-$4'
                        );

                    } else if (value.length > 6) {

                        value = value.replace(
                            /^(\d{3})(\d{3})(\d{0,3}).*/,
                            '$1.$2.$3'
                        );

                    } else if (value.length > 3) {

                        value = value.replace(
                            /^(\d{3})(\d{0,3}).*/,
                            '$1.$2'
                        );

                    }

                    e.target.value = value;

                });

            }


            // MÁSCARA TELEFONE
            if (inputTelefone) {
                inputTelefone.addEventListener('input', function(e) {
                    let value = e.target.value.replace(/\D/g, '');
                    if (value.length > 11) {
                        value = value.slice(0, 11);
                    }
                    if (value.length > 10) {
                        value = value.replace(
                            /^(\d{2})(\d{5})(\d{4}).*/,
                            '($1) $2-$3'
                        );

                    } else if (value.length > 6) {
                        value = value.replace(
                            /^(\d{2})(\d{4})(\d{0,4}).*/,
                            '($1) $2-$3'
                        );
                    } else if (value.length > 2) {
                        value = value.replace(
                            /^(\d{2})(\d{0,5}).*/,
                            '($1) $2'
                        );
                    } else if (value.length > 0) {
                        value = value.replace(
                            /^(\d)/,
                            '($1'
                        );
                    }
                    e.target.value = value;
                });
            }
        });
    </script>
</body>

</html>