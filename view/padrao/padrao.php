<?php
require_once __DIR__ . '/../../controller/config.php';


if (session_status() === PHP_SESSION_NONE) {
        session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/view/login.php');
        exit;
}

$conn = get_db_connection();

$stmt = $conn->prepare("
    SELECT nome, email, cpf, telefone, foto 
    FROM usuario 
    WHERE id = ?
");

$stmt->execute([get_current_user_id()]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);


?>



<?php
require_once __DIR__ . '/../../controller/includes/perfil_foto.php';
$fotoPerfilUrl = minusFotoPerfilUrl($user['foto'] ?? null);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Minus - Agronegócio & Pecuária</title>
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssInicio.css">
         <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=home" />
</head>

<body>

        <!-- basico das paginas -->

        <!-- aside representa aonde inicia e onde termin a barra lateral -->

        <aside class="NavBarLateral">
                <div>
                        <div class="logo">
                                <img src="/./public/img/MinusHorizontal.png" alt="teste">
                        </div>

                        <ul class="NavBarLateral-menu">
                                
                                <li class="active"><a href="<?php echo BASE_URL; ?>/index.php">Início <span class="material-symbols-outlined">home</span></a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/animais.php">Animais</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/padrao.php">Ordenha</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/reproducao.php">Reprodução</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/consultas.php">Consultas</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/producao.php">Produção</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/animais.php">Relatórios</a></li>

                                <li><a href="<?php echo BASE_URL; ?>/./controller/logout.php" style="color: #ffcccc;">Sair</a></li>
                        </ul>

                </div>
        </aside>

        <div class="main-content">
                <header class="header">
                        <div class="user-profile" onclick="abrirModalPerfil()" style="cursor: pointer;">
                                <div class="user-avatar">
    <?php if ($fotoPerfilUrl !== ''): ?>
        <img class="foto-perfil-navbar"
             src="<?php echo htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8'); ?>"
             alt="Foto de perfil">
    <?php else: ?>
        <span class="avatar-sem-foto"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
    <?php endif; ?>
</div>
<div class="user-info">
                                        <div class="user-name">
                                                <?php echo htmlspecialchars($user['nome']); ?>
                                        </div>
                                </div>
                        </div>
                </header>
                



                <!--  MODAIS  -->
                  







                <!-- Modal Perfil -->
                <div id="modalPerfil" class="modal-overlay">

                        <div class="modal-container modal-perfil">
                                <div class="modal-header">
                                        <div>
                                                <h3>Informações pessoais</h3>
                                                <p class="modal-subtitle">Atualize seus dados cadastrados no sistema.</p>
                                        </div>
                                        <button type="button" class="modal-close" onclick="fecharModalPerfil()">&times;</button>
                                </div>

                                <form action="atualizar_perfil.php" method="POST" enctype="multipart/form-data">
                                        <div class="modal-body modal-perfil-body">

                                                <!-- Coluna Esquerda: Foto de Perfil -->
                                                <div class="profile-avatar-section">
                                                        <div class="profile-avatar-wrapper">
    <span id="avatarIcon" class="avatar-sem-foto" <?php echo $fotoPerfilUrl !== '' ? 'style="display:none"' : ''; ?>>
        <?php echo htmlspecialchars(mb_strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
    </span>
    <img id="previewAvatar" class="foto-perfil-modal"
         src="<?php echo htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8'); ?>"
         alt="Foto de perfil"
         style="display:<?php echo $fotoPerfilUrl !== '' ? 'block' : 'none'; ?>;">
</div>
                                                        <label for="fotoInput" class="btn-mudar-foto">Mudar foto</label>
                                                        <input type="file" id="fotoInput" name="foto" accept="image/*" style="display: none;" onchange="previewFoto(event)">
                                                </div>

                                                <!-- Linha Divisória -->
                                                <div class="divisoria"></div>

                                                <!-- Coluna Direita: Formulário de Dados -->
                                                <div class="profile-form-grid">
                                                        <div class="form-group">
                                                                <label for="nome">Nome completo</label>
                                                                <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($user['nome']); ?>" required>
                                                        </div>

                                                        <div class="form-group">
                                                                <label for="email">E-mail</label>
                                                                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                        </div>

                                                        <div class="form-group">
                                                                <label for="cpf">CPF</label>
                                                                <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" value="<?php echo htmlspecialchars($user['cpf'] ?? ''); ?>">
                                                        </div>

                                                        <div class="form-group">
                                                                <label for="telefone">Telefone</label>
                                                                <input type="text" id="telefone" name="telefone" placeholder="(00) 00000-0000" value="<?php echo htmlspecialchars($user['telefone'] ?? ''); ?>">
                                                        </div>

                                                        <div class="form-group">
                                                                <label for="senha">Senha</label>
                                                                <div class="input-with-button">
                                                                        <input type="password" id="senha" name="senha" value="********" readonly>
                                                                        <button type="button" class="btn-inline-alterar" onclick="habilitarTrocaSenha()">Alterar</button>
                                                                </div>
                                                        </div>

                                                </div>

                                        </div>

                                        <div class="modal-footer">
                                                <button type="submit" class="btn-salvar">Salvar alterações</button>
                                                <button type="button" class="btn-finaliza-session" onclick="location.href='/MinusTCC/controller/logout.php'">Finalizar Sessão</button>

                                                <button type="button" class="btn-cancelar" onclick="fecharModalPerfil()">Voltar</button>

                                        </div>
                                </form>




                        </div>
                </div>

















                <!-- SCRIPTS-->

                <script>
                        function abrirModalPerfil() {
                                document.getElementById('modalPerfil').classList.add('active');
                        }

                        function fecharModalPerfil() {
                                document.getElementById('modalPerfil').classList.remove('active');
                        }

                        // Pré-visualização da imagem enviada
                        function previewFoto(event) {
                                const reader = new FileReader();
                                reader.onload = function() {
                                        const preview = document.getElementById('previewAvatar');
                                        const icon = document.getElementById('avatarIcon');
                                        preview.src = reader.result;
                                        preview.style.display = 'block';
                                        if (icon) icon.style.display = 'none';
                                }
                                if (event.target.files[0]) {
                                        reader.readAsDataURL(event.target.files[0]);
                                }
                        }

                        // Libera o campo de senha para digitação
                        function habilitarTrocaSenha() {
                                const campoSenha = document.getElementById('senha');
                                campoSenha.removeAttribute('readonly');
                                campoSenha.value = '';
                                campoSenha.focus();
                                campoSenha.placeholder = 'Digite a nova senha';
                        }
                </script>

</body>

</html>