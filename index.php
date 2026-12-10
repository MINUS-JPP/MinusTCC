<?php

require_once __DIR__ . '/./controller/config.php';
require_once __DIR__ . '/model/Agenda.php';
require_once __DIR__ . '/model/Bovinos.php';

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

// Busca no banco as tarefas diárias
$agenda = new Agenda($conn);
$tarefas = $agenda->buscarTarefasDoDia(get_current_user_id()) ?: [];

//busca dados para resumo da tela inicial
$bovinos = new bovinos($conn);

$leiteUltimos7Dias = $bovinos->resumoLeite(get_current_user_id());
$animaisAtivos = $bovinos->bovinosAtivos(get_current_user_id());
$animaisPrenhas = $bovinos->bovinosPrenhos(get_current_user_id());
$lucroUltimos7Dias = $bovinos->lucro7Dias(get_current_user_id());
?>



<?php
require_once __DIR__ . '/controller/includes/perfil_foto.php';
$fotoPerfilUrl = minusFotoPerfilUrl($user['foto'] ?? null);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minus - Agronegócio & Pecuária</title>
    
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssInicio.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssPadrao.css">
    <script>
    window.dadosPagina = {
        tarefas: <?php
            echo json_encode(
                $tarefas ?? [],
                JSON_HEX_TAG |
                JSON_HEX_APOS |
                JSON_HEX_QUOT |
                JSON_HEX_AMP |
                JSON_UNESCAPED_UNICODE |
                JSON_UNESCAPED_SLASHES
            );
        ?>,
        climaUrl: <?php echo json_encode(BASE_URL . '/controller/clima.php', JSON_UNESCAPED_SLASHES); ?>,
        usuarioId: <?php echo (int) get_current_user_id(); ?>
    };
