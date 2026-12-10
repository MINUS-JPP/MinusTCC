<?php
require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/Bovinos.php';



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



$fotoSalva = trim((string) ($user['foto'] ?? ''));

$fotoUrl = '';

if ($fotoSalva !== '') {
        // Normaliza as barras do caminho salvo.
        $fotoSalva = str_replace('\\', '/', $fotoSalva);

        // Evita repetir /MinusTCC/ caso já esteja salvo no banco.
        $basePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
        $basePath = rtrim($basePath, '/');

        if (
                $basePath !== '' &&
                str_starts_with($fotoSalva, $basePath . '/')
        ) {
                $fotoSalva = substr($fotoSalva, strlen($basePath));
        }

        $fotoUrl = $basePath . '/' . ltrim($fotoSalva, '/');
}




$usuarioId = get_current_user_id();


$bovinos = new bovinos($conn);




$bovinosProp = $bovinos->bovinos($usuarioId);

$totalAnimais = $bovinos->bovinosAtivos($usuarioId);
$totalLactacao = $bovinos->bovinosEmLactacao($usuarioId);
$totalPrenhas = $bovinos->bovinosPrenhos($usuarioId);
$totalDoentes = $bovinos->bovinosDoentes($usuarioId);

$dadosFases = $bovinos->distribuicaoPorFase($usuarioId);

$dadosFuncoes = $bovinos->distribuicaoPorFuncao($usuarioId);

$bovinosProp = $bovinos->cadBovinos($usuarioId);

$lotesUsuario = $bovinos->lotesDoUsuario($usuarioId);





$fasesLabels = [
        'recem-nascido' => 'Recém-nascido',
        'desmame'       => 'Desmame',
        'recria'        => 'Recria',
        'terminacao'    => 'Terminação',
        'adulto'        => 'Adulto'
];

$funcoesLabels = [
        'corte'      => 'Corte',
        'reprodutor' => 'Reprodutor',
        'leiteira'   => 'Leiteira'
];

$statusLabels = [
        'vazia'     => 'Vazia',
        'prenha'    => 'Prenha',
        'lactacao'  => 'Em lactação',
        'seca'      => 'Seca'
];


$statusLactacaoLabels = [
        'lactando' => 'Em lactação',
        'seca' => 'Seca',
        'nao_lactante' => 'Não lactante'
];
?>





<?php
require_once __DIR__ . '/../controller/includes/perfil_foto.php';
$fotoPerfilUrl = minusFotoPerfilUrl($user['foto'] ?? null);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Minus - Agronegócio & Pecuária</title>
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssPadrao.css">
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssAnimais.css">
        <script src="<?php echo BASE_URL; ?>/./public/js/scripts.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" onerror="this.onerror=null;this.src='https://unpkg.com/chart.js@4.4.7/dist/chart.umd.js'"></script>



</head>



