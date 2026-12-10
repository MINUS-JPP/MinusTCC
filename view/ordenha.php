<?php
require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/ProducaoLeite.php';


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


$usuarioId = get_current_user_id();

$producaoLeite = new ProducaoLeite($conn);

$resumoProducao = $producaoLeite->resumoProducao($usuarioId);

$litrosHoje = (float) ($resumoProducao['litros_hoje'] ?? 0);

$animaisLactacao = (int) ($resumoProducao['animais_lactacao'] ?? 0);

$litrosQualidadeNormal = (float) (
    $resumoProducao['litros_qualidade_normal'] ?? 0
);

$dadosProducao = $producaoLeite->dadosProducaoUltimos7Dias($usuarioId);

$dadosQualidade = $producaoLeite->volumePorQualidadeUltimos7Dias($usuarioId);


$animaisLeiteiros = $producaoLeite
    ->listarAnimaisLeiteiros($usuarioId);


// Filtros do histórico geral 

$validarData = static function ($valor) {
    if (
        !is_string($valor) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)
    ) {
        return null;
    }

    [$ano, $mes, $dia] = array_map(
        'intval',
        explode('-', $valor)
    );

    return checkdate($mes, $dia, $ano)
        ? $valor
        : null;
};

$dataInicio = $validarData($_GET['data_inicio'] ?? null);
$dataFim = $validarData($_GET['data_fim'] ?? null);

if (
    $dataInicio !== null &&
    $dataFim !== null &&
    $dataInicio > $dataFim
) {
    // Evita um intervalo invertido.
    $dataInicio = null;
    $dataFim = null;
}

$filtroQualidade = $_GET['qualidade'] ?? 'todas';

$filtrosPermitidos = [
    'todas',
    'normal',
    'mastite',
    'nao_contabilizados'
];

if (!in_array($filtroQualidade, $filtrosPermitidos, true)) {
    $filtroQualidade = 'todas';
}

$paginaHistorico = filter_var(
    $_GET['pagina_historico'] ?? 1,
    FILTER_VALIDATE_INT
);

$paginaHistorico = max(1, $paginaHistorico ?: 1);


// Histórico geral de ordenhas 

$historicoOrdenhas = $producaoLeite
    ->consultarHistoricoOrdenhas(
        $usuarioId,
        $dataInicio,
        $dataFim,
        $filtroQualidade,
        $paginaHistorico
    );

$dataOrdenhaInicial = (new DateTimeImmutable(
    'today',
    new DateTimeZone('America/Sao_Paulo')
))->format('Y-m-d');

$periodoOrdenhaInicial = 'manha';