</script>
    <script>
    const BASE_URL = <?php echo json_encode(BASE_URL); ?>;

    const tarefas = <?php
        echo json_encode(
            $tarefas,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    ?>;
</script>

<script src="<?php echo BASE_URL; ?>/public/js/scripts.js" defer></script>

</head>

<body>

    <!-- basico das paginas -->

    <!-- aside representa aonde inicia e onde termin a barra lateral -->

    <aside class="NavBarLateral">
        <div>
            <div class="logo">
                <img src="./public/img/MinusHorizontal.png" alt="teste">
            </div>

             <ul class="NavBarLateral-menu">
                <li class="active"><a href="<?php echo BASE_URL; ?>/index.php">Início</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/reproducao.php">Reprodução</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/financeiro.php">Financeiro</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/relatorios.php">Relatórios</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/vacinacao.php">Vacinação</a></li>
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


        <!-- basico das paginas -->

        <div class="dashboard-container">

            <div class="content-grid">

                <!-- Tarefas do dia -->
                <div class="card-box card-tarefas">
                    <div class="card-header-flex">
                        <div>
                            <h3>Tarefas</h3>
                            <span class="tarefas-data-extenso" id="tarefasDataExtenso"></span>
                        </div>
                        <button class="btn-nova-tarefa" onclick="abrirModal()">+ Nova tarefa </button>
                    </div>

                    <!-- Navegação entre dias -->
                    <div class="tarefas-navegacao">
                        <button type="button" class="btn-dia-nav" id="btnDiaAnterior" aria-label="Dia anterior">&lsaquo;</button>
                        <input type="date" id="tarefasData" aria-label="Escolher dia">
                        <button type="button" class="btn-dia-nav" id="btnDiaProximo" aria-label="Próximo dia">&rsaquo;</button>
                        <button type="button" class="btn-hoje" id="btnDiaHoje">Hoje</button>
                    </div>



                    <div class="tasks-list" id="listaTarefas">
                        <?php if (empty($tarefas)): ?>
                            <div class="tasks-vazio">
                                <div class="tasks-vazio-icone">📋</div>
                                <p>Nenhuma tarefa pendente para hoje.</p>
                                <button type="button" class="btn-nova-tarefa" onclick="abrirModal()">+ Adicionar tarefa</button>
                            </div>
                        <?php else: ?>
                            <?php foreach ($tarefas as $t): ?>
                                <button type="button" class="task-item" onclick="abrirModalTarefa(<?php echo (int)$t['id']; ?>)">
                                    <span class="task-info">
                                        <span class="task-dot"></span>
                                        <span class="task-title"><?php echo htmlspecialchars($t['titulo']); ?></span>
                                    </span>
                                    <span class="task-time"><?php echo htmlspecialchars(!empty($t['horario']) ? substr($t['horario'], 0, 5) : ''); ?></span>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                </div>


                <!-- Coluna direita -->
                <div>

                    <!-- Resumo do dia -->
                    <!-- Resumo dos últimos 7 dias -->
                    <div class="card-box">

                        <h3>Resumo dos últimos 7 dias</h3>

                        <div class="resumo-grid">

                            <div class="resumo-metric">
                                <div class="metric-value">
                                    <?php echo number_format($leiteUltimos7Dias, 2, ',', '.'); ?> L
                                </div>

                                <div class="metric-label">
                                    Leite produzido (normal)
                                </div>
                            </div>


                            <div class="resumo-metric">
                                <div class="metric-value dark">
                                    <?php echo $animaisAtivos; ?>
                                </div>

                                <div class="metric-label">
                                    Animais na propriedade (ativos)
                                </div>
                            </div>


                            <div class="resumo-metric">
                                <div class="metric-value dark">
                                    <?php echo $animaisPrenhas; ?>
                                </div>

                                <div class="metric-label">
                                    Animais prenhes
                                </div>
                            </div>


                            <div class="resumo-metric">
                                <div class="metric-value">
                                    R$ <?php echo number_format($lucroUltimos7Dias, 2, ',', '.'); ?>
                                </div>

                                <div class="metric-label">
                                    Lucro nos últimos 7 dias
                                </div>
                            </div>

                        </div>

                    </div>




                    <!-- Previsão do tempo -->

<div class="card-box tempo-card">
    <div class="tempo-header">
        <div>
            <h3>Previsão do tempo</h3>
            <form id="formCidadeClima" class="form-cidade-clima" aria-label="Selecionar cidade da previsão">
                <label for="cidadeClima">Cidade da previsão</label>
                <div class="campo-cidade-clima">
                    <input type="text" id="cidadeClima" name="cidade" maxlength="100" placeholder="Ex.: Criciúma" autocomplete="address-level2" required>
                    <button type="submit">Buscar</button>
                </div>
            </form>
            <span class="tempo-location" id="tempoLocalizacao">
                Carregando localização...
            </span>
        </div>
    </div>


                                
    <div class="tempo-atual">
        <div class="tempo-main">
            <div id="tempoIcone">☁️</div>

            <div>
                <div class="tempo-temp" id="tempoTemperatura">--°</div>
                <div class="tempo-desc" id="tempoDescricao">
                    Carregando previsão...
                </div>
                <div class="tempo-sensacao" id="tempoSensacao">
                    Sensação térmica: --°
                </div>
            </div>
        </div>
    </div>


        <div class="tempo-semana">
            <div class="week-days" id="weekDays"></div>
        </div>


    <div class="tempo-horas">
        <div id="horasClima" class="horas-clima">
            <p>Carregando previsão ...</p>
        </div>
    </div>




</div>



                </div>
            </div>
        </div>
    </div>













    <!--  MODAIS  -->




    <!-- modal  tarefas-->
    <div id="modalNovaTarefa" class="modal-overlay">

        <div class="modal-container">

            <div class="modal-header">

                <h3>Adicionar Nova Tarefa</h3>

                <button
                    type="button"
                    class="modal-close"
                    onclick="fecharModal()">
                    &times;
                </button>

            </div>


            <form
                action="<?php echo BASE_URL; ?>/controller/agenda.php"
                method="POST">

                <div class="modal-body">

                    <!-- Ação do controller -->
                    <input
                        type="hidden"
                        name="acao"
                        value="criar">


                    <!-- Proteção CSRF -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">


                    <!-- Título -->
                    <div class="form-group">

                        <label for="titulo">
                            Título
                        </label>

                        <input
                            type="text"
                            id="titulo"
                            name="titulo"
                            placeholder="Ex: Vacinação do gado"
                            required>

                    </div>


                    <!-- Tipo -->
                    <div class="form-group">

                        <label for="tipo_agenda">
                            Tipo
                        </label>

                        <select
                            id="tipo_agenda"
                            name="tipo_agenda"
                            required>

                            <option value="">
                                Selecione um tipo
                            </option>

                            <option value="vacinacao">
                                Vacinação
                            </option>

                            <option value="parto">
                                Parto
                            </option>

                            <option value="pesagem">
                                Pesagem
                            </option>

                            <option value="doenca">
                                Doença
                            </option>

                            <option value="venda">
                                Venda
                            </option>

                            <option value="morte">
                                Morte
                            </option>

                            <option value="outro">
                                Outro
                            </option>

                        </select>

                    </div>


                    <!-- Data e horário -->
                    <div class="form-group">

                        <label for="data_horario">
                            Quando fazer?
                        </label>

                        <input
                            type="datetime-local"
                            id="data_horario"
                            name="data_horario"
                            required>

                    </div>


                    <!-- Local -->
                    <div class="form-group">

                        <label for="local">
                            Onde fazer?
                        </label>

                        <input
                            type="text"
                            id="local"
                            name="local"
                            placeholder="Ex: Curral A"
                            required>

                    </div>


                    <!-- Descrição -->
                    <div class="form-group">

                        <label for="descricao">
                            Descrição
                        </label>

                        <textarea
                            id="descricao"
                            name="descricao"
                            placeholder="Adicione informações sobre a tarefa..."></textarea>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-cancelar"
                        onclick="fecharModal()">
                        Cancelar
                    </button>

                    <button
                        type="submit"
                        class="btn-salvar">
                        Salvar Tarefa
                    </button>

                </div>

            </form>

        </div>

    </div>




    <!-- Modal Visualização da Tarefa -->

    <div id="modalTarefa" class="modal-overlay">
        <div class="modal-container">

            <div class="modal-header">
                <div>
                    <h3 id="modalTarefaTitulo">Tarefa</h3>
                    <p class="modal-subtitle">Informações da tarefa</p>
                </div>

                <button
                    type="button"
                    class="modal-close"
                    onclick="fecharModalTarefa()">
                    &times;
                </button>
            </div>

            <div class="modal-body">

                <form id="formEditarTarefa"
                    action="<?php echo BASE_URL; ?>/controller/agenda.php"
                    method="POST">

                    <div class="form-group">
                        <label>Título</label>
                        <input type="text" id="detalheTitulo" name="titulo" disabled>
                    </div>

                    <div class="form-group">
                        <label>Tipo</label>
                        <select id="detalheTipo" name="tipo_agenda" disabled>
                            <option value="vacinacao">Vacinação</option>
                            <option value="parto">Parto</option>
                            <option value="pesagem">Pesagem</option>
                            <option value="doenca">Doença</option>
                            <option value="venda">Venda</option>
                            <option value="morte">Morte</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Data</label>
                        <input type="date" id="detalheData" name="data_agenda" disabled>
                    </div>

                    <div class="form-group">
                        <label>Horário</label>
                        <input type="time" id="detalheHorario" name="horario" disabled>
                    </div>

                    <div class="form-group">
                        <label>Local</label>
                        <input type="text" id="detalheLocal" name="local" disabled>
                    </div>

                    <div class="form-group">
                        <label>Descrição</label>
                        <textarea id="detalheDescricao" name="descricao" disabled></textarea>
                    </div>

                    <input
                        type="hidden"
                        name="acao"
                        value="editar">

                    <input
                        type="hidden"
                        name="id"
                        id="idTarefa">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCsrfToken()); ?>">



            </div>

            <div class="modal-footer">
                <button
                    type="button"
                    class="btn-cancelar"
                    onclick="fecharModalTarefa()">
                    Fechar
                </button>

                <button
                    type="button"
                    class="btn-salvar"
                    id="btnEditarTarefa"
                    onclick="editarTarefa()">
                    Editar
                </button>

                <button
                    type="button"
                    class="btn-salvar"
                    onclick="concluirTarefa()">
                    Concluir

                </button>
            </div>
            </form>
        </div>
    </div>







    <!-- Modal Perfil -->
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

                <form action="<?php echo BASE_URL; ?>/controller/atualizar_perfil.php" method="POST" enctype="multipart/form-data">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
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

                            <!-- SENHA ATUAL -->
                            <div class="form-group">
                                <label for="senha_atual">Senha atual</label>

                                <div class="input-with-button campo-senha-perfil">
                                    <input
                                        type="password"
                                        id="senha_atual"
                                        name="senha_atual"
                                        placeholder="Digite sua senha atual"
                                        autocomplete="current-password">

                                    <button
                                        type="button"
                                        class="btn-mostrar-senha"
                                        onclick="alternarSenhaPerfil('senha_atual', this)"
                                        aria-label="Mostrar senha"
                                        aria-pressed="false">

                                        <svg xmlns="http://www.w3.org/2000/svg"
                                            width="20" height="20"
                                            viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>
                                </div>
                            </div>


                            <div class="form-group">
                                <label for="senha">Nova senha</label>

                                <div class="input-with-button campo-senha-perfil">
                                    <input
                                        type="password"
                                        id="senha"
                                        name="senha"
                                        value=""
                                        placeholder="Senha não alterada"
                                        autocomplete="new-password"
                                        readonly>

                                    <button
                                        type="button"
                                        class="btn-mostrar-senha"
                                        onclick="alternarSenhaPerfil('senha', this)"
                                        aria-label="Mostrar senha"
                                        aria-pressed="false">

                                        <svg xmlns="http://www.w3.org/2000/svg"
                                            width="20" height="20"
                                            viewBox="0 0 24 24"
                                            fill="none" stroke="currentColor"
                                            stroke-width="2"
                                            stroke-linecap="round"
                                            stroke-linejoin="round">
                                            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-inline-alterar"
                                        onclick="habilitarTrocaSenha()">
                                        Alterar
                                    </button>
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
</body>
</html>