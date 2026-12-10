<?php

require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/Bovinos.php';
require_once __DIR__ . '/../model/Reproducao.php';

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
$usuarioId = (int) get_current_user_id();

// Dados do usuário.
$stmt = $conn->prepare("
   SELECT nome, email, cpf, telefone, foto
    FROM usuario
    WHERE id = ?
");

$stmt->execute([$usuarioId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
        header('Location: ' . BASE_URL . '/view/login.php');
        exit;
}

// O registro de parto precisa consultar os lotes.
// Isso não significa que Reprodução dependa da página Bovinos.
$bovinos = new bovinos($conn);
$lotesUsuario = $bovinos->lotesDoUsuario($usuarioId);

// Model próprio da Reprodução.
$reproducao = new Reproducao($conn);

$femeasDisponiveis = $reproducao->listarFemeasParaProcedimento($usuarioId);
$tourosDisponiveis = $reproducao->listarTouros($usuarioId);

// Filtro.
$filtroReproducao = $_GET['filtro_reproducao'] ?? 'todas';

$filtrosPermitidos = [
        'todas',
        'aguardando',
        'prenha',
        'seca'
];

if (
        !is_string($filtroReproducao) ||
        !in_array($filtroReproducao, $filtrosPermitidos, true)
) {
        $filtroReproducao = 'todas';
}

// Pesquisa.
$pesquisaReproducao = $_GET['pesquisa_reproducao'] ?? '';

if (!is_string($pesquisaReproducao)) {
        $pesquisaReproducao = '';
}

$pesquisaReproducao = substr(
        trim($pesquisaReproducao),
        0,
        100
);

// Consultas da Reprodução.
$contagensReproducao = $reproducao->obterContagemFiltros(
        $usuarioId,
        $pesquisaReproducao
);

$femeasReproducao = $reproducao->listarFemeas(
        $usuarioId,
        $filtroReproducao,
        $pesquisaReproducao
);

$procedimentosPendentes = $reproducao->listarProcedimentos(
        $usuarioId,
        'aguardando'
);

$gestacoesParaParto = $reproducao->listarGestacoesParaParto(
        $usuarioId
);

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
        <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssReproducao.css">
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
                                <li><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
                                <li><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
                                <li class="active"><a href="<?php echo BASE_URL; ?>/view/reproducao.php">Reprodução</a></li>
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

                <br>


                <!-- Acompanhamento reprodutivo das fêmeas -->
                <!-- Acompanhamento reprodutivo -->
                <section class="card-box card-acompanhamento-reproducao">

                        <div class="card-header-flex">
                                <div>
                                        <h3>Acompanhamento reprodutivo</h3>
                                      
                                </div>


                                <!-- Botoes de Cadastro-->
                                <div class="reproducao-cabecalho-acoes">


                                        <span class="reproducao-disponiveis">
                                                <?php echo count($femeasDisponiveis); ?>
                                                fêmeas disponíveis
                                        </span>
                                        <button
                                                type="button"
                                                class="botao-padrao"
                                                onclick="abrirModalRegistrarParto()">

                                                + Registrar parto

                                        </button>

                                        <?php if (!empty($femeasDisponiveis)): ?>

                                                <button
                                                        type="button"
                                                        class="botao-padrao reproducao-botao-cadastro"
                                                        onclick="abrirModalNovoProcedimento()">

                                                        + Registrar procedimento

                                                </button>

                                        <?php endif; ?>

                                </div>
                        </div>

                        <?php
                        $filtrosReproducaoUI = [
                                'todas' => 'Todas',
                                'aguardando' => 'Aguardando confirmação',
                                'prenha' => 'Prenhas confirmadas',
                                'seca' => 'Período de secagem'
                        ];
                        ?>

                        <!-- Pastinhas -->
                        <nav class="reproducao-fichas">

                                <?php foreach ($filtrosReproducaoUI as $chave => $rotulo): ?>

                                        <?php
                                        $parametrosFiltro = [

                                                'filtro_reproducao' => $chave
                                        ];

                                        if ($pesquisaReproducao !== '') {
                                                $parametrosFiltro['pesquisa_reproducao'] = $pesquisaReproducao;
                                        }

                                        $urlFiltro = BASE_URL . '/view/reproducao.php?' .
                                                http_build_query($parametrosFiltro);
                                        ?>

                                        <a
                                                href="<?php echo htmlspecialchars($urlFiltro, ENT_QUOTES, 'UTF-8'); ?>"
                                                class="reproducao-ficha <?php echo $filtroReproducao === $chave ? 'ativa' : ''; ?>">

                                                <?php echo $rotulo; ?>

                                                <span class="reproducao-ficha-contagem">
                                                        <?php echo $contagensReproducao[$chave] ?? 0; ?>
                                                </span>

                                        </a>

                                <?php endforeach; ?>

                        </nav>

                        <!-- Pesquisa -->
                        <form
                                method="GET"
                                action="<?php echo BASE_URL; ?>/view/reproducao.php"
                                class="reproducao-filtros">



                                <input
                                        type="hidden"
                                        name="filtro_reproducao"
                                        value="<?php echo htmlspecialchars($filtroReproducao, ENT_QUOTES, 'UTF-8'); ?>">

                                <label class="reproducao-campo-pesquisa">
                                        <span>Pesquisar vaca</span>

                                        <input
                                                type="search"
                                                name="pesquisa_reproducao"
                                                placeholder="Digite o nome ou brinco..."
                                                value="<?php echo htmlspecialchars($pesquisaReproducao, ENT_QUOTES, 'UTF-8'); ?>">
                                </label>

                                <button type="submit" class="botao-padrao">
                                        Pesquisar
                                </button>

                        </form>

                        <?php if (empty($femeasReproducao)): ?>

                                <p>Nenhuma vaca encontrada neste filtro.</p>

                        <?php else: ?>

                                <?php
                                $tiposProcedimento = [
                                        'inseminacao' => 'Inseminação artificial',
                                        'monta_natural' => 'Monta natural'
                                ];

                                $situacoesReproducao = [
                                        'aguardando' => 'Aguardando diagnóstico',
                                        'prenha' => 'Prenhez confirmada',
                                        'periodo_seco' => 'Período de secagem',
                                        'parto_atrasado' => 'Parto previsto atrasado'
                                ];
                                ?>

                                <div class="tabela-bovinos-container">

                                        <table class="tabela-bovinos tabela-reproducao">

                                                <thead>
                                                        <tr>
                                                                <th>Animal</th>
                                                                <th>Lote</th>
                                                                <th>Procedimento</th>
                                                                <th>Data</th>
                                                                <th>Situação</th>
                                                                <th>Próximo parto</th>
                                                                <th>Secagem prevista</th>
                                                                <th>Ações</th>
                                                        </tr>
                                                </thead>

                                                <tbody>

                                                        <?php foreach ($femeasReproducao as $femea): ?>

                                                                <?php
                                                                $gestacaoConfirmada = !empty($femea['id_gestacao_confirmada']);

                                                                $aguardando = !$gestacaoConfirmada &&
                                                                        !empty($femea['id_procedimento_pendente']);

                                                                $tipoProcedimento = $gestacaoConfirmada
                                                                        ? ($femea['tipo_procedimento_confirmado'] ?? '')
                                                                        : ($femea['tipo_procedimento_pendente'] ?? '');

                                                                $dataProcedimento = $gestacaoConfirmada
                                                                        ? ($femea['data_procedimento_confirmado'] ?? '')
                                                                        : ($femea['data_procedimento_pendente'] ?? '');

                                                                $nome = trim($femea['nome'] ?? '');

                                                                $identificacao = ($nome !== '' ? $nome . ' - ' : '')
                                                                        . $femea['brinco'];

                                                                $situacao = $situacoesReproducao[$femea['situacao_reproducao'] ?? ''] ?? 'Não informado';
                                                                ?>

                                                                <tr>

                                                                        <td>
                                                                                <?php echo htmlspecialchars(
                                                                                        $identificacao,
                                                                                        ENT_QUOTES,
                                                                                        'UTF-8'
                                                                                ); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars(
                                                                                        $femea['nome_lote'] ?? 'Sem lote',
                                                                                        ENT_QUOTES,
                                                                                        'UTF-8'
                                                                                ); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars(
                                                                                        $tiposProcedimento[$tipoProcedimento] ?? '',
                                                                                        ENT_QUOTES,
                                                                                        'UTF-8'
                                                                                ); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php
                                                                                echo !empty($dataProcedimento)
                                                                                        ? date('d/m/Y', strtotime($dataProcedimento))
                                                                                        : '';
                                                                                ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php echo htmlspecialchars(
                                                                                        $situacao,
                                                                                        ENT_QUOTES,
                                                                                        'UTF-8'
                                                                                ); ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php
                                                                                echo !empty($femea['data_prevista_parto'])
                                                                                        ? date('d/m/Y', strtotime($femea['data_prevista_parto']))
                                                                                        : '';
                                                                                ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php
                                                                                echo !empty($femea['data_prevista_secagem'])
                                                                                        ? date('d/m/Y', strtotime($femea['data_prevista_secagem']))
                                                                                        : '';
                                                                                ?>
                                                                        </td>

                                                                        <td>
                                                                                <?php if ($aguardando): ?>

                                                                                        <button
                                                                                                type="button"
                                                                                                class="botao-padrao"
                                                                                                onclick="abrirModalConfirmacao(
                                                                                                       <?php echo (int) $femea['id_procedimento_pendente']; ?>, '<?php echo htmlspecialchars(substr($femea['data_procedimento_pendente'], 0, 10), ENT_QUOTES, 'UTF-8'); ?>' )">
                                                                                                Confirmar

                                                                                        </button>





                                                                                <?php endif; ?>
                                                                        </td>

                                                                </tr>

                                                        <?php endforeach; ?>

                                                </tbody>

                                        </table>

                                </div>

                        <?php endif; ?>

                </section>




                <!-- Modal de novo procedimento reprodutivo -->
                <div id="modalNovoProcedimento" class="modal-overlay">

                        <div class="modal-container modal-reproducao">

                                <div class="modal-header">

                                        <div>
                                                <h3>Registrar procedimento</h3>
                                                <p>Informe os dados da inseminação ou monta natural.</p>
                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalNovoProcedimento()">
                                                &times;
                                        </button>

                                </div>

                                <form
                                        id="formNovoProcedimento"
                                        action="<?php echo BASE_URL; ?>/controller/reproducao.php"
                                        method="POST">

                                        <input
                                                type="hidden"
                                                name="acao"
                                                value="criar_procedimento">

                                        <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(
                                                                generateCsrfToken(),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                        ); ?>">

                                        <div class="modal-body">

                                                <div class="campos-reproducao-modal">

                                                        <!-- Seleção da vaca -->
                                                        <!-- Pesquisa da vaca -->
                                                        <div class="campo-modal campo-reproducao-completo">

                                                                <label for="pesquisaVacaProcedimento">
                                                                        Pesquisar vaca *
                                                                </label>

                                                                <input
                                                                        type="search"
                                                                        id="pesquisaVacaProcedimento"
                                                                        placeholder="Digite o nome ou o brinco..."
                                                                        autocomplete="off"
                                                                        required>

                                                                <input
                                                                        type="hidden"
                                                                        id="idVacaProcedimento"
                                                                        name="id_vaca">

                                                                <div
                                                                        id="sugestoesVacaProcedimento"
                                                                        class="lista-sugestoes-vaca"
                                                                        hidden>

                                                                        <?php foreach ($femeasDisponiveis as $femea): ?>

                                                                                <?php
                                                                                $nomeFemea = trim($femea['nome'] ?? '');

                                                                                $identificacao = (
                                                                                        $nomeFemea !== ''
                                                                                        ? $nomeFemea . ' - '
                                                                                        : ''
                                                                                ) . $femea['brinco'] . ' - ' . $femea['raca'];

                                                                                $termoPesquisa = $identificacao . ' ' .
                                                                                        $femea['brinco'] . ' ' .
                                                                                        $femea['raca'];
                                                                                ?>

                                                                                <button
                                                                                        type="button"
                                                                                        class="opcao-vaca-procedimento"
                                                                                        data-id="<?php echo (int) $femea['id']; ?>"
                                                                                        data-label="<?php echo htmlspecialchars($identificacao, ENT_QUOTES, 'UTF-8'); ?>"
                                                                                        data-pesquisa="<?php echo htmlspecialchars($termoPesquisa, ENT_QUOTES, 'UTF-8'); ?>">

                                                                                        <?php echo htmlspecialchars(
                                                                                                $identificacao,
                                                                                                ENT_QUOTES,
                                                                                                'UTF-8'
                                                                                        ); ?>

                                                                                </button>

                                                                        <?php endforeach; ?>

                                                                        <p id="nenhumaVacaProcedimento" hidden>
                                                                                Nenhuma vaca encontrada.
                                                                        </p>

                                                                </div>

                                                                <small>
                                                                        Pesquise pelo nome ou número do brinco e selecione a vaca.
                                                                </small>

                                                        </div>

                                                        <!-- Tipo de procedimento -->
                                                        <div class="campo-modal">

                                                                <label for="tipoProcedimento">
                                                                        Tipo de procedimento *
                                                                </label>

                                                                <select
                                                                        id="tipoProcedimento"
                                                                        name="tipo_procedimento"
                                                                        required>

                                                                        <option value="">
                                                                                Selecione
                                                                        </option>

                                                                        <option value="inseminacao">
                                                                                Inseminação artificial
                                                                        </option>

                                                                        <option value="monta_natural">
                                                                                Monta natural
                                                                        </option>

                                                                </select>

                                                        </div>

                                                        <!-- Data -->
                                                        <div class="campo-modal">

                                                                <label for="dataProcedimento">
                                                                        Data do procedimento *
                                                                </label>

                                                                <input
                                                                        type="date"
                                                                        id="dataProcedimento"
                                                                        name="data_procedimento"
                                                                        max="<?php echo (new DateTimeImmutable(
                                                                                        'today',
                                                                                        new DateTimeZone('America/Sao_Paulo')
                                                                                ))->format('Y-m-d'); ?>"
                                                                        required>

                                                        </div>

                                                        <!-- Pesquisa do touro/reprodutor -->
                                                        <div class="campo-modal campo-reproducao-completo">

                                                                <label for="pesquisaTouroProcedimento">
                                                                        Pesquisar touro / reprodutor (opcional)
                                                                </label>

                                                                <input
                                                                        type="search"
                                                                        id="pesquisaTouroProcedimento"
                                                                        placeholder="Digite o nome ou o brinco do reprodutor..."
                                                                        autocomplete="off">

                                                                <input
                                                                        type="hidden"
                                                                        id="idTouroProcedimento"
                                                                        name="id_touro">

                                                                <div
                                                                        id="sugestoesTouroProcedimento"
                                                                        class="lista-sugestoes-touro"
                                                                        hidden>

                                                                        <button
                                                                                type="button"
                                                                                class="opcao-touro-procedimento opcao-touro-sem-cadastro"
                                                                                data-id=""
                                                                                data-label="Não informar reprodutor"
                                                                                data-pesquisa="">

                                                                                Não informar reprodutor

                                                                        </button>

                                                                        <?php foreach ($tourosDisponiveis as $touro): ?>

                                                                                <?php
                                                                                $nomeTouro = trim($touro['nome'] ?? '');

                                                                                $identificacaoTouro = (
                                                                                        $nomeTouro !== ''
                                                                                        ? $nomeTouro . ' - '
                                                                                        : ''
                                                                                ) . $touro['brinco'];

                                                                                $termoTouro = $identificacaoTouro . ' ' .
                                                                                        $touro['brinco'] . ' ' .
                                                                                        $touro['raca'];
                                                                                ?>

                                                                                <button
                                                                                        type="button"
                                                                                        class="opcao-touro-procedimento"
                                                                                        data-id="<?php echo (int) $touro['id']; ?>"
                                                                                        data-label="<?php echo htmlspecialchars(
                                                                                                                $identificacaoTouro,
                                                                                                                ENT_QUOTES,
                                                                                                                'UTF-8'
                                                                                                        ); ?>"
                                                                                        data-pesquisa="<?php echo htmlspecialchars(
                                                                                                                $termoTouro,
                                                                                                                ENT_QUOTES,
                                                                                                                'UTF-8'
                                                                                                        ); ?>">

                                                                                        <span class="touro-opcao-conteudo">

                                                                                                <strong>
                                                                                                        <?php echo htmlspecialchars(
                                                                                                                $identificacaoTouro,
                                                                                                                ENT_QUOTES,
                                                                                                                'UTF-8'
                                                                                                        ); ?>
                                                                                                </strong>

                                                                                                <small>
                                                                                                        Brinco: <?php echo htmlspecialchars(
                                                                                                                        $touro['brinco'],
                                                                                                                        ENT_QUOTES,
                                                                                                                        'UTF-8'
                                                                                                                ); ?>

                                                                                                        <span>•</span>

                                                                                                        Raça: <?php echo htmlspecialchars(
                                                                                                                        $touro['raca'],
                                                                                                                        ENT_QUOTES,
                                                                                                                        'UTF-8'
                                                                                                                ); ?>
                                                                                                </small>

                                                                                        </span>

                                                                                </button>

                                                                        <?php endforeach; ?>

                                                                        <p id="nenhumTouroProcedimento" hidden>
                                                                                Nenhum reprodutor encontrado.
                                                                        </p>

                                                                </div>

                                                                <small>
                                                                        Selecione um reprodutor cadastrado ou deixe sem informar.
                                                                </small>

                                                        </div>
                                                        <!-- Observações -->
                                                        <div class="campo-modal campo-reproducao-completo">

                                                                <label for="observacoesProcedimento">
                                                                        Observações
                                                                </label>

                                                                <textarea
                                                                        id="observacoesProcedimento"
                                                                        name="observacoes"
                                                                        rows="4"
                                                                        maxlength="5000"
                                                                        placeholder="Informações adicionais sobre o procedimento..."></textarea>

                                                        </div>

                                                </div>

                                        </div>

                                        <div class="modal-footer">

                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalNovoProcedimento()">
                                                        Cancelar
                                                </button>

                                                <button
                                                        type="submit"
                                                        class="btn-salvar">
                                                        Registrar procedimento
                                                </button>

                                        </div>

                                </form>

                        </div>

                </div>






                <!-- Modal de confirmação de prenhez -->
                <div id="modalConfirmarProcedimento" class="modal-overlay">

                        <div class="modal-container modal-reproducao">

                                <div class="modal-header">

                                        <div>
                                                <h3>Confirmar diagnóstico</h3>
                                                <p>Registre o resultado da avaliação reprodutiva.</p>
                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalConfirmacao()">
                                                &times;
                                        </button>

                                </div>

                                <form
                                        id="formConfirmarProcedimento"
                                        action="<?php echo BASE_URL; ?>/controller/reproducao.php"
                                        method="POST">

                                        <input
                                                type="hidden"
                                                name="acao"
                                                value="confirmar_procedimento">

                                        <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(
                                                                generateCsrfToken(),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                        ); ?>">

                                        <input
                                                type="hidden"
                                                name="id_procedimento"
                                                id="idProcedimentoConfirmacao">

                                        <div class="modal-body">

                                                <div class="campos-reproducao-modal">

                                                        <div class="campo-modal campo-reproducao-completo">

                                                                <label for="statusResultado">
                                                                        Resultado do diagnóstico *
                                                                </label>

                                                                <select
                                                                        id="statusResultado"
                                                                        name="status_resultado"
                                                                        required>

                                                                        <option value="">
                                                                                Selecione o resultado
                                                                        </option>

                                                                        <option value="sucesso">
                                                                                Prenhez confirmada
                                                                        </option>

                                                                        <option value="falha">
                                                                                Prenhez não confirmada
                                                                        </option>

                                                                </select>

                                                        </div>

                                                        <div class="campo-modal">

                                                                <label for="dataConfirmacao">
                                                                        Data do diagnóstico *
                                                                </label>

                                                                <input
                                                                        type="date"
                                                                        id="dataConfirmacao"
                                                                        name="data_confirmacao"
                                                                        min=""
                                                                        max="<?php echo (new DateTimeImmutable(
                                                                                        'today',
                                                                                        new DateTimeZone('America/Sao_Paulo')
                                                                                ))->format('Y-m-d'); ?>"
                                                                        required>

                                                        </div>

                                                        <div class="campo-modal">

                                                                <label for="metodoConfirmacao">
                                                                        Método utilizado *
                                                                </label>

                                                                <select
                                                                        id="metodoConfirmacao"
                                                                        name="metodo_confirmacao"
                                                                        required>

                                                                        <option value="">
                                                                                Selecione
                                                                        </option>

                                                                        <option value="ultrassom">
                                                                                Ultrassom
                                                                        </option>

                                                                        <option value="palpacao">
                                                                                Palpação
                                                                        </option>

                                                                        <option value="teste_quimico">
                                                                                Teste químico
                                                                        </option>

                                                                </select>

                                                        </div>

                                                </div>

                                        </div>

                                        <div class="modal-footer">

                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalConfirmacao()">
                                                        Cancelar
                                                </button>

                                                <button
                                                        type="submit"
                                                        class="btn-salvar">
                                                        Salvar diagnóstico
                                                </button>

                                        </div>

                                </form>

                        </div>

                </div>






                <!-- Modal de seleção para registro de parto -->


                <div id="modalRegistrarParto" class="modal-overlay">

                        <div class="modal-container modal-reproducao">

                                <div class="modal-header">
                                        <div>
                                                <h3>Registrar parto</h3>
                                                <p>Selecione a gestação e cadastre as crias.</p>
                                        </div>

                                        <button
                                                type="button"
                                                class="modal-close"
                                                onclick="fecharModalRegistrarParto()">
                                                &times;
                                        </button>
                                </div>

                                <form
                                        id="formRegistrarParto"
                                        action="<?php echo BASE_URL; ?>/controller/reproducao.php"
                                        method="POST">

                                        <input type="hidden" name="acao" value="registrar_parto">

                                        <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo htmlspecialchars(
                                                                generateCsrfToken(),
                                                                ENT_QUOTES,
                                                                'UTF-8'
                                                        ); ?>">

                                        <div class="modal-body">

                                                <h4>Informações do parto</h4>

                                                <div class="campos-bovino-modal">
                                                        <div class="campo-modal campo-reproducao-completo">

                                                                <label for="pesquisaGestacaoParto">
                                                                        Pesquisar vaca / gestação *
                                                                </label>

                                                                <input
                                                                        type="search"
                                                                        id="pesquisaGestacaoParto"
                                                                        placeholder="Digite o nome ou o brinco da vaca..."
                                                                        autocomplete="off"
                                                                        required>

                                                                <input
                                                                        type="hidden"
                                                                        id="idProcedimentoParto"
                                                                        name="id_procedimento">

                                                                <div
                                                                        id="sugestoesGestacaoParto"
                                                                        class="lista-sugestoes-vaca"
                                                                        hidden>

                                                                        <?php foreach ($gestacoesParaParto as $gestacao): ?>

                                                                                <?php
                                                                                $nomeVaca = trim($gestacao['nome_vaca'] ?? '');

                                                                                $identificacaoVaca = (
                                                                                        $nomeVaca !== ''
                                                                                        ? $nomeVaca . ' - '
                                                                                        : ''
                                                                                ) . $gestacao['brinco_vaca'];

                                                                                $nomeTouro = trim($gestacao['nome_touro'] ?? '');

                                                                                $identificacaoTouro = !empty($gestacao['brinco_touro'])
                                                                                        ? (
                                                                                                $nomeTouro !== ''
                                                                                                ? $nomeTouro . ' - '
                                                                                                : ''
                                                                                        ) . $gestacao['brinco_touro']
                                                                                        : 'Não informado';

                                                                                $dataPrevista = !empty($gestacao['data_prevista_parto'])
                                                                                        ? date('d/m/Y', strtotime($gestacao['data_prevista_parto']))
                                                                                        : 'Não informada';

                                                                                $termoGestacao = $identificacaoVaca . ' ' .
                                                                                        $gestacao['brinco_vaca'] . ' ' . $dataPrevista;
                                                                                ?>

                                                                                <button
                                                                                        type="button"
                                                                                        class="opcao-vaca-procedimento opcao-gestacao-parto"
                                                                                        data-id="<?php echo (int) $gestacao['id_procedimento']; ?>"
                                                                                        data-label="<?php echo htmlspecialchars($identificacaoVaca, ENT_QUOTES, 'UTF-8'); ?>"
                                                                                        data-pesquisa="<?php echo htmlspecialchars($termoGestacao, ENT_QUOTES, 'UTF-8'); ?>"
                                                                                        data-mae="<?php echo htmlspecialchars($identificacaoVaca, ENT_QUOTES, 'UTF-8'); ?>"
                                                                                        data-pai="<?php echo htmlspecialchars($identificacaoTouro, ENT_QUOTES, 'UTF-8'); ?>"
                                                                                        data-prevista="<?php echo $dataPrevista; ?>">

                                                                                        <span class="gestacao-opcao-conteudo">

                                                                                                <strong>
                                                                                                        <?php echo htmlspecialchars($identificacaoVaca, ENT_QUOTES, 'UTF-8'); ?>
                                                                                                </strong>

                                                                                                <small>
                                                                                                        Parto previsto: <?php echo $dataPrevista; ?>
                                                                                                </small>

                                                                                        </span>

                                                                                </button>

                                                                        <?php endforeach; ?>

                                                                        <p id="nenhumaGestacaoParto" hidden>
                                                                                Nenhuma gestação encontrada.
                                                                        </p>

                                                                </div>

                                                                <small id="resumoGestacaoParto">
                                                                        Pesquise e selecione uma vaca para visualizar os pais.
                                                                </small>

                                                        </div>

                                                        <div class="campo-modal">
                                                                <label for="dataParto">Data real do parto *</label>

                                                                <input
                                                                        type="date"
                                                                        id="dataParto"
                                                                        name="data_parto"
                                                                        max="<?php echo date('Y-m-d'); ?>"
                                                                        required>
                                                        </div>

                                                        <div class="campo-modal">
                                                                <label for="loteParto">Lote das crias *</label>

                                                                <select
                                                                        id="loteParto"
                                                                        name="id_lote"
                                                                        required>

                                                                        <option value="">Selecione o lote</option>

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

                                                <hr>

                                                <h4>Cadastro das crias</h4>

                                                <div class="campo-modal">
                                                        <label for="quantidadeCrias">
                                                                Quantidade de crias *
                                                        </label>

                                                        <input
                                                                type="number"
                                                                id="quantidadeCrias"
                                                                min="1"
                                                                max="4"
                                                                value="1"
                                                                required>
                                                </div>

                                                <div id="camposCriasParto">

                                                        <?php for ($i = 0; $i < 4; $i++): ?>

                                                                <?php $desabilitado = $i > 0; ?>

                                                                <div
                                                                        class="card-cria-parto"
                                                                        id="cardCriaParto<?php echo $i; ?>"
                                                                        <?php echo $desabilitado ? 'hidden' : ''; ?>>

                                                                        <h4>Cria <?php echo $i + 1; ?></h4>

                                                                        <div class="campos-bovino-modal">

                                                                                <div class="campo-modal">
                                                                                        <label>
                                                                                                Brinco *
                                                                                        </label>

                                                                                        <input
                                                                                                type="text"
                                                                                                name="crias[<?php echo $i; ?>][brinco]"
                                                                                                maxlength="100"
                                                                                                data-obrigatorio="true"
                                                                                                <?php echo $desabilitado ? 'disabled' : ''; ?>>
                                                                                </div>

                                                                                <div class="campo-modal">
                                                                                        <label>
                                                                                                Nome
                                                                                        </label>

                                                                                        <input
                                                                                                type="text"
                                                                                                name="crias[<?php echo $i; ?>][nome]"
                                                                                                maxlength="100"
                                                                                                <?php echo $desabilitado ? 'disabled' : ''; ?>>
                                                                                </div>

                                                                                <div class="campo-modal">
                                                                                        <label>
                                                                                                Raça *
                                                                                        </label>

                                                                                        <input
                                                                                                type="text"
                                                                                                name="crias[<?php echo $i; ?>][raca]"
                                                                                                maxlength="100"
                                                                                                data-obrigatorio="true"
                                                                                                <?php echo $desabilitado ? 'disabled' : ''; ?>>
                                                                                </div>

                                                                                <div class="campo-modal">
                                                                                        <label>
                                                                                                Sexo *
                                                                                        </label>

                                                                                        <select
                                                                                                name="crias[<?php echo $i; ?>][sexo]"
                                                                                                data-obrigatorio="true"
                                                                                                <?php echo $desabilitado ? 'disabled' : ''; ?>>

                                                                                                <option value="">Selecione</option>
                                                                                                <option value="masculino">Masculino</option>
                                                                                                <option value="feminino">Feminino</option>

                                                                                        </select>
                                                                                </div>


                                                                                <div class="campo-modal">
                                                                                        <label>
                                                                                                Peso ao nascimento (kg) *
                                                                                        </label>

                                                                                        <input
                                                                                                type="number"
                                                                                                name="crias[<?php echo $i; ?>][peso_registrado]"
                                                                                                min="0.01"
                                                                                                max="999999.99"
                                                                                                step="0.01"
                                                                                                placeholder="Ex.: 38,50"
                                                                                                data-obrigatorio="true"
                                                                                                <?php echo $desabilitado ? 'disabled' : ''; ?>>
                                                                                </div>

                                                                                <div class="campo-modal campo-reproducao-completo">
                                                                                        <label>
                                                                                                Local de nascimento
                                                                                        </label>

                                                                                        <input
                                                                                                type="text"
                                                                                                name="crias[<?php echo $i; ?>][local_nascimento]"
                                                                                                maxlength="100"
                                                                                                <?php echo $desabilitado ? 'disabled' : ''; ?>>
                                                                                </div>

                                                                        </div>

                                                                </div>

                                                        <?php endfor; ?>

                                                </div>

                                                <p class="reproducao-ajuda-parto">
                                                        A fase, a data de nascimento, a mãe, o pai, o método
                                                        de nascimento e a origem serão preenchidos automaticamente.
                                                </p>

                                        </div>

                                        <div class="modal-footer">

                                                <button
                                                        type="button"
                                                        class="btn-cancelar"
                                                        onclick="fecharModalRegistrarParto()">
                                                        Cancelar
                                                </button>

                                                <button
                                                        type="submit"
                                                        class="btn-salvar">
                                                        Registrar parto e cadastrar crias
                                                </button>

                                        </div>

                                </form>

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


                <script>
                        // Normaliza o texto para facilitar a pesquisa.
                        function normalizarPesquisaVaca(texto) {

                                return texto
                                        .toLocaleLowerCase('pt-BR')
                                        .normalize('NFD')
                                        .replace(/[\u0300-\u036f]/g, '');
                        }


                        // Filtra as vacas disponíveis.
                        function filtrarVacasProcedimento() {

                                const pesquisa = document.getElementById(
                                        'pesquisaVacaProcedimento'
                                );

                                const campoId = document.getElementById(
                                        'idVacaProcedimento'
                                );

                                const lista = document.getElementById(
                                        'sugestoesVacaProcedimento'
                                );

                                const mensagem = document.getElementById(
                                        'nenhumaVacaProcedimento'
                                );

                                if (!pesquisa || !campoId || !lista) {
                                        return;
                                }

                                // Ao digitar novamente, exige uma nova seleção.
                                campoId.value = '';

                                const termo = normalizarPesquisaVaca(
                                        pesquisa.value.trim()
                                );

                                if (termo === '') {
                                        lista.hidden = true;
                                        return;
                                }

                                const opcoes = lista.querySelectorAll(
                                        '.opcao-vaca-procedimento'
                                );

                                let encontrados = 0;

                                opcoes.forEach(function(botao) {

                                        const texto = normalizarPesquisaVaca(
                                                botao.dataset.pesquisa
                                        );

                                        const corresponde = texto.includes(termo);

                                        botao.hidden = !corresponde;

                                        if (corresponde) {
                                                encontrados++;
                                        }
                                });

                                lista.hidden = false;

                                if (mensagem) {
                                        mensagem.hidden = encontrados > 0;
                                }
                        }


                        // Seleciona a vaca encontrada.
                        function selecionarVacaProcedimento(botao) {

                                const pesquisa = document.getElementById(
                                        'pesquisaVacaProcedimento'
                                );

                                const campoId = document.getElementById(
                                        'idVacaProcedimento'
                                );

                                const lista = document.getElementById(
                                        'sugestoesVacaProcedimento'
                                );

                                pesquisa.value = botao.dataset.label;
                                campoId.value = botao.dataset.id;

                                lista.hidden = true;
                        }


                        // Pesquisa de touros/reprodutores.
                        function filtrarTourosProcedimento() {

                                const pesquisa = document.getElementById(
                                        'pesquisaTouroProcedimento'
                                );

                                const campoId = document.getElementById(
                                        'idTouroProcedimento'
                                );

                                const lista = document.getElementById(
                                        'sugestoesTouroProcedimento'
                                );

                                const mensagem = document.getElementById(
                                        'nenhumTouroProcedimento'
                                );

                                if (!pesquisa || !campoId || !lista) {
                                        return;
                                }

                                // Ao digitar novamente, exige uma nova seleção.
                                campoId.value = '';

                                const termo = normalizarPesquisaVaca(
                                        pesquisa.value.trim()
                                );

                                if (termo === '') {
                                        lista.hidden = true;
                                        return;
                                }

                                const opcoes = lista.querySelectorAll(
                                        '.opcao-touro-procedimento:not(.opcao-touro-sem-cadastro)'
                                );

                                let encontrados = 0;

                                opcoes.forEach(function(botao) {

                                        const texto = normalizarPesquisaVaca(
                                                botao.dataset.pesquisa
                                        );

                                        const corresponde = texto.includes(termo);

                                        botao.hidden = !corresponde;

                                        if (corresponde) {
                                                encontrados++;
                                        }
                                });

                                lista.hidden = false;

                                if (mensagem) {
                                        mensagem.hidden = encontrados > 0;
                                }
                        }


                        // Seleciona o touro encontrado.
                        function selecionarTouroProcedimento(botao) {

                                const pesquisa = document.getElementById(
                                        'pesquisaTouroProcedimento'
                                );

                                const campoId = document.getElementById(
                                        'idTouroProcedimento'
                                );

                                const lista = document.getElementById(
                                        'sugestoesTouroProcedimento'
                                );

                                pesquisa.value = botao.dataset.label;
                                campoId.value = botao.dataset.id;

                                lista.hidden = true;
                        }


                        // Abre o modal.
                        function abrirModalNovoProcedimento() {

                                const modal = document.getElementById(
                                        'modalNovoProcedimento'
                                );

                                const formulario = document.getElementById(
                                        'formNovoProcedimento'
                                );

                                if (!modal || !formulario) {
                                        return;
                                }

                                formulario.reset();

                                document.getElementById(
                                        'idTouroProcedimento'
                                ).value = '';

                                document.getElementById(
                                        'sugestoesTouroProcedimento'
                                ).hidden = true;

                                document.getElementById(
                                        'idTouroProcedimento'
                                ).value = '';

                                document.getElementById(
                                        'sugestoesTouroProcedimento'
                                ).hidden = true;

                                document.getElementById(
                                        'idVacaProcedimento'
                                ).value = '';

                                document.getElementById(
                                        'sugestoesVacaProcedimento'
                                ).hidden = true;

                                modal.classList.add('active');

                                document.getElementById(
                                        'pesquisaVacaProcedimento'
                                ).focus();
                        }


                        // Fecha o modal.
                        function fecharModalNovoProcedimento() {

                                const modal = document.getElementById(
                                        'modalNovoProcedimento'
                                );

                                if (!modal) {
                                        return;
                                }

                                modal.classList.remove('active');
                        }


                        // Eventos da pesquisa.
                        const pesquisaVacaProcedimento = document.getElementById(
                                'pesquisaVacaProcedimento'
                        );

                        const sugestoesVacaProcedimento = document.getElementById(
                                'sugestoesVacaProcedimento'
                        );

                        const formNovoProcedimento = document.getElementById(
                                'formNovoProcedimento'
                        );

                        if (pesquisaVacaProcedimento && sugestoesVacaProcedimento) {

                                pesquisaVacaProcedimento.addEventListener(
                                        'input',
                                        filtrarVacasProcedimento
                                );

                                sugestoesVacaProcedimento.addEventListener(
                                        'click',
                                        function(event) {

                                                const botao = event.target.closest(
                                                        '.opcao-vaca-procedimento'
                                                );

                                                if (botao) {
                                                        selecionarVacaProcedimento(botao);
                                                }
                                        }
                                );
                        }



                        // Eventos da pesquisa do touro.
                        const pesquisaTouroProcedimento = document.getElementById(
                                'pesquisaTouroProcedimento'
                        );

                        const sugestoesTouroProcedimento = document.getElementById(
                                'sugestoesTouroProcedimento'
                        );

                        if (pesquisaTouroProcedimento && sugestoesTouroProcedimento) {

                                pesquisaTouroProcedimento.addEventListener(
                                        'input',
                                        filtrarTourosProcedimento
                                );

                                sugestoesTouroProcedimento.addEventListener(
                                        'click',
                                        function(event) {

                                                const botao = event.target.closest(
                                                        '.opcao-touro-procedimento'
                                                );

                                                if (botao) {
                                                        selecionarTouroProcedimento(botao);
                                                }
                                        }
                                );
                        }


                        // Impede o envio sem selecionar uma vaca válida.
                        if (formNovoProcedimento) {

                                formNovoProcedimento.addEventListener(
                                        'submit',
                                        function(event) {

                                                const campoId = document.getElementById(
                                                        'idVacaProcedimento'
                                                );

                                                if (!campoId.value) {

                                                        event.preventDefault();

                                                        alert('Pesquise e selecione uma vaca antes de continuar.');

                                                        pesquisaVacaProcedimento.focus();
                                                        filtrarVacasProcedimento();
                                                }
                                        }
                                );
                        }


                        // Abre o modal de confirmação de prenhez.
                        function abrirModalConfirmacao(idProcedimento, dataProcedimento) {

                                const modal = document.getElementById(
                                        'modalConfirmarProcedimento'
                                );

                                const formulario = document.getElementById(
                                        'formConfirmarProcedimento'
                                );

                                if (!modal || !formulario) {
                                        return;
                                }

                                formulario.reset();

                                document.getElementById(
                                        'idProcedimentoConfirmacao'
                                ).value = idProcedimento;

                                const campoData = document.getElementById('dataConfirmacao');

                                // Não permite selecionar datas anteriores ao procedimento.
                                campoData.min = dataProcedimento || '';

                                modal.classList.add('active');

                                document.getElementById('statusResultado').focus();
                        }


                        // Fecha o modal de confirmação.
                        function fecharModalConfirmacao() {

                                const modal = document.getElementById(
                                        'modalConfirmarProcedimento'
                                );

                                if (!modal) {
                                        return;
                                }

                                modal.classList.remove('active');
                        }



                        function atualizarCamposCriasParto() {

                                const quantidadeInput = document.getElementById('quantidadeCrias');

                                if (!quantidadeInput) {
                                        return;
                                }

                                let quantidade = parseInt(quantidadeInput.value, 10);

                                if (isNaN(quantidade)) {
                                        quantidade = 1;
                                }

                                quantidade = Math.max(1, Math.min(4, quantidade));

                                quantidadeInput.value = quantidade;

                                for (let i = 0; i < 4; i++) {

                                        const card = document.getElementById('cardCriaParto' + i);

                                        if (!card) {
                                                continue;
                                        }

                                        const ativo = i < quantidade;

                                        card.hidden = !ativo;

                                        const campos = card.querySelectorAll('input, select');

                                        campos.forEach(campo => {

                                                campo.disabled = !ativo;

                                                campo.required =
                                                        ativo && campo.dataset.obrigatorio === 'true';

                                        });
                                }
                        }

                        function filtrarGestacoesParto() {

                                const pesquisa = document.getElementById('pesquisaGestacaoParto');
                                const campoId = document.getElementById('idProcedimentoParto');
                                const lista = document.getElementById('sugestoesGestacaoParto');
                                const mensagem = document.getElementById('nenhumaGestacaoParto');

                                if (!pesquisa || !campoId || !lista) {
                                        return;
                                }

                                // Exige nova seleção quando a pesquisa é alterada.
                                campoId.value = '';

                                const resumo = document.getElementById('resumoGestacaoParto');

                                if (resumo) {
                                        resumo.textContent = 'Selecione uma gestação para visualizar os pais.';
                                }

                                const termo = normalizarPesquisaVaca(pesquisa.value.trim());

                                if (termo === '') {
                                        lista.hidden = true;
                                        return;
                                }

                                const opcoes = lista.querySelectorAll('.opcao-gestacao-parto');

                                let encontrados = 0;

                                opcoes.forEach(function(botao) {

                                        const texto = normalizarPesquisaVaca(botao.dataset.pesquisa);

                                        const corresponde = texto.includes(termo);

                                        botao.hidden = !corresponde;

                                        if (corresponde) {
                                                encontrados++;
                                        }
                                });

                                lista.hidden = false;

                                if (mensagem) {
                                        mensagem.hidden = encontrados > 0;
                                }
                        }


                        function selecionarGestacaoParto(botao) {

                                const pesquisa = document.getElementById('pesquisaGestacaoParto');
                                const campoId = document.getElementById('idProcedimentoParto');
                                const lista = document.getElementById('sugestoesGestacaoParto');
                                const resumo = document.getElementById('resumoGestacaoParto');

                                pesquisa.value = botao.dataset.label;
                                campoId.value = botao.dataset.id;

                                lista.hidden = true;

                                resumo.textContent =
                                        'Mãe: ' + botao.dataset.mae +
                                        ' | Pai: ' + botao.dataset.pai +
                                        ' | Parto previsto: ' + botao.dataset.prevista;
                        }


                        function abrirModalRegistrarParto() {

                                const modal = document.getElementById('modalRegistrarParto');

                                if (!modal) {
                                        return;
                                }

                                document.getElementById('pesquisaGestacaoParto').value = '';
                                document.getElementById('idProcedimentoParto').value = '';

                                document.getElementById('sugestoesGestacaoParto').hidden = true;

                                document.getElementById('resumoGestacaoParto').textContent =
                                        'Pesquise e selecione uma vaca para visualizar os pais.';

                                atualizarCamposCriasParto();

                                modal.classList.add('active');

                                document.getElementById('pesquisaGestacaoParto').focus();
                        }


                        function fecharModalRegistrarParto() {

                                const modal = document.getElementById('modalRegistrarParto');

                                if (!modal) {
                                        return;
                                }

                                modal.classList.remove('active');
                        }

                        // Eventos dos campos do modal.
                        const quantidadeCriasInput =
                                document.getElementById('quantidadeCrias');

                        if (quantidadeCriasInput) {
                                quantidadeCriasInput.addEventListener(
                                        'input',
                                        atualizarCamposCriasParto
                                );

                                atualizarCamposCriasParto();
                        }

                        // Pesquisa de vacas com gestação confirmada.
                        const pesquisaGestacaoParto = document.getElementById(
                                'pesquisaGestacaoParto'
                        );

                        const sugestoesGestacaoParto = document.getElementById(
                                'sugestoesGestacaoParto'
                        );

                        if (pesquisaGestacaoParto && sugestoesGestacaoParto) {

                                pesquisaGestacaoParto.addEventListener(
                                        'input',
                                        filtrarGestacoesParto
                                );

                                sugestoesGestacaoParto.addEventListener(
                                        'click',
                                        function(event) {

                                                const botao = event.target.closest(
                                                        '.opcao-gestacao-parto'
                                                );

                                                if (botao) {
                                                        selecionarGestacaoParto(botao);
                                                }
                                        }
                                );
                        }

                        // Impede o envio sem selecionar uma gestação.
                        const formRegistrarParto = document.getElementById(
                                'formRegistrarParto'
                        );

                        if (formRegistrarParto) {

                                formRegistrarParto.addEventListener(
                                        'submit',
                                        function(event) {

                                                const campoId = document.getElementById(
                                                        'idProcedimentoParto'
                                                );

                                                if (!campoId.value) {

                                                        event.preventDefault();

                                                        alert('Pesquise e selecione uma vaca antes de registrar o parto.');

                                                        pesquisaGestacaoParto.focus();

                                                        filtrarGestacoesParto();
                                                }
                                        }
                                );
                        }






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



        </div>
</body>

</html>