$animaisParaOrdenha = $producaoLeite->listarAnimaisParaOrdenha(
    $usuarioId,
    $dataOrdenhaInicial,
    $periodoOrdenhaInicial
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
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssPadrao.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssProducao.css">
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
                <li class="active"><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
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


        <main class="producao-conteudo">

            <?php echo get_flash_message(); ?>
            
            <button
                type="button"
                class="btn-adicionar-ordenha"
                onclick="abrirModalAdicionarOrdenha()">
                <span aria-hidden="true">+</span>
                Adicionar ordenha
            </button>
            <br>
            <br>
            


            <section class="producao-indicadores">

                <div class="indicador-producao">
                    <div class="indicador-topo">
                        <span>Produção de hoje</span>

                    </div>

                    <h3>
                        <?= number_format($litrosHoje, 1, ',', '.') ?>
                        <span>litros</span>
                    </h3>

                </div>

                <div class="indicador-producao">
                    <div class="indicador-topo">
                        <span>Animais em lactação</span>

                    </div>

                    <h3>
                        <?= $animaisLactacao ?>
                        <span>animais</span>
                    </h3>

                </div>

                <div class="indicador-producao">
                    <div class="indicador-topo">
                        <span>Qualidade normal</span>

                    </div>

                    <h3>
                        <?= number_format($litrosQualidadeNormal, 1, ',', '.') ?>
                        <span>litros</span>
                    </h3>

                </div>

            </section>


            <section class="graficos-producao">

                <!-- Gráfico de produção diária -->
                <div class="card-grafico">
                    <div class="grafico-cabecalho">
                        <div>
                            <h3>Produção de leite</h3>
                            <p>Produção diária nos últimos 7 dias</p>
                        </div>
                    </div>

                    <div class="grafico-container">
                        <canvas id="graficoProducaoDiaria"></canvas>
                    </div>
                </div>

                <!-- Gráfico de qualidade -->
                <div class="card-grafico">
                    <div class="grafico-cabecalho">
                        <div>
                            <h3>Volume por qualidade</h3>
                            <p>Classificação do leite nos últimos 7 dias</p>
                        </div>
                    </div>

                    <div class="grafico-container">
                        <canvas id="graficoQualidadeLeite"></canvas>
                    </div>
                </div>

            </section>


        </main>

        <!-- Listagens -->

        <section class="producao-listagens">

            <!-- Lista de animais leiteiros -->
            <div class="painel-listagem painel-animais">

                <div class="painel-listagem-cabecalho">
                    <div>
                        <h3>Animais leiteiros</h3>
                        <p>Selecione um animal para consultar seu extrato.</p>
                    </div>

                    <span class="contador-listagem">
                        <?= count($animaisLeiteiros) ?>
                    </span>
                </div>

                <div class="pesquisa-animal-producao">
                    <input
                        type="search"
                        id="pesquisaAnimalProducao"
                        placeholder="Pesquisar por nome ou brinco..."
                        aria-label="Pesquisar animais leiteiros"
                        oninput="filtrarAnimaisLeiteiros()">
                </div>

                <div class="lista-animais-producao" id="listaAnimaisLeiteiros">

                    <?php if (empty($animaisLeiteiros)): ?>

                        <p class="mensagem-listagem">
                            Nenhum animal leiteiro cadastrado.
                        </p>

                    <?php else: ?>

                        <?php foreach ($animaisLeiteiros as $animal): ?>

                            <button
                                type="button"
                                class="item-animal-producao"
                                data-nome="<?= htmlspecialchars(
                                                (string) ($animal['nome'] ?? ''),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>"
                                data-brinco="<?= htmlspecialchars(
                                                    (string) ($animal['brinco'] ?? ''),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>"
                                onclick="abrirExtratoAnimal(
                            <?= (int) $animal['id'] ?>
                        )">

                                <span class="animal-producao-identificacao">
                                    <strong>
                                        <?= htmlspecialchars(
                                            (string) ($animal['nome'] ?: 'Sem nome'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>

                                    <small>
                                        Brinco:
                                        <?= htmlspecialchars(
                                            (string) $animal['brinco'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                        ·
                                        <?= htmlspecialchars(
                                            (string) ($animal['nome_lote'] ?? 'Sem lote'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </small>
                                </span>

                                <span class="animal-producao-seta">&rsaquo;</span>

                            </button>

                        <?php endforeach; ?>

                        <p
                            class="mensagem-listagem"
                            id="nenhumAnimalEncontrado"
                            hidden>
                            Nenhum animal corresponde à pesquisa.
                        </p>

                    <?php endif; ?>

                </div>
            </div>


            <!-- Histórico geral de ordenhas -->
            <div class="painel-listagem painel-historico">

                <div class="painel-listagem-cabecalho">
                    <div>
                        <h3>Histórico de ordenhas</h3>
                        <p>Consulte os registros por período e qualidade.</p>
                    </div>
                </div>

                <form method="GET" class="filtros-historico-producao">

                    <div class="campo-filtro-producao">
                        <label for="dataInicioProducao">De</label>
                        <input
                            type="date"
                            id="dataInicioProducao"
                            name="data_inicio"
                            value="<?= htmlspecialchars(
                                        $dataInicio ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                    </div>

                    <div class="campo-filtro-producao">
                        <label for="dataFimProducao">Até</label>
                        <input
                            type="date"
                            id="dataFimProducao"
                            name="data_fim"
                            value="<?= htmlspecialchars(
                                        $dataFim ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                    </div>

                    <div class="campo-filtro-producao">
                        <label for="qualidadeProducao">Qualidade</label>
                        <select
                            id="qualidadeProducao"
                            name="qualidade">

                            <option
                                value="todas"
                                <?= $filtroQualidade === 'todas' ? 'selected' : '' ?>>
                                Todas
                            </option>

                            <option
                                value="normal"
                                <?= $filtroQualidade === 'normal' ? 'selected' : '' ?>>
                                Normal
                            </option>

                            <option
                                value="mastite"
                                <?= $filtroQualidade === 'mastite' ? 'selected' : '' ?>>
                                Mastite
                            </option>

                            <option
                                value="nao_contabilizados"
                                <?= $filtroQualidade === 'nao_contabilizados'
                                    ? 'selected'
                                    : '' ?>>
                                Não contabilizados
                            </option>

                        </select>
                    </div>

                    <input type="hidden" name="pagina_historico" value="1">

                    <div class="botoes-filtro-producao">
                        <button type="submit" class="btn-filtrar-producao">
                            Filtrar
                        </button>

                        <a
                            href="<?= htmlspecialchars(
                                        strtok($_SERVER['REQUEST_URI'], '?'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>"
                            class="btn-limpar-filtro-producao">
                            Limpar
                        </a>
                    </div>

                </form>


                <!-- Resumo dos resultados -->
                <div class="resumo-historico-producao">

                    <div>
                        <small>Litros nos registros filtrados</small>

                        <strong>
                            <?= number_format(
                                (float) $historicoOrdenhas['total_litros'],
                                1,
                                ',',
                                '.'
                            ) ?> L
                        </strong>
                    </div>

                    <div>
                        <small>Ordenhas encontradas</small>

                        <strong>
                            <?= (int) $historicoOrdenhas['total_registros'] ?>
                        </strong>
                    </div>

                </div>


                <!-- Tabela de ordenhas -->
                <div class="tabela-historico-producao">

                    <table>
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Bovino</th>
                                <th>Litros</th>
                                <th>Qualidade</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($historicoOrdenhas['registros'])): ?>

                                <tr>
                                    <td colspan="4" class="mensagem-listagem">
                                        Nenhuma ordenha encontrada para os filtros selecionados.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach (
                                    $historicoOrdenhas['registros'] as $registro
                                ): ?>

                                    <?php
                                    $qualidade = $registro['qualidade'] ?? '';

                                    $qualidadesLabels = [
                                        'normal' => 'Normal',
                                        'mastite' => 'Mastite',
                                        'sangue' => 'Sangue',
                                        'aguado' => 'Aguado'
                                    ];

                                    $periodosLabels = [
                                        'manha' => 'Manhã',
                                        'tarde' => 'Tarde',
                                        'noite' => 'Noite'
                                    ];

                                    $contabilizado = $qualidade === 'normal';

                                    $dataFormatada = (
                                        DateTime::createFromFormat(
                                            '!Y-m-d',
                                            $registro['data_coleta']
                                        )
                                    );

                                    $dataFormatada = $dataFormatada
                                        ? $dataFormatada->format('d/m/Y')
                                        : $registro['data_coleta'];
                                    ?>

                                    <tr>
                                        <td>
                                            <span class="data-registro-producao">
                                                <?= htmlspecialchars(
                                                    $dataFormatada,
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                            <small>
                                                <?= htmlspecialchars(
                                                    $periodosLabels[$registro['periodo']] ?? $registro['periodo'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <span class="nome-bovino-registro">
                                                <?= htmlspecialchars(
                                                    (string) (
                                                        $registro['nome_bovino']
                                                        ?: 'Sem nome'
                                                    ),
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>

                                            <small>
                                                Brinco:
                                                <?= htmlspecialchars(
                                                    (string) $registro['brinco'],
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </small>
                                        </td>

                                        <td>
                                            <strong class="<?= $contabilizado
                                                                ? 'litros-normal'
                                                                : 'litros-nao-contabilizados' ?>">
                                                <?= $contabilizado ? '+' : '−' ?>
                                                <?= number_format(
                                                    (float) $registro['litros'],
                                                    1,
                                                    ',',
                                                    '.'
                                                ) ?> L
                                            </strong>
                                        </td>

                                        <td>
                                            <span class="qualidade-registro <?= $contabilizado
                                                                                ? 'qualidade-normal'
                                                                                : 'qualidade-nao-normal' ?>">
                                                <?= htmlspecialchars(
                                                    $qualidadesLabels[$qualidade]
                                                        ?? 'Não informada',
                                                    ENT_QUOTES,
                                                    'UTF-8'
                                                ) ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>
                    </table>

                </div>


                <!-- Paginação do histórico -->
                <?php if ($historicoOrdenhas['total_paginas'] > 1): ?>

                    <?php
                    $parametrosPagina = [
                        'data_inicio' => $dataInicio,
                        'data_fim' => $dataFim,
                        'qualidade' => $filtroQualidade
                    ];

                    $paginaAnterior = max(1, $paginaHistorico - 1);

                    $proximaPagina = min(
                        $historicoOrdenhas['total_paginas'],
                        $paginaHistorico + 1
                    );
                    ?>

                    <div class="paginacao-historico-producao">

                        <?php if ($paginaHistorico > 1): ?>

                            <a href="?<?= htmlspecialchars(
                                            http_build_query(
                                                $parametrosPagina + [
                                                    'pagina_historico' => $paginaAnterior
                                                ]
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">
                                &lsaquo; Anterior
                            </a>

                        <?php endif; ?>

                        <span>
                            Página <?= $paginaHistorico ?>
                            de <?= $historicoOrdenhas['total_paginas'] ?>
                        </span>

                        <?php if (
                            $paginaHistorico < $historicoOrdenhas['total_paginas']
                        ): ?>

                            <a href="?<?= htmlspecialchars(
                                            http_build_query(
                                                $parametrosPagina + [
                                                    'pagina_historico' => $proximaPagina
                                                ]
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">
                                Próxima &rsaquo;
                            </a>

                        <?php endif; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>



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








        <!-- Modal: extrato individual de ordenhas -->
        <div
            id="modalExtratoAnimal"
            class="modal-overlay"
            aria-hidden="true">

            <div
                class="modal-container modal-extrato-producao"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloExtratoAnimal">

                <div class="modal-header">
                    <div>
                        <h3 id="tituloExtratoAnimal">Extrato de ordenhas</h3>
                        <p>Histórico individual de produção de leite.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close"
                        onclick="fecharExtratoAnimal()"
                        aria-label="Fechar extrato">
                        &times;
                    </button>
                </div>

                <div class="modal-body">

                    <p
                        id="mensagemExtratoAnimal"
                        role="status">
                        Carregando extrato...
                    </p>

                    <div id="conteudoExtratoAnimal" hidden>

                        <div class="extrato-identificacao">
                            <h4 id="extratoNomeAnimal"></h4>

                            <div>
                                <span>Brinco:</span>
                                <strong id="extratoBrincoAnimal"></strong>
                            </div>

                            <div>
                                <span>Lote:</span>
                                <strong id="extratoLoteAnimal"></strong>
                            </div>
                        </div>

                        <div class="extrato-filtros">

                            <div class="campo-filtro-producao">
                                <label for="extratoDataInicio">
                                    Data inicial
                                </label>

                                <input
                                    type="date"
                                    id="extratoDataInicio">
                            </div>

                            <div class="campo-filtro-producao">
                                <label for="extratoDataFim">
                                    Data final
                                </label>

                                <input
                                    type="date"
                                    id="extratoDataFim">
                            </div>

                            <button
                                type="button"
                                class="btn-filtrar-producao"
                                onclick="filtrarExtratoAnimal()">
                                Consultar
                            </button>

                        </div>

                        <div class="extrato-total">
                            <span>Total contabilizado no período</span>

                            <strong id="extratoTotalContabilizado">
                                +0,0 L
                            </strong>

                            <small id="extratoQuantidadeOrdenhas">
                                0 ordenhas
                            </small>
                        </div>

                        <div
                            id="listaLancamentosExtrato"
                            class="lista-lancamentos-extrato">
                        </div>

                        <button
                            type="button"
                            id="btnDiasAnteriores"
                            class="btn-dias-anteriores"
                            onclick="carregarDiasAnteriores()">
                            Carregar 7 dias anteriores
                        </button>

                    </div>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn-cancelar"
                        onclick="fecharExtratoAnimal()">
                        Fechar
                    </button>
                </div>

            </div>
        </div>




        <!-- Modal para registrar uma sessão de ordenha -->
        <div
            id="modalAdicionarOrdenha"
            class="modal-overlay"
            aria-hidden="true">

            <div
                class="modal-container modal-ordenha-grande"
                role="dialog"
                aria-modal="true"
                aria-labelledby="tituloModalOrdenha">

                <div class="modal-header">
                    <div>
                        <h3 id="tituloModalOrdenha">Registrar ordenha</h3>
                        <p>Selecione os animais ordenhados e informe os resultados de cada um.</p>
                    </div>

                    <button
                        type="button"
                        class="modal-close"
                        onclick="fecharModalAdicionarOrdenha()"
                        aria-label="Fechar">
                        &times;
                    </button>
                </div>

                <form
                    id="formAdicionarOrdenha"
                    class="form-modal-ordenha"
                    method="POST"
                    action="<?php echo BASE_URL; ?>/controller/ordenha.php">

                    <input type="hidden" name="acao" value="registrar_ordenha">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars(
                                    generateCsrfToken(),
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>">

                    <div id="etapaPreenchimentoOrdenha" class="modal-body modal-body-ordenha">

                        <section class="campos-sessao-ordenha">

                            <div class="campo-ordenha">
                                <label for="produtoDestinoLeite">Produto de destino</label>

                                <select
                                    id="produtoDestinoLeite"
                                    name="id_produto"
                                    required
                                    disabled>
                                    <option value="">Carregando produtos...</option>
                                </select>

                                <small
                                    id="mensagemProdutoLeite"
                                    class="mensagem-produto-leite"
                                    role="status">
                                </small>
                            </div>

                            <div class="campo-ordenha">
                                <label for="dataOrdenha">Data da ordenha</label>

                                <input
                                    type="date"
                                    id="dataOrdenha"
                                    name="data_coleta"
                                    value="<?php echo htmlspecialchars(
                                                $dataOrdenhaInicial,
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>"
                                    required>
                            </div>

                            <div class="campo-ordenha">
                                <label for="periodoOrdenha">Período</label>

                                <select
                                    id="periodoOrdenha"
                                    name="periodo"
                                    required>
                                    <option value="manha" selected>Manhã</option>
                                    <option value="tarde">Tarde</option>
                                    <option value="noite">Noite</option>
                                </select>
                            </div>

                        </section>

                        <section class="selecao-animais-ordenha">

                            <div class="titulo-lista-ordenha">
                                <div>
                                    <h4>Animais em lactação</h4>
                                    <p>Marque somente os animais que foram ordenhados nesta sessão.</p>
                                </div>

                                <label class="selecionar-todos-ordenha">
                                    <input
                                        type="checkbox"
                                        id="selecionarTodosOrdenha">
                                    Selecionar todos
                                </label>
                            </div>

                            <div class="tabela-animais-ordenha">


                                <div class="pesquisa-ordenha">


                                    <input
                                        type="search"
                                        id="pesquisaAnimaisOrdenha"
                                        placeholder="Buscar animal pelo nome ou brinco..."
                                        aria-label="Buscar animais para ordenha"
                                        autocomplete="off">

                                    <button
                                        type="button"
                                        id="limparPesquisaOrdenha"
                                        class="limpar-pesquisa-ordenha"
                                        hidden
                                        aria-label="Limpar pesquisa">
                                        &times;
                                    </button>
                                </div>

                                <table>
                                    <thead>
                                        <tr>
                                            <th>Selecionar</th>
                                            <th>Animal</th>
                                            <th>Quantidade (L)</th>
                                            <th>Qualidade</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <?php if (empty($animaisParaOrdenha)): ?>

                                            <tr>
                                                <td colspan="4" class="sem-animais-ordenha">
                                                    Não há animais em lactação disponíveis.
                                                </td>
                                            </tr>

                                        <?php else: ?>

                                            <?php foreach ($animaisParaOrdenha as $animal): ?>
                                                <?php $idAnimal = (int) $animal['id_bovino']; ?>

                                                <tr class="linha-animal-ordenha">

                                                    <td>
                                                        <input
                                                            type="checkbox"
                                                            class="js-selecionar-animal"
                                                            name="ordenhas[<?php echo $idAnimal; ?>][selecionada]"
                                                            value="1"
                                                            aria-label="Selecionar animal">
                                                    </td>

                                                    <td>
                                                        <div class="identificacao-animal-ordenha">
                                                            <strong>
                                                                <?php echo htmlspecialchars(
                                                                    $animal['nome'] ?: 'Sem nome',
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
                                                        <input
                                                            type="number"
                                                            class="js-litros-ordenha"
                                                            name="ordenhas[<?php echo $idAnimal; ?>][litros]"
                                                            min="0.01"
                                                            step="0.01"
                                                            placeholder="0,00"
                                                            disabled>
                                                    </td>

                                                    <td>
                                                        <select
                                                            class="js-qualidade-ordenha"
                                                            name="ordenhas[<?php echo $idAnimal; ?>][qualidade]"
                                                            disabled>
                                                            <option value="normal">Normal</option>
                                                            <option value="mastite">Mastite</option>
                                                            <option value="sangue">Sangue</option>
                                                            <option value="aguado">Aguado</option>
                                                        </select>
                                                    </td>

                                                </tr>
                                            <?php endforeach; ?>

                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                        </section>

                        <section class="resumo-sessao-ordenha">

                            <div class="total-sessao-card">
                                <span>Total ordenhado</span>
                                <strong id="totalOrdenhado">0,00 L</strong>
                                <small>Todos os animais selecionados</small>
                            </div>

                            <div class="total-sessao-card aproveitavel">
                                <span>Total aproveitável</span>
                                <strong id="totalAproveitavel">0,00 L</strong>
                                <small>Somente leite classificado como normal</small>
                            </div>

                        </section>

                    </div>


                    <!-- Rodapé da etapa de preenchimento -->
                    <div class="modal-footer">
    <button
        type="button"
        class="btn-cancelar"
        onclick="fecharModalAdicionarOrdenha()">
        Cancelar
    </button>

    <button
        type="button"
        class="btn-salvar"
        onclick="abrirConferenciaOrdenha()">
        Confirmar ordenha
    </button>
</div>
                    

                    


                </form>

            </div>
        </div>



        
<!-- Segundo modal: conferência da ordenha -->
<div
    id="modalConferenciaOrdenha"
    class="modal-overlay"
    aria-hidden="true">

    <div
        class="modal-container modal-conferencia-ordenha"
        role="dialog"
        aria-modal="true"
        aria-labelledby="tituloConferenciaOrdenha">

        <div class="modal-header">
            <div>
                <h3 id="tituloConferenciaOrdenha">Conferir ordenha</h3>
                <p>Confira os dados antes de registrar a sessão.</p>
            </div>

            <button
                type="button"
                class="modal-close"
                onclick="voltarParaEdicaoOrdenha()"
                aria-label="Voltar para edição">
                &times;
            </button>
        </div>

        <div class="modal-body modal-body-conferencia">

            <section class="resumo-dados-conferencia">
                <div class="dado-conferencia">
                    <small>Data</small>
                    <strong id="conferenciaData"></strong>
                </div>

                <div class="dado-conferencia">
                    <small>Período</small>
                    <strong id="conferenciaPeriodo"></strong>
                </div>

                <div class="dado-conferencia">
                    <small>Produto de destino</small>
                    <strong id="conferenciaProduto"></strong>
                </div>
            </section>

            <section>
                <div class="titulo-lista-ordenha">
                    <div>
                        <h4>Animais selecionados</h4>
                        <p>Confira a quantidade e a classificação de cada ordenha.</p>
                    </div>

                    <span
                        class="contador-listagem"
                        id="conferenciaQuantidadeAnimais">
                        0
                    </span>
                </div>

                <div class="tabela-conferencia-ordenha">
                    <table>
                        <thead>
                            <tr>
                                <th>Animal</th>
                                <th>Brinco</th>
                                <th>Litros</th>
                                <th>Qualidade</th>
                                <th>Destino</th>
                            </tr>
                        </thead>

                        <tbody id="listaConferenciaOrdenha"></tbody>
                    </table>
                </div>
            </section>

            <section class="resumo-sessao-ordenha">

                <div class="total-sessao-card">
                    <span>Total ordenhado</span>
                    <strong id="conferenciaTotalOrdenhado">0,00 L</strong>
                    <small>Volume total dos animais selecionados</small>
                </div>

                <div class="total-sessao-card aproveitavel">
                    <span>Total aproveitável</span>
                    <strong id="conferenciaTotalAproveitavel">0,00 L</strong>
                    <small>Somente leite classificado como normal</small>
                </div>

            </section>

            <p class="aviso-conferencia-ordenha">
                Somente o volume normal será lançado como entrada em
                <strong>movimentacao_estoque</strong>. As outras classificações
                permanecerão registradas na produção, sem entrar no volume
                aproveitável.
            </p>

        </div>

        <div class="modal-footer">
            <button
                type="button"
                class="btn-cancelar"
                onclick="voltarParaEdicaoOrdenha()">
                Voltar para editar
            </button>

            <button
                type="submit"
                form="formAdicionarOrdenha"
                class="btn-salvar"
                id="btnConfirmarRegistrarOrdenha">
                Confirmar e registrar
            </button>
        </div>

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


            // Recebe do PHP os dados consultados no banco
            const dadosProducaoGrafico = <?php
                                            echo json_encode(
                                                $dadosProducao,
                                                JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                            );
                                            ?>;

            const dadosQualidadeGrafico = <?php
                                            echo json_encode(
                                                $dadosQualidade,
                                                JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                            );
                                            ?>;


            // Gráfico 1: produção de leite nos últimos 7 dias
            const canvasProducao = document.getElementById(
                'graficoProducaoDiaria'
            );

            if (canvasProducao) {
                new Chart(canvasProducao, {
                    type: 'bar',

                    data: {
                        labels: dadosProducaoGrafico.labels,

                        datasets: [{
                            label: 'Litros produzidos',
                            data: dadosProducaoGrafico.valores,
                            backgroundColor: '#619b50',
                            borderRadius: 5,
                            maxBarThickness: 32
                        }]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,

                        plugins: {
                            legend: {
                                display: false
                            },

                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.parsed.y + ' litros';
                                    }
                                }
                            }
                        },

                        scales: {
                            y: {
                                beginAtZero: true,

                                ticks: {
                                    callback: function(valor) {
                                        return valor + ' L';
                                    }
                                }
                            },

                            x: {
                                grid: {
                                    display: false
                                }
                            }
                        }
                    }
                });
            }


            // Gráfico 2: volume de leite por classificação
            const canvasQualidade = document.getElementById(
                'graficoQualidadeLeite'
            );

            if (canvasQualidade) {
                new Chart(canvasQualidade, {
                    type: 'bar',

                    data: {
                        labels: dadosQualidadeGrafico.labels,

                        datasets: [{
                            label: 'Volume de leite',

                            data: dadosQualidadeGrafico.valores,

                            backgroundColor: [
                                '#347f2a',
                                '#75a863',
                                '#a9c99a',
                                '#c5d9bc'
                            ],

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
                            },

                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return context.parsed.x + ' litros';
                                    }
                                }
                            }
                        },

                        scales: {
                            x: {
                                beginAtZero: true,

                                ticks: {
                                    callback: function(valor) {
                                        return valor + ' L';
                                    }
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



            const endpointExtratoProducao = <?= json_encode(
                                                BASE_URL . '/controller/extrato_producao.php',
                                                JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                            ) ?>;

            let idAnimalExtratoAtual = null;
            let carregandoExtrato = false;

            function formatarLitros(valor) {
                return Number(valor || 0).toLocaleString('pt-BR', {
                    minimumFractionDigits: 1,
                    maximumFractionDigits: 2
                });
            }

            function escaparExtrato(valor) {
                return String(valor ?? '').replace(/[&<>"']/g, function(caractere) {
                    const entidades = {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#39;'
                    };

                    return entidades[caractere];
                });
            }

            async function abrirExtratoAnimal(id) {
                idAnimalExtratoAtual = Number(id);

                const modal = document.getElementById('modalExtratoAnimal');

                modal.classList.add('active');
                modal.setAttribute('aria-hidden', 'false');

                document.getElementById('extratoDataInicio').value = '';
                document.getElementById('extratoDataFim').value = '';

                await buscarExtratoAnimal();
            }

            function fecharExtratoAnimal() {
                const modal = document.getElementById('modalExtratoAnimal');

                modal.classList.remove('active');
                modal.setAttribute('aria-hidden', 'true');

                idAnimalExtratoAtual = null;
            }

            async function buscarExtratoAnimal(dataInicio = '', dataFim = '') {
                if (!idAnimalExtratoAtual || carregandoExtrato) {
                    return;
                }

                carregandoExtrato = true;

                const mensagem = document.getElementById('mensagemExtratoAnimal');
                const conteudo = document.getElementById('conteudoExtratoAnimal');

                mensagem.hidden = false;
                mensagem.textContent = 'Carregando extrato...';
                conteudo.hidden = true;

                try {
                    const parametros = new URLSearchParams();

                    parametros.set('id_bovino', idAnimalExtratoAtual);

                    if (dataInicio) {
                        parametros.set('data_inicio', dataInicio);
                    }

                    if (dataFim) {
                        parametros.set('data_fim', dataFim);
                    }

                    const resposta = await fetch(
                        endpointExtratoProducao + '?' + parametros.toString(), {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json'
                            }
                        }
                    );

                    const dados = await resposta.json();

                    if (!resposta.ok || !dados.sucesso) {
                        throw new Error(
                            dados.mensagem || 'Não foi possível carregar o extrato.'
                        );
                    }

                    // Caso o usuário tenha fechado ou trocado de animal
                    // durante a consulta, não atualizamos o modal antigo.
                    if (!idAnimalExtratoAtual) {
                        return;
                    }

                    renderizarExtratoAnimal(dados);

                    mensagem.hidden = true;
                    conteudo.hidden = false;

                } catch (erro) {
                    mensagem.textContent =
                        erro.message || 'Erro ao consultar o extrato.';

                    conteudo.hidden = true;

                } finally {
                    carregandoExtrato = false;
                }
            }

            function renderizarExtratoAnimal(dados) {
                const animal = dados.animal;

                document.getElementById('extratoNomeAnimal').textContent =
                    animal.nome || 'Sem nome';

                document.getElementById('extratoBrincoAnimal').textContent =
                    animal.brinco || 'Não informado';

                document.getElementById('extratoLoteAnimal').textContent =
                    animal.nome_lote || 'Sem lote';

                document.getElementById('extratoDataInicio').value =
                    dados.data_inicio;

                document.getElementById('extratoDataFim').value =
                    dados.data_fim;

                document.getElementById('extratoTotalContabilizado').textContent =
                    '+' + formatarLitros(dados.total_contabilizado) + ' L';

                document.getElementById('extratoQuantidadeOrdenhas').textContent =
                    dados.total_ordenhas +
                    (dados.total_ordenhas === 1 ?
                        ' ordenha no período' :
                        ' ordenhas no período');

                const lista = document.getElementById('listaLancamentosExtrato');

                if (!dados.dias.length) {
                    lista.innerHTML =
                        '<p class="mensagem-listagem">' +
                        'Nenhuma ordenha encontrada neste período.' +
                        '</p>';

                    return;
                }

                lista.innerHTML = dados.dias.map(function(dia) {
                    const lancamentos = dia.registros.map(function(registro) {
                        const normal = registro.contabilizado;

                        const classe = normal ?
                            'lancamento-normal' :
                            'lancamento-nao-contabilizado';

                        const icone = normal ? '+' : '−';

                        const observacao = normal ?
                            'Contabilizado' :
                            'Não contabilizado';

                        return `
                    <div class="linha-lancamento-extrato ${classe}">
                        <div class="icone-lancamento">
                            ${icone}
                        </div>

                        <div class="descricao-lancamento">
                            <strong>
                                Ordenha da ${
                                    escaparExtrato(
                                        registro.periodo_label
                                    ).toLowerCase()
                            }</strong>

                            <small>
                                ${escaparExtrato(registro.qualidade_label)}
                            </small>
                        </div>

                        <div class="valor-lancamento">
                            <strong>
                                ${icone}${formatarLitros(registro.litros)} L
                            </strong>

                            <small>${observacao}</small>
                        </div>
                    </div>
                `;
                    }).join('');

                    return `
                <section class="dia-extrato">
                    <div class="cabecalho-dia-extrato">
                        <strong>${escaparExtrato(dia.data_formatada)}</strong>

                        <span>
                            +${formatarLitros(dia.total_contabilizado)} L
                        </span>
                    </div>

                    ${lancamentos}
                </section>
            `;
                }).join('');
            }

            async function filtrarExtratoAnimal() {
                const inicio = document.getElementById('extratoDataInicio').value;
                const fim = document.getElementById('extratoDataFim').value;

                if (!inicio || !fim) {
                    alert('Informe a data inicial e a data final.');
                    return;
                }

                if (inicio > fim) {
                    alert('A data inicial não pode ser posterior à data final.');
                    return;
                }

                await buscarExtratoAnimal(inicio, fim);
            }

            async function carregarDiasAnteriores() {
                const campoInicio = document.getElementById('extratoDataInicio');
                const campoFim = document.getElementById('extratoDataFim');

                if (!campoInicio.value || !campoFim.value) {
                    return;
                }

                // Trabalha ao meio-dia para evitar problemas de fuso horário.
                const dataAnterior = new Date(campoInicio.value + 'T12:00:00');

                dataAnterior.setDate(dataAnterior.getDate() - 7);

                const ano = dataAnterior.getFullYear();
                const mes = String(dataAnterior.getMonth() + 1).padStart(2, '0');
                const dia = String(dataAnterior.getDate()).padStart(2, '0');

                const novoInicio = `${ano}-${mes}-${dia}`;

                await buscarExtratoAnimal(novoInicio, campoFim.value);
            }

            document.getElementById('modalExtratoAnimal')
                .addEventListener('click', function(event) {
                    if (event.target === this) {
                        fecharExtratoAnimal();
                    }
                });

            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    fecharExtratoAnimal();
                }
            });

            function filtrarAnimaisLeiteiros() {
                const campo = document.getElementById(
                    'pesquisaAnimalProducao'
                );

                const lista = document.getElementById(
                    'listaAnimaisLeiteiros'
                );

                const mensagem = document.getElementById(
                    'nenhumAnimalEncontrado'
                );

                if (!campo || !lista) {
                    return;
                }

                const pesquisa = campo.value
                    .trim()
                    .toLocaleLowerCase('pt-BR');

                const animais = lista.querySelectorAll(
                    '.item-animal-producao'
                );

                let encontrados = 0;

                animais.forEach(function(animal) {
                    const nome = (
                        animal.dataset.nome || ''
                    ).toLocaleLowerCase('pt-BR');

                    const brinco = (
                        animal.dataset.brinco || ''
                    ).toLocaleLowerCase('pt-BR');

                    const corresponde =
                        nome.includes(pesquisa) ||
                        brinco.includes(pesquisa);

                    animal.style.display = corresponde ?
                        'flex' :
                        'none';

                    if (corresponde) {
                        encontrados++;
                    }
                });

                if (mensagem) {
                    mensagem.style.display =
                        encontrados === 0 ? 'block' : 'none';
                }
            }



            const modalAdicionarOrdenha = document.getElementById(
                'modalAdicionarOrdenha'
            );

            const selecionarTodosOrdenha = document.getElementById(
                'selecionarTodosOrdenha'
            );

            function abrirModalAdicionarOrdenha() {
                modalAdicionarOrdenha.classList.add('active');
                modalAdicionarOrdenha.setAttribute('aria-hidden', 'false');

                document.body.style.overflow = 'hidden';

                carregarProdutosLeite();
            }

            function fecharModalAdicionarOrdenha() {
                modalAdicionarOrdenha.classList.remove('active');
                modalAdicionarOrdenha.setAttribute('aria-hidden', 'true');

                document.body.style.overflow = '';
            }

            function formatarLitrosOrdenha(valor) {
                return valor.toLocaleString('pt-BR', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }) + ' L';
            }

            function atualizarTotaisOrdenha() {
                let totalOrdenhado = 0;
                let totalAproveitavel = 0;

                document.querySelectorAll('.linha-animal-ordenha').forEach(
                    function(linha) {
                        const checkbox = linha.querySelector(
                            '.js-selecionar-animal'
                        );

                        const campoLitros = linha.querySelector(
                            '.js-litros-ordenha'
                        );

                        const campoQualidade = linha.querySelector(
                            '.js-qualidade-ordenha'
                        );

                        if (!checkbox.checked) {
                            return;
                        }

                        const litros = Number(campoLitros.value) || 0;

                        totalOrdenhado += litros;

                        if (campoQualidade.value === 'normal') {
                            totalAproveitavel += litros;
                        }
                    }
                );

                document.getElementById('totalOrdenhado').textContent =
                    formatarLitrosOrdenha(totalOrdenhado);

                document.getElementById('totalAproveitavel').textContent =
                    formatarLitrosOrdenha(totalAproveitavel);
            }

            function atualizarSelecaoAnimal(checkbox) {
                const linha = checkbox.closest('.linha-animal-ordenha');

                const campoLitros = linha.querySelector('.js-litros-ordenha');
                const campoQualidade = linha.querySelector(
                    '.js-qualidade-ordenha'
                );

                campoLitros.disabled = !checkbox.checked;
                campoQualidade.disabled = !checkbox.checked;

                campoLitros.required = checkbox.checked;

                if (!checkbox.checked) {
                    campoLitros.value = '';
                    campoQualidade.value = 'normal';
                }

                atualizarTotaisOrdenha();
                sincronizarSelecionarTodosOrdenha();
            }


            function sincronizarSelecionarTodosOrdenha() {
                const animaisVisiveis = [
                        ...document.querySelectorAll('.linha-animal-ordenha')
                    ]
                    .filter(linha => !linha.hidden)
                    .map(linha => linha.querySelector('.js-selecionar-animal'));

                const selecionados = animaisVisiveis.filter(
                    checkbox => checkbox.checked
                ).length;

                selecionarTodosOrdenha.checked =
                    animaisVisiveis.length > 0 &&
                    selecionados === animaisVisiveis.length;

                selecionarTodosOrdenha.indeterminate =
                    selecionados > 0 &&
                    selecionados < animaisVisiveis.length;
            }


            document.querySelectorAll('.js-selecionar-animal').forEach(
                function(checkbox) {
                    checkbox.addEventListener('change', function() {
                        atualizarSelecaoAnimal(this);
                    });
                }
            );

            document.querySelectorAll('.js-litros-ordenha').forEach(
                function(campo) {
                    campo.addEventListener('input', atualizarTotaisOrdenha);
                }
            );

            document.querySelectorAll('.js-qualidade-ordenha').forEach(
                function(campo) {
                    campo.addEventListener('change', atualizarTotaisOrdenha);
                }
            );


            selecionarTodosOrdenha.addEventListener('change', function() {
                const selecionar = this.checked;

                document.querySelectorAll('.linha-animal-ordenha').forEach(
                    function(linha) {
                        // Seleciona somente os animais visíveis na pesquisa.
                        if (linha.hidden) {
                            return;
                        }

                        const checkbox = linha.querySelector(
                            '.js-selecionar-animal'
                        );

                        checkbox.checked = selecionar;
                        atualizarSelecaoAnimal(checkbox);
                    }
                );

                sincronizarSelecionarTodosOrdenha();
            });




            const pesquisaAnimaisOrdenha = document.getElementById(
                'pesquisaAnimaisOrdenha'
            );

            const limparPesquisaOrdenha = document.getElementById(
                'limparPesquisaOrdenha'
            );

            function filtrarAnimaisParaOrdenha() {
                const termo = pesquisaAnimaisOrdenha.value
                    .trim()
                    .toLocaleLowerCase('pt-BR');

                const linhas = document.querySelectorAll(
                    '.linha-animal-ordenha'
                );

                let encontrados = 0;

                linhas.forEach(function(linha) {
                    const identificacao = linha.querySelector(
                        '.identificacao-animal-ordenha'
                    );

                    const texto = identificacao ?
                        identificacao.textContent.toLocaleLowerCase('pt-BR') :
                        '';

                    const corresponde = texto.includes(termo);

                    linha.hidden = !corresponde;

                    if (corresponde) {
                        encontrados++;
                    }
                });

                limparPesquisaOrdenha.hidden = termo.length === 0;

                sincronizarSelecionarTodosOrdenha();

                return encontrados;
            }

            pesquisaAnimaisOrdenha.addEventListener(
                'input',
                filtrarAnimaisParaOrdenha
            );

            limparPesquisaOrdenha.addEventListener('click', function() {
                pesquisaAnimaisOrdenha.value = '';
                filtrarAnimaisParaOrdenha();
                pesquisaAnimaisOrdenha.focus();
            });






            const endpointProdutosLeite = <?= json_encode(
                                                BASE_URL . '/controller/ordenha.php?acao=produtos',
                                                JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                            ) ?>;

            let produtosLeiteCarregados = false;
            let carregandoProdutosLeite = false;

            async function carregarProdutosLeite() {
                const seletor = document.getElementById('produtoDestinoLeite');
                const mensagem = document.getElementById('mensagemProdutoLeite');

                if (
                    !seletor ||
                    carregandoProdutosLeite ||
                    produtosLeiteCarregados
                ) {
                    return;
                }

                carregandoProdutosLeite = true;
                seletor.disabled = true;
                seletor.replaceChildren(
                    new Option('Carregando produtos...', '')
                );
                mensagem.textContent = '';

                try {
                    const resposta = await fetch(endpointProdutosLeite, {
                        method: 'GET',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json'
                        }
                    });

                    const tipoConteudo = resposta.headers.get('content-type') || '';

                    if (!tipoConteudo.includes('application/json')) {
                        throw new Error(
                            'O Controller não retornou JSON. Confira a rota e a sessão.'
                        );
                    }

                    const dados = await resposta.json();

                    if (!resposta.ok || !dados.sucesso) {
                        throw new Error(
                            dados.mensagem || 'Não foi possível carregar os produtos.'
                        );
                    }

                    seletor.replaceChildren(
                        new Option('Selecione o produto...', '')
                    );

                    dados.produtos.forEach(function(produto) {
                        const opcao = new Option(
                            produto.nome,
                            String(produto.id)
                        );

                        seletor.add(opcao);
                    });

                    if (dados.produtos.length === 0) {
                        seletor.replaceChildren(
                            new Option('Nenhum produto de leite cadastrado', '')
                        );

                        mensagem.textContent =
                            '';
                    }

                    produtosLeiteCarregados = dados.produtos.length > 0;
                    seletor.disabled = dados.produtos.length === 0;

                } catch (erro) {
                    seletor.replaceChildren(
                        new Option('Não foi possível carregar os produtos', '')
                    );

                    mensagem.textContent = erro.message;
                    seletor.disabled = true;

                } finally {
                    carregandoProdutosLeite = false;
                }
            }



const modalConferenciaOrdenha = document.getElementById(
    'modalConferenciaOrdenha'
);

function abrirConferenciaOrdenha() {
    const form = document.getElementById('formAdicionarOrdenha');

    // Valida os campos obrigatórios do formulário original.
    if (!form.reportValidity()) {
        return;
    }

    const linhasSelecionadas = [
        ...document.querySelectorAll('.linha-animal-ordenha')
    ].filter(function(linha) {
        return linha.querySelector('.js-selecionar-animal').checked;
    });

    if (linhasSelecionadas.length === 0) {
        alert('Selecione pelo menos um animal para a ordenha.');
        return;
    }

    const campoProduto = document.getElementById('produtoDestinoLeite');

    if (!campoProduto || !campoProduto.value) {
        alert('Selecione o produto de destino.');
        campoProduto?.focus();
        return;
    }

    const data = document.getElementById('dataOrdenha').value;
    const periodo = document.getElementById('periodoOrdenha');

    let totalOrdenhado = 0;
    let totalAproveitavel = 0;

    const tbody = document.getElementById(
        'listaConferenciaOrdenha'
    );

    tbody.replaceChildren();

    linhasSelecionadas.forEach(function(linha) {
        const nome = linha.querySelector(
            '.identificacao-animal-ordenha strong'
        ).textContent.trim();

        const textoBrinco = linha.querySelector(
            '.identificacao-animal-ordenha small'
        ).textContent.trim();

        const brinco = textoBrinco.replace(/^Brinco:\s*/i, '');

        const campoLitros = linha.querySelector('.js-litros-ordenha');
        const campoQualidade = linha.querySelector('.js-qualidade-ordenha');

        const litros = Number(campoLitros.value);
        const qualidade = campoQualidade.value;
        const qualidadeTexto =
            campoQualidade.selectedOptions[0].textContent.trim();

        if (!Number.isFinite(litros) || litros <= 0) {
            campoLitros.reportValidity();
            campoLitros.focus();
            throw new Error('Informe uma quantidade válida de litros.');
        }

        const normal = qualidade === 'normal';

        totalOrdenhado += litros;

        if (normal) {
            totalAproveitavel += litros;
        }

        const tr = document.createElement('tr');

        const valores = [
            nome,
            brinco,
            (normal ? '+' : '−') + ' ' + formatarLitrosOrdenha(litros),
            qualidadeTexto,
            normal ? 'Entrada no estoque' : 'Não contabilizado'
        ];

        valores.forEach(function(valor, indice) {
            const td = document.createElement('td');
            td.textContent = valor;

            if (indice === 2 || indice === 4) {
                td.classList.add(
                    normal
                        ? 'conferencia-normal'
                        : 'conferencia-nao-normal'
                );
            }

            tr.appendChild(td);
        });

        tbody.appendChild(tr);
    });

    const partesData = data.split('-');

    document.getElementById('conferenciaData').textContent =
        partesData.length === 3
            ? `${partesData[2]}/${partesData[1]}/${partesData[0]}`
            : data;

    document.getElementById('conferenciaPeriodo').textContent =
        periodo.selectedOptions[0].textContent.trim();

    document.getElementById('conferenciaProduto').textContent =
        campoProduto.selectedOptions[0].textContent.trim();

    document.getElementById('conferenciaQuantidadeAnimais').textContent =
        String(linhasSelecionadas.length);

    document.getElementById('conferenciaTotalOrdenhado').textContent =
        formatarLitrosOrdenha(totalOrdenhado);

    document.getElementById('conferenciaTotalAproveitavel').textContent =
        formatarLitrosOrdenha(totalAproveitavel);

    // Alterna entre dois modais independentes.
    modalAdicionarOrdenha.classList.remove('active');
    modalAdicionarOrdenha.setAttribute('aria-hidden', 'true');

    modalConferenciaOrdenha.classList.add('active');
    modalConferenciaOrdenha.setAttribute('aria-hidden', 'false');

    document.body.style.overflow = 'hidden';
}

function voltarParaEdicaoOrdenha() {
    modalConferenciaOrdenha.classList.remove('active');
    modalConferenciaOrdenha.setAttribute('aria-hidden', 'true');

    modalAdicionarOrdenha.classList.add('active');
    modalAdicionarOrdenha.setAttribute('aria-hidden', 'false');

    document.body.style.overflow = 'hidden';
}

        </script>

</body>

</html>