<body>

        <!-- basico das paginas -->
        <!-- aside representa aonde inicia e onde termin a barra lateral -->

        <aside class="NavBarLateral">
                <div>
                        <div class="logo">
                                <img src="/MinusTCC/public/img/MinusHorizontal.png" alt="teste">
                        </div>

                        <ul class="NavBarLateral-menu">
                                <li><a href="<?php echo BASE_URL; ?>/index.php">Início</a></li>
                                <li class="active"><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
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



                <?php echo get_flash_message(); ?>




                <section class="animais-indicadores">

                        <div class="indicador-animal">
                                <span class="indicador-label">Total de animais</span>
                                <strong class="indicador-valor">
                                        <?php echo number_format($totalAnimais, 0, ',', '.'); ?>
                                </strong>
                        </div>

                        <div class="indicador-animal">
                                <span class="indicador-label">Em lactação</span>
                                <strong class="indicador-valor">
                                        <?php echo number_format($totalLactacao, 0, ',', '.'); ?>
                                </strong>
                        </div>

                        <div class="indicador-animal">
                                <span class="indicador-label">Prenhas</span>
                                <strong class="indicador-valor">
                                        <?php echo number_format($totalPrenhas, 0, ',', '.'); ?>
                                </strong>
                        </div>

                        <div class="indicador-animal">
                                <span class="indicador-label">Doentes</span>
                                <strong class="indicador-valor">
                                        <?php echo number_format($totalDoentes, 0, ',', '.'); ?>
                                </strong>
                        </div>

                </section>


                <!-- Gráficos do rebanho -->
                <section class="graficos-animais">

                        <!-- Gráfico de fases -->
                        <div class="card-grafico">
                                <div class="grafico-cabecalho">
                                        <div>
                                                <h3>Animais por fase</h3>
                                                <p>Distribuição atual do rebanho</p>
                                        </div>
                                </div>

                                <div class="grafico-container">
                                        <canvas id="graficoFases"></canvas>
                                </div>
                        </div>

                        <!-- Gráfico de funções -->
                        <div class="card-grafico">
                                <div class="grafico-cabecalho">
                                        <div>
                                                <h3>Animais por função</h3>
                                                <p>Finalidade dos animais cadastrados</p>
                                        </div>
                                </div>

                                <div class="grafico-container">
                                        <canvas id="graficoFuncoes"></canvas>
                                </div>
                        </div>

                </section>






                <!-- Listagem de bovinos -->
                <div class="card-box">

                        <div class="card-header-flex">
                                <h3>Bovinos cadastrados</h3>
                                <span id="contadorBovinos">
                                        <?php echo count($bovinosProp); ?> bovinos
                                </span>
                                <button
                                        type="button"
                                        class="botao-padrao"
                                        onclick="abrirModalNovoBovino()">
                                        + Novo bovino
                                </button>

                                <button
                                        type="button"
                                        class="botao-padrao"
                                        onclick="abrirModalRegistrarPesagem()">

                                        <i class="fa-solid fa-weight-scale"></i>
                                        Registrar pesagem

                                </button>

                                <button
                                        type="button"
                                        class="botao-padrao"
                                        onclick="abrirModalNovoLote()">
                                        + Novo lote
                                </button>

                        </div>

                        <!-- Pesquisa e filtros -->
                        <div class="ferramentas-bovinos">

                                <div class="pesquisa-bovinos">
                                        <label for="pesquisaBovinos">
                                                Pesquisar animal
                                        </label>

                                        <input
                                                type="search"
                                                id="pesquisaBovinos"
                                                placeholder="Digite o nome ou o brinco..."
                                                oninput="filtrarBovinos()">
                                </div>

                                <div class="filtros-bovinos">

                                        <div class="filtro-bovino">
                                                <label for="filtroFase">Fase</label>

                                                <select id="filtroFase" onchange="filtrarBovinos()">
                                                        <option value="">Todas as fases</option>
                                                        <option value="recem-nascido">Recém-nascido</option>
                                                        <option value="desmame">Desmame</option>
                                                        <option value="recria">Recria</option>
                                                        <option value="terminacao">Terminação</option>
                                                        <option value="adulto">Adulto</option>
                                                </select>
                                        </div>

                                        <div class="filtro-bovino">
                                                <label for="filtroFuncao">Função</label>

                                                <select id="filtroFuncao" onchange="filtrarBovinos()">
                                                        <option value="">Todas as funções</option>
                                                        <option value="corte">Corte</option>
                                                        <option value="reprodutor">Reprodutor</option>
                                                        <option value="leiteira">Leiteira</option>
                                                </select>
                                        </div>

                                        <div class="filtro-bovino">
                                                <label for="filtroReprodutivo">Situação reprodutiva</label>

                                                <select id="filtroReprodutivo" onchange="filtrarBovinos()">
                                                        <option value="">Todas as situações</option>
                                                        <option value="vazia">Vazia</option>
                                                        <option value="prenha">Prenha</option>
                                                        <option value="lactacao">Em lactação</option>
                                                        <option value="seca">Seca</option>
                                                </select>
                                        </div>

                                        <div class="filtro-bovino">
                                                <label for="filtroLote">Lote</label>

                                                <select id="filtroLote" onchange="filtrarBovinos()">
                                                        <option value="">Todos os lotes</option>

                                                        <?php foreach ($lotesUsuario as $lote): ?>
                                                                <option value="<?php echo (int) $lote['id']; ?>">
                                                                        <?php echo htmlspecialchars(
                                                                                $lote['nome'],
                                                                                ENT_QUOTES,
                                                                                'UTF-8'
                                                                        ); ?>
                                                                </option>
                                                        <?php endforeach; ?>
                                                </select>
                                        </div>

                                </div>
                        </div>

                        <?php if (empty($bovinosProp)): ?>

                                <p>Nenhum bovino ativo encontrado.</p>

                        <?php else: ?>

                                <div class="tabela-bovinos-container">

                                        <table class="tabela-bovinos" id="tabelaBovinos">

                                                <thead>
                                                        <tr>
                                                                <th>Nome</th>
                                                                <th>Brinco</th>
                                                                <th>Fase</th>
                                                                <th>Função</th>
                                                                <th>Situação reprodutiva</th>
                                                                <th>Situação de ordenha</th>
                                                                <th>Lote</th>
                                                        </tr>
                                                </thead>

                                                <tbody>

                                                        <?php foreach ($bovinosProp as $b): ?>

                                                                <?php
                                                                $fase = $b['fase'] ?? '';
                                                                $funcao = $b['funcao'] ?? '';
                                                                $status = $b['status_reprodutivo'] ?? '';
                                                                $statusLactacao = $b['status_lactacao'] ?? '';

                                                                $situacaoOrdenha = ($b['sexo'] ?? '') === 'feminino'
                                                                        ? ($statusLactacaoLabels[$statusLactacao] ?? 'Não informado')
                                                                        : 'Não se aplica';
                                                                ?>
                                                                <tr
                                                                        class="linha-bovino"
                                                                        data-nome="<?php echo htmlspecialchars((string) ($b['nome'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                                        data-brinco="<?php echo htmlspecialchars((string) $b['brinco'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                        data-fase="<?php echo htmlspecialchars((string) $fase, ENT_QUOTES, 'UTF-8'); ?>"
                                                                        data-funcao="<?php echo htmlspecialchars((string) $funcao, ENT_QUOTES, 'UTF-8'); ?>"
                                                                        data-reprodutivo="<?php echo htmlspecialchars((string) $status, ENT_QUOTES, 'UTF-8'); ?>"
                                                                        data-lote="<?php echo (int) ($b['id_lote'] ?? 0); ?>"
                                                                        onclick="abrirModalBovino(<?php echo (int) $b['id']; ?>)"
                                                                        style="cursor: pointer;">


                                                                        <td>
                                                                                <?php echo htmlspecialchars($b['nome'] ?: 'Sem nome', ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars((string) $b['brinco'], ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars($fasesLabels[$fase] ?? $fase, ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars($funcoesLabels[$funcao] ?? 'Não definida', ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars($statusLabels[$status] ?? 'Não informado', ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars($situacaoOrdenha, ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars((string) ($b['nome_lote'] ?? 'Sem lote'), ENT_QUOTES, 'UTF-8'); ?>
                                                                        </td>

                                                                </tr>

                                                        <?php endforeach; ?>

                                                        <tr id="nenhumResultado" style="display: none;">
                                                                <td colspan="7">
                                                                        Nenhum bovino corresponde à pesquisa ou aos filtros.
                                                                </td>
                                                        </tr>

                                                </tbody>

                                        </table>

                                </div>

                        <?php endif; ?>

                </div>



                <!--  MODAIS  -->


                <div id="modalNovoLote" class="modal-overlay">


                        <div class="modal-container">

                                <div class="modal-header">
                                        <h3>Cadastrar novo lote</h3>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalNovoLote()">&times;</button>
                                </div>

                                <form
                                        action="<?php echo BASE_URL; ?>/controller/bovinos.php"
                                        method="POST">
                                        <input
                                                type="hidden"
                                                name="acao"
                                                value="criar_lote">

                                        <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(
                                                                generateCsrfToken(),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                        ); ?>">

                                        <div class="modal-body">

                                                <div class="campo-modal">
                                                        <label for="nomeNovoLote">Nome do lote</label>

                                                        <input
                                                                type="text"
                                                                id="nomeNovoLote"
                                                                name="nome_lote"
                                                                maxlength="100"
                                                                placeholder="Ex.: Lote de lactação"
                                                                required>
                                                </div>

                                        </div>

                                        <div class="modal-footer">

                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalNovoLote()">
                                                        Cancelar
                                                </button>

                                                <button type="submit" class="btn-salvar">
                                                        Cadastrar lote
                                                </button>

                                        </div>
                                </form>

                        </div>
                </div>



                <!-- Modal de cadastro de bovino -->
                <div id="modalNovoBovino" class="modal-overlay">

                        <div class="modal-containerNovoBov modal-bovino">

                                <div class="modal-header">
                                        <div>
                                                <h3>Novo bovino</h3>
                                                <p>Preencha os dados do animal.</p>
                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalNovoBovino()">&times;</button>
                                </div>

                                <form
                                        id="formNovoBovino"
                                        action="<?php echo BASE_URL; ?>/controller/bovinos.php"
                                        method="POST">

                                        <input
                                                type="hidden"
                                                name="acao"
                                                value="cadastrar_bovino">

                                        <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(
                                                                generateCsrfToken(),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                        ); ?>">

                                        <div class="modal-body">

                                                <div class="layout-detalhes-bovino">

                                                        <section class="painel-informacoes-bovino">

                                                                <div class="titulo-secao-detalhes">
                                                                        <h4>Informações do animal</h4>
                                                                        <p>Identificação, características e situação do bovino.</p>
                                                                </div>

                                                                <div class="campos-bovino-modal">

                                                                        <div class="campo-modal">
                                                                                <label for="novoBrinco">Brinco *</label>
                                                                                <input
                                                                                        type="text"
                                                                                        id="novoBrinco"
                                                                                        name="brinco"
                                                                                        maxlength="100"
                                                                                        required>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoNome">Nome</label>
                                                                                <input
                                                                                        type="text"
                                                                                        id="novoNome"
                                                                                        name="nome"
                                                                                        maxlength="100">
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoRaca">Raça *</label>
                                                                                <input
                                                                                        type="text"
                                                                                        id="novoRaca"
                                                                                        name="raca"
                                                                                        maxlength="100"
                                                                                        required>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoSexo">Sexo *</label>
                                                                                <select id="novoSexo" name="sexo" required>
                                                                                        <option value="">Selecione</option>
                                                                                        <option value="masculino">Masculino</option>
                                                                                        <option value="feminino">Feminino</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoFase">Fase *</label>
                                                                                <select id="novoFase" name="fase" required>
                                                                                        <option value="">Selecione</option>
                                                                                        <option value="recem-nascido">Recém-nascido</option>
                                                                                        <option value="desmame">Desmame</option>
                                                                                        <option value="recria">Recria</option>
                                                                                        <option value="terminacao">Terminação</option>
                                                                                        <option value="adulto">Adulto</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoDataNasc">Nascimento *</label>
                                                                                <input
                                                                                        type="date"
                                                                                        id="novoDataNasc"
                                                                                        name="data_nasc"
                                                                                        max="<?php echo date('Y-m-d'); ?>"
                                                                                        required>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoLocalNascimento">Local de nascimento</label>
                                                                                <input
                                                                                        type="text"
                                                                                        id="novoLocalNascimento"
                                                                                        name="local_nascimento"
                                                                                        maxlength="100">
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoLote">Lote *</label>
                                                                                <select id="novoLote" name="id_lote" required>
                                                                                        <option value="">Selecione um lote</option>

                                                                                        <?php foreach ($lotesUsuario as $lote): ?>
                                                                                                <option value="<?php echo (int) $lote['id']; ?>">
                                                                                                        <?php echo htmlspecialchars(
                                                                                                                $lote['nome'],
                                                                                                                ENT_QUOTES,
                                                                                                                'UTF-8'
                                                                                                        ); ?>
                                                                                                </option>
                                                                                        <?php endforeach; ?>

                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoPai">Pai</label>
                                                                                <select id="novoPai" name="id_pai">
                                                                                        <option value="">Não informado</option>

                                                                                        <?php foreach ($bovinosProp as $animal): ?>
                                                                                                <?php if (($animal['sexo'] ?? '') === 'masculino'): ?>
                                                                                                        <option value="<?php echo (int) $animal['id']; ?>">
                                                                                                                <?php echo htmlspecialchars(
                                                                                                                        $animal['brinco'] .
                                                                                                                                (!empty($animal['nome'])
                                                                                                                                        ? ' - ' . $animal['nome']
                                                                                                                                        : ''),
                                                                                                                        ENT_QUOTES,
                                                                                                                        'UTF-8'
                                                                                                                ); ?>
                                                                                                        </option>
                                                                                                <?php endif; ?>
                                                                                        <?php endforeach; ?>

                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoMae">Mãe</label>
                                                                                <select id="novoMae" name="id_mae">
                                                                                        <option value="">Não informado</option>

                                                                                        <?php foreach ($bovinosProp as $animal): ?>
                                                                                                <?php if (($animal['sexo'] ?? '') === 'feminino'): ?>
                                                                                                        <option value="<?php echo (int) $animal['id']; ?>">
                                                                                                                <?php echo htmlspecialchars(
                                                                                                                        $animal['brinco'] .
                                                                                                                                (!empty($animal['nome'])
                                                                                                                                        ? ' - ' . $animal['nome']
                                                                                                                                        : ''),
                                                                                                                        ENT_QUOTES,
                                                                                                                        'UTF-8'
                                                                                                                ); ?>
                                                                                                        </option>
                                                                                                <?php endif; ?>
                                                                                        <?php endforeach; ?>

                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoFuncao">Função</label>
                                                                                <select id="novoFuncao" name="funcao">
                                                                                        <option value="">Não definida</option>
                                                                                        <option value="corte">Corte</option>
                                                                                        <option value="reprodutor">Reprodutor</option>
                                                                                        <option value="leiteira">Leiteira</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoStatusReprodutivo">Situação reprodutiva</label>
                                                                                <select
                                                                                        id="novoStatusReprodutivo"
                                                                                        name="status_reprodutivo">
                                                                                        <option value="vazia">Vazia</option>
                                                                                        <option value="prenha">Prenha</option>
                                                                                        <option value="lactacao">Em lactação</option>
                                                                                        <option value="seca">Seca</option>
                                                                                </select>
                                                                        </div> 
                                                                        <div class="campo-modal">
                                                                                <label for="novoMetodoNascimento">Método de nascimento</label>
                                                                                <select
                                                                                        id="novoMetodoNascimento"
                                                                                        name="metodo_nascimento">
                                                                                        <option value="">Não informado</option>
                                                                                        <option value="inseminacao">Inseminação</option>
                                                                                        <option value="monta_natural">Monta natural</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="novoOrigem">Origem *</label>
                                                                                <select id="novoOrigem" name="origem" required>
                                                                                        <option value="nascido_na_propriedade">
                                                                                                Nascido na propriedade
                                                                                        </option>
                                                                                        <option value="comprado">Comprado</option>
                                                                                        <option value="transferido">Transferido</option>
                                                                                </select>
                                                                        </div>
                                                                </div><!-- /.campos-bovino-modal -->
                                                        </section>

                                                </div>

                                        </div>

                                        <div class="modal-footer">

                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalNovoBovino()">
                                                        Cancelar
                                                </button>

                                                <button type="submit" class="btn-salvar">
                                                        Cadastrar bovino
                                                </button>

                                        </div>

                                </form>

                        </div>

                </div>



                <!-- Modal de detalhes do bovino -->
                <div id="modalDetalhesBovino" class="modal-overlay">

                        <div class="modal-container modal-bovino">

                                <div class="modal-header">
                                        <div>
                                                <h3 id="tituloModalBovino">Detalhes do bovino</h3>
                                                <p>Informações do animal cadastrado.</p>
                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalBovino()">&times;</button>
                                </div>

                                <form id="formEditarBovino" action="<?php echo BASE_URL; ?>/controller/bovinos.php" method="POST">

                                        <div class="modal-body">

                                                <input type="hidden" name="acao" id="acaoBovino" value="editar">

                                                <input type="hidden" name="id" id="idBovinoForm">

                                                <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">

                                                <div class="layout-detalhes-bovino">

                                                        <section class="painel-informacoes-bovino">

                                                                <div class="titulo-secao-detalhes">
                                                                        <h4>Informações do animal</h4>
                                                                        <p>Identificação, características e situação do bovino.</p>
                                                                </div>

                                                                <div class="campos-bovino-modal">

                                                                        <div class="campo-modal">
                                                                                <label for="detalheNome">Nome</label>
                                                                                <input type="text" id="detalheNome" name="nome" class="campo-editavel" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheBrinco">Brinco</label>
                                                                                <input type="text" id="detalheBrinco" name="brinco" class="campo-editavel" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheRaca">Raça</label>
                                                                                <input type="text" id="detalheRaca" name="raca" class="campo-editavel" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheSexo">Sexo</label>
                                                                                <select id="detalheSexo" name="sexo" class="campo-editavel" disabled>
                                                                                        <option value="masculino">Masculino</option>
                                                                                        <option value="feminino">Feminino</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheFase">Fase</label>
                                                                                <select id="detalheFase" name="fase" class="campo-editavel" disabled>
                                                                                        <option value="recem-nascido">Recém-nascido</option>
                                                                                        <option value="desmame">Desmame</option>
                                                                                        <option value="recria">Recria</option>
                                                                                        <option value="terminacao">Terminação</option>
                                                                                        <option value="adulto">Adulto</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheDataNasc">Data de nascimento</label>
                                                                                <input type="date" id="detalheDataNasc" name="data_nasc" class="campo-editavel" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheLocalNascimento">Local de nascimento</label>
                                                                                <input type="text" id="detalheLocalNascimento" name="local_nascimento" class="campo-editavel" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheFuncao">Função</label>
                                                                                <select id="detalheFuncao" name="funcao" class="campo-editavel" disabled>
                                                                                        <option value="">Não definida</option>
                                                                                        <option value="corte">Corte</option>
                                                                                        <option value="reprodutor">Reprodutor</option>
                                                                                        <option value="leiteira">Leiteira</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheReprodutivo">Situação reprodutiva</label>
                                                                                <select id="detalheReprodutivo" name="status_reprodutivo" class="campo-editavel" disabled>
                                                                                        <option value="vazia">Vazia</option>
                                                                                        <option value="prenha">Prenha</option>
                                                                                        <option value="lactacao">Em lactação</option>
                                                                                        <option value="seca">Seca</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheFertilidade">Fertilidade (%)</label>
                                                                                <input type="number" id="detalheFertilidade" name="fertilidade" class="campo-editavel" min="0" max="100" step="0.01" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheMetodoNascimento">Método de nascimento</label>
                                                                                <select id="detalheMetodoNascimento" name="metodo_nascimento" class="campo-editavel" disabled>
                                                                                        <option value="">Não informado</option>
                                                                                        <option value="inseminacao">Inseminação</option>
                                                                                        <option value="monta_natural">Monta natural</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheOrigem">Origem</label>
                                                                                <select id="detalheOrigem" name="origem" class="campo-editavel" disabled>
                                                                                        <option value="nascido_na_propriedade">Nascido na propriedade</option>
                                                                                        <option value="comprado">Comprado</option>
                                                                                        <option value="transferido">Transferido</option>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheLote">Lote</label>
                                                                                <select id="detalheLote" name="id_lote" class="campo-editavel" disabled>
                                                                                        <?php foreach ($lotesUsuario as $lote): ?>
                                                                                                <option value="<?php echo (int) $lote['id']; ?>">
                                                                                                        <?php echo htmlspecialchars($lote['nome'], ENT_QUOTES, 'UTF-8'); ?>
                                                                                                </option>
                                                                                        <?php endforeach; ?>
                                                                                </select>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalhePai">Brinco do pai</label>
                                                                                <input type="text" id="detalhePai" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheMae">Brinco da mãe</label>
                                                                                <input type="text" id="detalheMae" disabled>
                                                                        </div>

                                                                        <div class="campo-modal">
                                                                                <label for="detalheEstado">Estado</label>
                                                                                <input type="text" id="detalheEstado" disabled>
                                                                        </div>

                                                                </div>
                                                                <!-- Fecha campos-bovino-modal -->

                                                        </section>
                                                        <!-- Fecha painel-informacoes-bovino -->


                                                        <!-- HISTÓRICO DE PESO -->
                                                        <aside class="painel-historico-peso">

                                                                <div class="titulo-secao-detalhes">
                                                                        <h4>Histórico de peso</h4>
                                                                        <p>Acompanhamento das pesagens do animal.</p>
                                                                </div>

                                                                <div id="historicoPesoConteudo">

                                                                        <div class="historico-peso-carregando">
                                                                                Carregando histórico de pesagens...
                                                                        </div>

                                                                </div>

                                                        </aside>

                                                </div>
                                                <!-- Fecha layout-detalhes-bovino -->

                                        </div>
                                        <!-- Fecha modal-body -->

                                        <div class="modal-footer">
                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalBovino()">Fechar</button>

                                                <button
                                                        type="button"
                                                        class="btn-salvar"
                                                        id="btnEditarBovino"
                                                        onclick="alternarEdicaoBovino()">Editar</button>

                                                <button
                                                        type="button"
                                                        class="btn-excluir"
                                                        onclick="desativarBovino()">
                                                        Excluir
                                                </button>
                                        </div>
                                </form>

                        </div>

                </div>







                <!-- Modal de registro coletivo de pesagem -->
                <div
                        id="modalRegistrarPesagem"
                        class="modal-overlay"
                        aria-hidden="true">

                        <div
                                class="modal-container modal-pesagem-grande"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="tituloModalPesagem">

                                <div class="modal-header">

                                        <div>
                                                <h3 id="tituloModalPesagem">Registrar pesagem</h3>

                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalRegistrarPesagem()"
                                                aria-label="Fechar">
                                                &times;
                                        </button>

                                </div>

                                <form
                                        id="formRegistrarPesagens"
                                        method="POST"
                                        action="<?php echo BASE_URL; ?>/controller/bovinos.php">

                                        <input
                                                type="hidden"
                                                name="acao"
                                                value="registrar_pesagens">

                                        <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(
                                                                generateCsrfToken(),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                        ); ?>">

                                        <div class="modal-body modal-body-pesagem">

                                                <!-- DADOS DA SESSÃO -->

                                                <section class="campos-sessao-pesagem">

                                                        <div class="campo-pesagem">

                                                                <label for="dataPesagem">
                                                                        Data da pesagem *
                                                                </label>

                                                                <input
                                                                        type="date"
                                                                        id="dataPesagem"
                                                                        name="data_pesagem"
                                                                        value="<?php echo date('Y-m-d'); ?>"
                                                                        max="<?php echo date('Y-m-d'); ?>"
                                                                        required>

                                                        </div>

                                                        <div class="campo-pesagem">

                                                                <label for="observacoesPesagem">
                                                                        Observações
                                                                </label>

                                                                <textarea
                                                                        id="observacoesPesagem"
                                                                        name="observacoes"
                                                                        maxlength="1000"
                                                                        rows="2"
                                                                        placeholder="Informações adicionais sobre a sessão..."></textarea>

                                                        </div>

                                                </section>

                                                <!-- SELEÇÃO DE ANIMAIS -->

                                                <section class="selecao-animais-pesagem">

                                                        <div class="titulo-lista-pesagem">

                                                                <div>
                                                                        <h4>Animais disponíveis</h4>

                                                                        <p>
                                                                                Marque os animais que participaram desta pesagem.
                                                                        </p>
                                                                </div>

                                                                <label class="selecionar-todos-pesagem">

                                                                        <input
                                                                                type="checkbox"
                                                                                id="selecionarTodosPesagem">

                                                                        Selecionar todos

                                                                </label>

                                                        </div>

                                                        <div class="pesquisa-pesagem">

                                                                <input
                                                                        type="search"
                                                                        id="pesquisaAnimaisPesagem"
                                                                        placeholder="Buscar animal pelo nome ou brinco..."
                                                                        autocomplete="off">

                                                                <button
                                                                        type="button"
                                                                        id="limparPesquisaPesagem"
                                                                        hidden
                                                                        aria-label="Limpar pesquisa">
                                                                        &times;
                                                                </button>

                                                        </div>

                                                        <div class="tabela-animais-pesagem  lista-pesagem-limitada">

                                                                <table>

                                                                        <thead>
                                                                                <tr>
                                                                                        <th>Selecionar</th>
                                                                                        <th>Animal</th>
                                                                                        <th>Fase</th>
                                                                                        <th>Peso (kg)</th>
                                                                                </tr>
                                                                        </thead>

                                                                        <tbody>

                                                                                <?php if (empty($bovinosProp)): ?>

                                                                                        <tr>
                                                                                                <td colspan="4" class="sem-animais-pesagem">
                                                                                                        Não há bovinos disponíveis para pesagem.
                                                                                                </td>
                                                                                        </tr>

                                                                                <?php else: ?>

                                                                                        <?php foreach ($bovinosProp as $animal): ?>

                                                                                                <?php
                                                                                                $idAnimalPesagem = (int) $animal['id'];

                                                                                                $nomeAnimalPesagem = $animal['nome'] ?: 'Sem nome';

                                                                                                $termoPesquisaPesagem = mb_strtolower(
                                                                                                        $nomeAnimalPesagem . ' ' . $animal['brinco'],
                                                                                                        'UTF-8'
                                                                                                );

                                                                                                ?>

                                                                                                <tr
                                                                                                        class="linha-animal-pesagem"
                                                                                                        data-pesquisa="<?php echo htmlspecialchars(
                                                                                                                                $termoPesquisaPesagem,
                                                                                                                                ENT_QUOTES,
                                                                                                                                'UTF-8'
                                                                                                                        ); ?>">

                                                                                                        <td>

                                                                                                                <input
                                                                                                                        type="checkbox"
                                                                                                                        class="js-selecionar-pesagem"
                                                                                                                        name="pesagens[<?php echo $idAnimalPesagem; ?>][selecionada]"
                                                                                                                        value="1">

                                                                                                        </td>

                                                                                                        <td>

                                                                                                                <div class="identificacao-animal-pesagem">

                                                                                                                        <strong>
                                                                                                                                <?php echo htmlspecialchars(
                                                                                                                                        $nomeAnimalPesagem,
                                                                                                                                        ENT_QUOTES,
                                                                                                                                        'UTF-8'
                                                                                                                                ); ?>
                                                                                                                        </strong>

                                                                                                                        <small>
                                                                                                                                Brinco:
                                                                                                                                <?php echo htmlspecialchars(
                                                                                                                                        $animal['brinco'],
                                                                                                                                        ENT_QUOTES,
                                                                                                                                        'UTF-8'
                                                                                                                                ); ?>
                                                                                                                        </small>

                                                                                                                </div>

                                                                                                        </td>

                                                                                                        <td>
                                                                                                                <?php
                                                                                                                $fasesPesagem = [
                                                                                                                        'recem-nascido' => 'Recém-nascido',
                                                                                                                        'desmame' => 'Desmame',
                                                                                                                        'recria' => 'Recria',
                                                                                                                        'terminacao' => 'Terminação',
                                                                                                                        'adulto' => 'Adulto'
                                                                                                                ];

                                                                                                                echo htmlspecialchars(
                                                                                                                        $fasesPesagem[$animal['fase']] ?? $animal['fase'],
                                                                                                                        ENT_QUOTES,
                                                                                                                        'UTF-8'
                                                                                                                );
                                                                                                                ?>
                                                                                                        </td>

                                                                                                        <td>

                                                                                                                <input
                                                                                                                        type="number"
                                                                                                                        class="js-peso-animal"
                                                                                                                        name="pesagens[<?php echo $idAnimalPesagem; ?>][peso]"
                                                                                                                        min="0.01"
                                                                                                                        max="999999.99"
                                                                                                                        step="0.01"
                                                                                                                        placeholder="0,00"
                                                                                                                        disabled>

                                                                                                        </td>

                                                                                                </tr>

                                                                                        <?php endforeach; ?>

                                                                                <?php endif; ?>

                                                                        </tbody>

                                                                </table>

                                                        </div>

                                                </section>

                                                <!-- RESUMO -->

                                                <section class="resumo-sessao-pesagem">

                                                        <div class="total-pesagem-card">

                                                                <span>Animais selecionados</span>

                                                                <strong id="quantidadeAnimaisPesagem">
                                                                        0
                                                                </strong>

                                                        </div>

                                                        <div class="total-pesagem-card">

                                                                <span>Peso total informado</span>

                                                                <strong id="pesoTotalSessao">
                                                                        0,00 kg
                                                                </strong>

                                                        </div>

                                                </section>

                                        </div>

                                        <div class="modal-footer">

                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalRegistrarPesagem()">

                                                        Cancelar

                                                </button>

                                                <button
                                                        type="button"
                                                        class="btn-salvar"
                                                        onclick="abrirConferenciaPesagem()">

                                                        Confirmar pesagem

                                                </button>

                                        </div>

                                </form>

                        </div>

                </div>



                <!-- Segundo modal: conferência da pesagem -->
                <div
                        id="modalConferenciaPesagem"
                        class="modal-overlay"
                        aria-hidden="true">

                        <div
                                class="modal-container modal-conferencia-pesagem"
                                role="dialog"
                                aria-modal="true"
                                aria-labelledby="tituloConferenciaPesagem">

                                <div class="modal-header">

                                        <div>
                                                <h3 id="tituloConferenciaPesagem">
                                                        Conferir pesagem
                                                </h3>

                                                <p>
                                                        Confira todos os pesos antes de registrar a sessão.
                                                </p>
                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="voltarParaEdicaoPesagem()"
                                                aria-label="Voltar para edição">

                                                &times;

                                        </button>

                                </div>

                                <div class="modal-body modal-body-conferencia-pesagem">

                                        <section class="resumo-dados-pesagem">

                                                <div class="dado-conferencia-pesagem">

                                                        <small>Data da pesagem</small>

                                                        <strong id="conferenciaDataPesagem"></strong>

                                                </div>

                                                <div class="dado-conferencia-pesagem">

                                                        <small>Animais selecionados</small>

                                                        <strong id="conferenciaQuantidadePesagem"></strong>

                                                </div>

                                                <div class="dado-conferencia-pesagem">

                                                        <small>Peso total</small>

                                                        <strong id="conferenciaPesoTotal"></strong>

                                                </div>

                                                <div class="dado-conferencia-pesagem">

                                                        <small>Peso médio</small>

                                                        <strong id="conferenciaPesoMedio"></strong>

                                                </div>

                                        </section>

                                        <section class="tabela-conferencia-pesagem">

                                                <h4>Pesagens a registrar</h4>

                                                <div class="tabela-animais-pesagem">

                                                        <table>

                                                                <thead>
                                                                        <tr>
                                                                                <th>Animal</th>
                                                                                <th>Brinco</th>
                                                                                <th>Fase</th>
                                                                                <th>Peso informado</th>
                                                                        </tr>
                                                                </thead>

                                                                <tbody id="listaConferenciaPesagem">
                                                                </tbody>

                                                        </table>

                                                </div>

                                        </section>

                                        <div class="observacoes-conferencia-pesagem">

                                                <strong>Observações:</strong>

                                                <p id="conferenciaObservacoesPesagem">
                                                        Nenhuma observação informada.
                                                </p>

                                        </div>

                                </div>

                                <div class="modal-footer">

                                        <button
                                                type="button"
                                                class="btn-cancelar"
                                                onclick="voltarParaEdicaoPesagem()">

                                                Voltar para edição

                                        </button>

                                        <button
                                                type="button"
                                                class="btn-salvar"
                                                onclick="confirmarPesagem()">

                                                Confirmar e registrar

                                        </button>

                                </div>

                        </div>

                </div>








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








                <!-- SCRIPTS-->

                <script>
                        function abrirModalPerfil() {
                                document.getElementById('modalPerfil').classList.add('active');
                        }

                        function fecharModalPerfil() {
                                document.getElementById('modalPerfil').classList.remove('active');
                        }



                        // Fecha os modais desta página ao clicar no fundo escuro.
                        // Cliques dentro do conteúdo do modal não o fecham.
                        document.querySelectorAll('.modal-overlay').forEach(function(overlay) {
                                overlay.addEventListener('click', function(event) {
                                        if (event.target !== overlay || !overlay.classList.contains('active')) {
                                                return;
                                        }

                                        if (overlay.id === 'modalRegistrarPesagem') {
                                                fecharModalRegistrarPesagem();
                                                return;
                                        }

                                        // Na conferência, volta a ocultar também a janela anterior.
                                        if (overlay.id === 'modalConferenciaPesagem') {
                                                overlay.classList.remove('active');
                                                overlay.setAttribute('aria-hidden', 'true');
                                                document.getElementById('modalRegistrarPesagem')?.classList.remove('active');
                                                document.getElementById('modalRegistrarPesagem')?.setAttribute('aria-hidden', 'true');
                                                document.body.style.overflow = '';
                                                return;
                                        }

                                        overlay.classList.remove('active');
                                        overlay.setAttribute('aria-hidden', 'true');
                                });
                        });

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



                        const dadosFases = <?php
                                                echo json_encode(
                                                        $dadosFases,
                                                        JSON_HEX_TAG |
                                                                JSON_HEX_APOS |
                                                                JSON_HEX_AMP |
                                                                JSON_HEX_QUOT
                                                );
                                                ?>;

                        const dadosFuncoes = <?php
                                                echo json_encode(
                                                        $dadosFuncoes,
                                                        JSON_HEX_TAG |
                                                                JSON_HEX_APOS |
                                                                JSON_HEX_AMP |
                                                                JSON_HEX_QUOT
                                                );
                                                ?>;


                        // Primeiro gráfico: quantidade por fase

                        const canvasFases = document.getElementById('graficoFases');

                        // Primeiro gráfico: quantidade por fase.
                        if (canvasFases) {

                                const graficoFases = new Chart(canvasFases, {

                                        type: 'bar',

                                        data: {
                                                labels: dadosFases.labels,

                                                datasets: [{
                                                        label: 'Quantidade de animais',
                                                        data: dadosFases.valores,
                                                        backgroundColor: '#619b50',
                                                        borderRadius: 5,
                                                        maxBarThickness: 32
                                                }]
                                        },

                                        options: {
                                                indexAxis: 'y',
                                                responsive: true,
                                                maintainAspectRatio: false,

                                                plugins: {
                                                        legend: {
                                                                display: false
                                                        }
                                                },

                                                scales: {
                                                        x: {
                                                                beginAtZero: true,
                                                                ticks: {
                                                                        precision: 0
                                                                }
                                                        },

                                                        y: {
                                                                grid: {
                                                                        display: false
                                                                }
                                                        }
                                                }
                                        }
                                });
                        }


                        // Segundo gráfico: quantidade por função.
                        const canvasFuncoes = document.getElementById('graficoFuncoes');

                        if (canvasFuncoes) {

                                const graficoFuncoes = new Chart(canvasFuncoes, {

                                        type: 'doughnut',

                                        data: {
                                                labels: dadosFuncoes.labels,

                                                datasets: [{
                                                        data: dadosFuncoes.valores,

                                                        backgroundColor: [
                                                                '#347f2a',
                                                                '#75a863',
                                                                '#c5d9bc',
                                                                '#b7bec4'
                                                        ],

                                                        borderWidth: 2,
                                                        borderColor: '#ffffff',
                                                        hoverOffset: 5
                                                }]
                                        },

                                        options: {
                                                responsive: true,
                                                maintainAspectRatio: false,
                                                cutout: '65%',

                                                plugins: {
                                                        legend: {
                                                                position: 'bottom',

                                                                labels: {
                                                                        usePointStyle: true,
                                                                        pointStyle: 'circle',
                                                                        padding: 30,

                                                                        font: {
                                                                                size: 14
                                                                        }
                                                                }
                                                        },

                                                        tooltip: {
                                                                callbacks: {
                                                                        label: function(context) {
                                                                                const quantidade = context.parsed;

                                                                                return context.label + ': ' + quantidade;
                                                                        }
                                                                }
                                                        }
                                                }
                                        }
                                });
                        }




                        function filtrarBovinos() {

                                const tabela = document.getElementById('tabelaBovinos');

                                // Se não houver tabela, não há linhas a filtrar.
                                if (!tabela) {
                                        return;
                                }

                                const pesquisa = document
                                        .getElementById('pesquisaBovinos')
                                        .value
                                        .trim()
                                        .toLocaleLowerCase('pt-BR');

                                const faseSelecionada =
                                        document.getElementById('filtroFase').value;

                                const funcaoSelecionada =
                                        document.getElementById('filtroFuncao').value;

                                const statusSelecionado =
                                        document.getElementById('filtroReprodutivo').value;


                                const loteSelecionado =
                                        document.getElementById('filtroLote').value;

                                const linhas = tabela.querySelectorAll('.linha-bovino');



                                let quantidadeVisivel = 0;

                                linhas.forEach(function(linha) {

                                        const lote = linha.dataset.lote || '';

                                        const nome = (linha.dataset.nome || '')
                                                .toLocaleLowerCase('pt-BR');

                                        const brinco = (linha.dataset.brinco || '')
                                                .toLocaleLowerCase('pt-BR');

                                        const fase = linha.dataset.fase || '';
                                        const funcao = linha.dataset.funcao || '';
                                        const status = linha.dataset.reprodutivo || '';

                                        // Pesquisa por nome ou brinco.
                                        const correspondePesquisa =
                                                nome.includes(pesquisa) ||
                                                brinco.toLocaleLowerCase('pt-BR').includes(pesquisa);

                                        // Filtros por categoria.
                                        const correspondeFase =
                                                faseSelecionada === '' ||
                                                fase === faseSelecionada;

                                        const correspondeFuncao =
                                                funcaoSelecionada === '' ||
                                                funcao === funcaoSelecionada;

                                        const correspondeStatus =
                                                statusSelecionado === '' ||
                                                status === statusSelecionado;

                                        const correspondeLote =
                                                loteSelecionado === '' ||
                                                lote === loteSelecionado;



                                        // A linha precisa atender a todos os critérios.
                                        const correspondeTudo =
                                                correspondePesquisa &&
                                                correspondeFase &&
                                                correspondeFuncao &&
                                                correspondeStatus &&
                                                correspondeLote;


                                        linha.style.display = correspondeTudo ? '' : 'none';

                                        if (correspondeTudo) {
                                                quantidadeVisivel++;
                                        }
                                });

                                // Mostra uma mensagem se nenhum animal corresponder.
                                const mensagem = document.getElementById('nenhumResultado');

                                if (mensagem) {
                                        mensagem.style.display =
                                                quantidadeVisivel === 0 ? 'table-row' : 'none';
                                }

                                // Atualiza a quantidade exibida na tela.
                                const contador = document.getElementById('contadorBovinos');

                                if (contador) {
                                        contador.textContent =
                                                quantidadeVisivel +
                                                (quantidadeVisivel === 1 ? ' bovino' : ' bovinos');
                                }
                        }


                        const bovinosDados = <?php
                                                echo json_encode(
                                                        $bovinosProp,
                                                        JSON_HEX_TAG |
                                                                JSON_HEX_APOS |
                                                                JSON_HEX_AMP |
                                                                JSON_HEX_QUOT
                                                );
                                                ?>;



                        const urlHistoricoPeso = <?php
                                                        echo json_encode(
                                                                BASE_URL . '/controller/bovinos.php',
                                                                JSON_HEX_TAG |
                                                                        JSON_HEX_APOS |
                                                                        JSON_HEX_AMP |
                                                                        JSON_HEX_QUOT
                                                        );
                                                        ?>;


                        let modoEdicaoBovino = false;

                        function abrirModalBovino(id) {

                                const bovino = bovinosDados.find(function(item) {
                                        return Number(item.id) === Number(id);
                                });

                                if (!bovino) {
                                        console.error('Bovino não encontrado:', id);
                                        return;
                                }

                                // Preenche os campos com as informações do animal.
                                document.getElementById('detalheNome').value =
                                        bovino.nome ?? '';

                                document.getElementById('detalheBrinco').value =
                                        bovino.brinco ?? '';

                                document.getElementById('detalheRaca').value =
                                        bovino.raca ?? '';

                                document.getElementById('detalheSexo').value =
                                        bovino.sexo ?? '';

                                document.getElementById('detalheFase').value =
                                        bovino.fase ?? '';

                                document.getElementById('detalheDataNasc').value =
                                        bovino.data_nasc ?? '';

                                document.getElementById('detalheLocalNascimento').value =
                                        bovino.local_nascimento ?? '';

                                document.getElementById('detalheFuncao').value =
                                        bovino.funcao ?? '';

                                document.getElementById('detalheReprodutivo').value =
                                        bovino.status_reprodutivo ?? '';

                                document.getElementById('detalheFertilidade').value =
                                        bovino.fertilidade ?? '';

                                document.getElementById('detalheMetodoNascimento').value =
                                        bovino.metodo_nascimento ?? '';

                                document.getElementById('detalheOrigem').value =
                                        bovino.origem ?? '';

                                document.getElementById('detalheLote').value =
                                        bovino.id_lote ?? '';

                                document.getElementById('detalhePai').value =
                                        bovino.brinco_pai ?? 'Não informado';

                                document.getElementById('detalheMae').value =
                                        bovino.brinco_mae ?? 'Não informado';

                                document.getElementById('detalheEstado').value =
                                        bovino.estado ?? '';

                                // Exibe o modal.
                                document.getElementById('modalDetalhesBovino')
                                        .classList.add('active');

                                carregarHistoricoPeso(bovino.id);

                                document.getElementById('idBovinoForm').value = bovino.id;

                                document.getElementById('acaoBovino').value = 'editar';

                                // Sempre inicia no modo de consulta.
                                modoEdicaoBovino = false;
                                definirCamposBovino(true);
                        }


                        function definirCamposBovino(bloqueados) {

                                document.querySelectorAll(
                                        '#modalDetalhesBovino .campo-editavel'
                                ).forEach(function(campo) {
                                        campo.disabled = bloqueados;
                                });
                        }




                        function alternarEdicaoBovino() {

                                // Primeiro clique: liberar os campos.
                                if (!modoEdicaoBovino) {

                                        modoEdicaoBovino = true;

                                        definirCamposBovino(false);

                                        document.getElementById('btnEditarBovino').textContent =
                                                'Salvar alterações';

                                        return;
                                }

                                // Segundo clique: enviar o formulário ao controller.
                                document.getElementById('formEditarBovino').requestSubmit();
                        }



                        function fecharModalBovino() {

                                document.getElementById('modalDetalhesBovino')
                                        .classList.remove('active');

                                // Ao fechar, não deixamos o próximo animal
                                // abrir com os campos liberados.
                                modoEdicaoBovino = false;

                                definirCamposBovino(true);

                                document.getElementById('btnEditarBovino').textContent =
                                        'Editar';
                        }


                        function desativarBovino() {

                                const id = document.getElementById('idBovinoForm').value;

                                if (!id) {
                                        alert('Não foi possível identificar o bovino.');
                                        return;
                                }

                                const confirmar = confirm(
                                        'Deseja excluir este bovino da listagem ativa?\n\n' +
                                        'O registro e o histórico serão mantidos, mas o animal será desativado.'
                                );

                                if (!confirmar) {
                                        return;
                                }

                                // Muda a ação do formulário.
                                document.getElementById('acaoBovino').value = 'desativar';

                                // Envia somente o que é necessário para a operação.
                                // Não executa a validação HTML dos campos de edição.
                                document.getElementById('formEditarBovino').submit();
                        }


                        modoEdicaoBovino = false;

                        definirCamposBovino(true);

                        document.getElementById('btnEditarBovino').textContent = 'Editar';

                        function abrirModalNovoLote() {
                                document.getElementById('modalNovoLote')
                                        .classList.add('active');

                                document.getElementById('nomeNovoLote').focus();
                        }

                        function fecharModalNovoLote() {
                                document.getElementById('modalNovoLote')
                                        .classList.remove('active');
                        }


                        function abrirModalNovoBovino() {
                                const modal = document.getElementById('modalNovoBovino');
                                const formulario = document.getElementById('formNovoBovino');

                                formulario.reset();

                                modal.classList.add('active');

                                document.getElementById('novoBrinco').focus();
                        }

                        function fecharModalNovoBovino() {
                                document.getElementById('modalNovoBovino')
                                        .classList.remove('active');
                        }





                        function escaparHTMLPeso(valor) {
                                return String(valor ?? '').replace(/[&<>"']/g, function(caractere) {
                                        return {
                                                '&': '&amp;',
                                                '<': '&lt;',
                                                '>': '&gt;',
                                                '"': '&quot;',
                                                "'": '&#039;'
                                        } [caractere];
                                });
                        }

                        function formatarDataPeso(data) {

                                if (!data) {
                                        return 'Não informada';
                                }

                                const partes = String(data).substring(0, 10).split('-');

                                if (partes.length !== 3) {
                                        return data;
                                }

                                return `${partes[2]}/${partes[1]}/${partes[0]}`;
                        }

                        function formatarValorPeso(valor) {

                                return Number(valor).toLocaleString('pt-BR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                });
                        }

                        async function carregarHistoricoPeso(idBovino) {

                                const painel = document.getElementById('historicoPesoConteudo');

                                if (!painel) {
                                        console.error(
                                                'Elemento historicoPesoConteudo não encontrado dentro do modal de detalhes.'
                                        );
                                        return;
                                }

                                painel.innerHTML = `
        <div class="historico-peso-carregando">
            Carregando histórico de pesagens...
        </div>
    `;

                                try {

                                        const url = new URL(urlHistoricoPeso, window.location.origin);

                                        url.searchParams.set('acao', 'historico_peso');
                                        url.searchParams.set('id_bovino', idBovino);

                                        const resposta = await fetch(url.toString(), {
                                                method: 'GET',
                                                credentials: 'same-origin',
                                                headers: {
                                                        'Accept': 'application/json'
                                                }
                                        });

                                        const resultado = await resposta.json();

                                        if (!resposta.ok || !resultado.sucesso) {
                                                throw new Error(resultado.mensagem || 'Erro ao consultar pesagens.');
                                        }

                                        const historico = resultado.historico || [];

                                        if (historico.length === 0) {

                                                painel.innerHTML = `
                <div class="historico-peso-vazio">
                    <strong>Nenhuma pesagem registrada.</strong>
                    <p>As pesagens realizadas para este animal aparecerão aqui.</p>
                </div>
            `;

                                                return;
                                        }

                                        const ultimaPesagem = historico[0];

                                        let html = `
            <div class="historico-peso-ultima">
                <span>Última pesagem registrada</span>

                <strong>
                    ${formatarValorPeso(ultimaPesagem.peso_registrado)}
                    ${escaparHTMLPeso(ultimaPesagem.unidade_medida)}
                </strong>

                <small>
                    ${formatarDataPeso(ultimaPesagem.data_pesagem)}
                </small>
            </div>

            <div class="historico-peso-lista">
        `;

                                        historico.forEach(function(item) {

                                                html += `
                <article class="historico-peso-item">

                    <div class="historico-peso-item-cabecalho">

                        <strong>
                            ${formatarValorPeso(item.peso_registrado)}
                            ${escaparHTMLPeso(item.unidade_medida)}
                        </strong>

                        <small>
                            ${formatarDataPeso(item.data_pesagem)}
                        </small>

                    </div>

                    <small>
                        Fase: ${escaparHTMLPeso(item.fase)}
                    </small>

                    ${
                        item.observacoes
                            ? `<p class="historico-peso-observacao">
                                ${escaparHTMLPeso(item.observacoes)}
                               </p>`
                            : ''
                    }

                </article>
            `;

                                        });

                                        html += '</div>';

                                        painel.innerHTML = html;

                                } catch (erro) {

                                        console.error('Erro no histórico de peso:', erro);

                                        painel.innerHTML = `
            <div class="historico-peso-vazio">
                Não foi possível carregar o histórico de pesagens.
            </div>
        `;
                                }
                        }






                        // =====================================================
                        // REGISTRO COLETIVO DE PESAGEM
                        // =====================================================

                        const modalRegistrarPesagem = document.getElementById(
                                'modalRegistrarPesagem'
                        );

                        const modalConferenciaPesagem = document.getElementById(
                                'modalConferenciaPesagem'
                        );

                        const formRegistrarPesagens = document.getElementById(
                                'formRegistrarPesagens'
                        );

                        const selecionarTodosPesagem = document.getElementById(
                                'selecionarTodosPesagem'
                        );

                        function normalizarPesquisaPesagem(texto) {

                                return texto
                                        .toLocaleLowerCase('pt-BR')
                                        .normalize('NFD')
                                        .replace(/[\u0300-\u036f]/g, '');
                        }

                        function formatarPesoSessao(valor) {

                                return Number(valor).toLocaleString('pt-BR', {
                                        minimumFractionDigits: 2,
                                        maximumFractionDigits: 2
                                }) + ' kg';
                        }

                        function dataAtualPesagem() {

                                const agora = new Date();

                                const ano = agora.getFullYear();
                                const mes = String(agora.getMonth() + 1).padStart(2, '0');
                                const dia = String(agora.getDate()).padStart(2, '0');

                                return `${ano}-${mes}-${dia}`;
                        }

                        function abrirModalRegistrarPesagem() {

                                if (!modalRegistrarPesagem || !formRegistrarPesagens) {
                                        return;
                                }

                                formRegistrarPesagens.reset();

                                document.getElementById('dataPesagem').value =
                                        dataAtualPesagem();

                                document.getElementById('pesquisaAnimaisPesagem').value = '';

                                document.querySelectorAll('.linha-animal-pesagem').forEach(
                                        function(linha) {

                                                linha.hidden = false;

                                                const checkbox = linha.querySelector(
                                                        '.js-selecionar-pesagem'
                                                );

                                                const campoPeso = linha.querySelector(
                                                        '.js-peso-animal'
                                                );

                                                checkbox.checked = false;

                                                campoPeso.value = '';
                                                campoPeso.disabled = true;
                                                campoPeso.required = false;
                                        }
                                );

                                document.getElementById(
                                        'limparPesquisaPesagem'
                                ).hidden = true;

                                atualizarResumoPesagem();
                                sincronizarSelecionarTodosPesagem();

                                modalRegistrarPesagem.classList.add('active');
                                modalRegistrarPesagem.setAttribute('aria-hidden', 'false');

                                document.body.style.overflow = 'hidden';
                        }

                        function fecharModalRegistrarPesagem() {

                                modalRegistrarPesagem.classList.remove('active');
                                modalRegistrarPesagem.setAttribute('aria-hidden', 'true');

                                document.body.style.overflow = '';
                        }

                        function atualizarSelecaoPesagem(checkbox) {

                                const linha = checkbox.closest('.linha-animal-pesagem');

                                const campoPeso = linha.querySelector('.js-peso-animal');

                                campoPeso.disabled = !checkbox.checked;
                                campoPeso.required = checkbox.checked;

                                if (!checkbox.checked) {
                                        campoPeso.value = '';
                                }

                                atualizarResumoPesagem();
                                sincronizarSelecionarTodosPesagem();
                        }

                        function atualizarResumoPesagem() {

                                let quantidade = 0;
                                let total = 0;

                                document.querySelectorAll('.linha-animal-pesagem').forEach(
                                        function(linha) {

                                                const checkbox = linha.querySelector(
                                                        '.js-selecionar-pesagem'
                                                );

                                                const campoPeso = linha.querySelector(
                                                        '.js-peso-animal'
                                                );

                                                if (!checkbox.checked) {
                                                        return;
                                                }

                                                quantidade++;

                                                total += Number(campoPeso.value) || 0;
                                        }
                                );

                                document.getElementById(
                                        'quantidadeAnimaisPesagem'
                                ).textContent = quantidade;

                                document.getElementById(
                                        'pesoTotalSessao'
                                ).textContent = formatarPesoSessao(total);
                        }

                        function sincronizarSelecionarTodosPesagem() {

                                const linhasVisiveis = [
                                        ...document.querySelectorAll('.linha-animal-pesagem')
                                ].filter(function(linha) {
                                        return !linha.hidden;
                                });

                                const checkboxes = linhasVisiveis.map(function(linha) {
                                        return linha.querySelector('.js-selecionar-pesagem');
                                });

                                const selecionados = checkboxes.filter(
                                        checkbox => checkbox.checked
                                ).length;

                                selecionarTodosPesagem.checked =
                                        checkboxes.length > 0 &&
                                        selecionados === checkboxes.length;

                                selecionarTodosPesagem.indeterminate =
                                        selecionados > 0 &&
                                        selecionados < checkboxes.length;
                        }

                        // Seleção individual.
                        document.querySelectorAll('.js-selecionar-pesagem').forEach(
                                function(checkbox) {

                                        checkbox.addEventListener('change', function() {
                                                atualizarSelecaoPesagem(this);
                                        });

                                }
                        );

                        // Atualização dos valores.
                        document.querySelectorAll('.js-peso-animal').forEach(
                                function(campo) {

                                        campo.addEventListener('input', atualizarResumoPesagem);

                                }
                        );

                        // Selecionar todos os animais visíveis.
                        selecionarTodosPesagem.addEventListener(
                                'change',
                                function() {

                                        const selecionar = this.checked;

                                        document.querySelectorAll('.linha-animal-pesagem').forEach(
                                                function(linha) {

                                                        if (linha.hidden) {
                                                                return;
                                                        }

                                                        const checkbox = linha.querySelector(
                                                                '.js-selecionar-pesagem'
                                                        );

                                                        checkbox.checked = selecionar;

                                                        atualizarSelecaoPesagem(checkbox);
                                                }
                                        );

                                        sincronizarSelecionarTodosPesagem();
                                }
                        );

                        // Pesquisa por nome ou brinco.
                        const pesquisaAnimaisPesagem = document.getElementById(
                                'pesquisaAnimaisPesagem'
                        );

                        const limparPesquisaPesagem = document.getElementById(
                                'limparPesquisaPesagem'
                        );

                        function filtrarAnimaisPesagem() {

                                const termo = normalizarPesquisaPesagem(
                                        pesquisaAnimaisPesagem.value.trim()
                                );

                                document.querySelectorAll('.linha-animal-pesagem').forEach(
                                        function(linha) {

                                                const identificacao = normalizarPesquisaPesagem(
                                                        linha.dataset.pesquisa || ''
                                                );

                                                linha.hidden = !identificacao.includes(termo);
                                        }
                                );

                                limparPesquisaPesagem.hidden = termo === '';

                                sincronizarSelecionarTodosPesagem();
                        }

                        pesquisaAnimaisPesagem.addEventListener(
                                'input',
                                filtrarAnimaisPesagem
                        );

                        limparPesquisaPesagem.addEventListener(
                                'click',
                                function() {

                                        pesquisaAnimaisPesagem.value = '';

                                        filtrarAnimaisPesagem();

                                        pesquisaAnimaisPesagem.focus();
                                }
                        );

                        // =====================================================
                        // SEGUNDO MODAL: CONFERÊNCIA
                        // =====================================================

                        function abrirConferenciaPesagem() {

                                if (!formRegistrarPesagens.reportValidity()) {
                                        return;
                                }

                                const linhasSelecionadas = [
                                        ...document.querySelectorAll('.linha-animal-pesagem')
                                ].filter(function(linha) {

                                        return linha.querySelector(
                                                '.js-selecionar-pesagem'
                                        ).checked;

                                });

                                if (linhasSelecionadas.length === 0) {

                                        alert('Selecione pelo menos um animal para a pesagem.');

                                        return;
                                }

                                const tbody = document.getElementById(
                                        'listaConferenciaPesagem'
                                );

                                tbody.replaceChildren();

                                let total = 0;

                                for (const linha of linhasSelecionadas) {

                                        const campoPeso = linha.querySelector('.js-peso-animal');

                                        const peso = Number(campoPeso.value);

                                        if (
                                                !Number.isFinite(peso) ||
                                                peso <= 0 ||
                                                peso > 999999.99
                                        ) {

                                                campoPeso.reportValidity();
                                                campoPeso.focus();

                                                return;
                                        }

                                        const nome = linha.querySelector(
                                                '.identificacao-animal-pesagem strong'
                                        ).textContent.trim();

                                        const brincoTexto = linha.querySelector(
                                                '.identificacao-animal-pesagem small'
                                        ).textContent.trim();

                                        const brinco = brincoTexto.replace(
                                                /^Brinco:\s*/i,
                                                ''
                                        );

                                        const fase = linha.children[2].textContent.trim();

                                        total += peso;

                                        const tr = document.createElement('tr');

                                        [
                                                nome,
                                                brinco,
                                                fase,
                                                formatarPesoSessao(peso)
                                        ].forEach(function(valor) {

                                                const td = document.createElement('td');

                                                td.textContent = valor;

                                                tr.appendChild(td);

                                        });

                                        tbody.appendChild(tr);
                                }

                                const data = document.getElementById('dataPesagem').value;

                                const partesData = data.split('-');

                                document.getElementById(
                                                'conferenciaDataPesagem'
                                        ).textContent = partesData.length === 3 ?
                                        `${partesData[2]}/${partesData[1]}/${partesData[0]}` :
                                        data;

                                document.getElementById(
                                        'conferenciaQuantidadePesagem'
                                ).textContent = linhasSelecionadas.length;

                                document.getElementById(
                                        'conferenciaPesoTotal'
                                ).textContent = formatarPesoSessao(total);

                                document.getElementById(
                                        'conferenciaPesoMedio'
                                ).textContent = formatarPesoSessao(
                                        total / linhasSelecionadas.length
                                );

                                const observacoes = document.getElementById(
                                        'observacoesPesagem'
                                ).value.trim();

                                document.getElementById(
                                                'conferenciaObservacoesPesagem'
                                        ).textContent = observacoes ||
                                        'Nenhuma observação informada.';

                                modalRegistrarPesagem.classList.remove('active');

                                modalRegistrarPesagem.setAttribute('aria-hidden', 'true');

                                modalConferenciaPesagem.classList.add('active');

                                modalConferenciaPesagem.setAttribute('aria-hidden', 'false');
                        }

                        function voltarParaEdicaoPesagem() {

                                modalConferenciaPesagem.classList.remove('active');

                                modalConferenciaPesagem.setAttribute('aria-hidden', 'true');

                                modalRegistrarPesagem.classList.add('active');

                                modalRegistrarPesagem.setAttribute('aria-hidden', 'false');
                        }

                        function confirmarPesagem() {

                                if (!formRegistrarPesagens) {
                                        return;
                                }

                                formRegistrarPesagens.requestSubmit();
                        }
                </script>

</body>

</html>