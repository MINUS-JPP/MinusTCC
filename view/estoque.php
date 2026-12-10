<?php
require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/Estoque.php';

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

if (!$user) {
    header('Location: ' . BASE_URL . '/view/login.php');
    exit;
}

$usuarioId = get_current_user_id();

$estoque = new Estoque($conn);

// Categorias disponíveis para as fichas.
$categoriasEstoque = $estoque->listarCategorias($usuarioId);

// Pesquisa.
$pesquisaEstoque = $_GET['pesquisa'] ?? '';

if (!is_string($pesquisaEstoque)) {
    $pesquisaEstoque = '';
}

$pesquisaEstoque = mb_substr(
    trim($pesquisaEstoque),
    0,
    100,
    'UTF-8'
);

// Filtro por situação.
// Filtro por situação.
$statusEstoque = $_GET['status'] ?? 'todos';

if (
    !is_string($statusEstoque) ||
    !in_array(
        $statusEstoque,
        [
            'todos',
            'baixo',
            'em_estoque',
            'esgotado',
            'desativados'
        ],
        true
    )
) {
    $statusEstoque = 'todos';
}

// Identifica qual área do Estoque será exibida.
$visaoEstoque = $_GET['visao'] ?? 'produtos';

if (
    !is_string($visaoEstoque) ||
    !in_array($visaoEstoque, ['produtos', 'movimentacoes'], true)
) {
    $visaoEstoque = 'produtos';
}

// Filtros utilizados na ficha de Movimentações.
$tipoMovimentacao = $_GET['tipo_movimentacao'] ?? 'todos';

if (
    !is_string($tipoMovimentacao) ||
    !in_array(
        $tipoMovimentacao,
        ['todos', 'entrada', 'saida', 'descarte'],
        true
    )
) {
    $tipoMovimentacao = 'todos';
}

$dataInicioMovimentacao = $_GET['data_inicio'] ?? '';

if (!is_string($dataInicioMovimentacao)) {
    $dataInicioMovimentacao = '';
}

$dataFimMovimentacao = $_GET['data_fim'] ?? '';

if (!is_string($dataFimMovimentacao)) {
    $dataFimMovimentacao = '';
}

// Produto selecionado no filtro do histórico.
$produtoMovimentacaoRecebido = $_GET['produto_movimentacao'] ?? '';

$idProdutoMovimentacao = null;

if (
    is_string($produtoMovimentacaoRecebido) &&
    $produtoMovimentacaoRecebido !== ''
) {
    $produtoValidado = filter_var(
        $produtoMovimentacaoRecebido,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($produtoValidado !== false) {
        $idProdutoMovimentacao = (int) $produtoValidado;
    }
}

// Categoria selecionada.
$categoriaRecebida = $_GET['categoria'] ?? 'todos';

$categoriaId = null;
$categoriaAtiva = [
    'id' => null,
    'nome' => 'Todos os produtos',
    'total_produtos' => 0
];

foreach ($categoriasEstoque as $categoria) {
    $categoriaAtiva['total_produtos'] +=
        (int) $categoria['total_produtos'];
}

if (
    is_string($categoriaRecebida) &&
    $categoriaRecebida !== 'todos'
) {
    $categoriaInformada = filter_var(
        $categoriaRecebida,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($categoriaInformada !== false) {
        foreach ($categoriasEstoque as $categoria) {
            if (
                (int) $categoria['id'] ===
                (int) $categoriaInformada
            ) {
                $categoriaId = (int) $categoria['id'];
                $categoriaAtiva = $categoria;
                break;
            }
        }
    }
}


// Indicadores gerais do Estoque.
$resumoEstoque = $estoque->obterResumo($usuarioId);
// Indicadores gerais do Estoque.
$resumoEstoque = $estoque->obterResumo($usuarioId);

// Inicializa as listas utilizadas pela página.
$produtosEstoque = [];
$movimentacoesEstoque = [];
$produtosFiltroMovimentacoes = [];
$movimentacoesPorDia = [];

if ($visaoEstoque === 'movimentacoes') {

    // Carrega todos os produtos do usuário para o seletor.
    $produtosFiltroMovimentacoes = $estoque->listarProdutos(
        $usuarioId,
        null,
        '',
        'todos'
    );

    // Confirma que o produto selecionado pertence ao usuário.
    $idsProdutos = array_map(
        static function ($produto) {
            return (int) $produto['id'];
        },
        $produtosFiltroMovimentacoes
    );

    if (
        $idProdutoMovimentacao !== null &&
        !in_array($idProdutoMovimentacao, $idsProdutos, true)
    ) {
        $idProdutoMovimentacao = null;
    }

    // Consulta o histórico com todos os filtros selecionados.
    $movimentacoesEstoque = $estoque->listarMovimentacoes(
        $usuarioId,
        $pesquisaEstoque,
        $tipoMovimentacao,
        $dataInicioMovimentacao,
        $dataFimMovimentacao,
        $idProdutoMovimentacao
    );

    // Agrupa as movimentações pela data registrada no banco.
    foreach ($movimentacoesEstoque as $movimentacao) {
        $dataMovimentacao = (string) $movimentacao['data_movimentacao'];

        $dia = substr($dataMovimentacao, 0, 10);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dia)) {
            $dia = 'sem-data';
        }

        if (!isset($movimentacoesPorDia[$dia])) {
            $movimentacoesPorDia[$dia] = [];
        }

        $movimentacoesPorDia[$dia][] = $movimentacao;
    }
} else {

    // Carrega os produtos da categoria selecionada.
    $produtosEstoque = $estoque->listarProdutos(
        $usuarioId,
        $categoriaId,
        $pesquisaEstoque,
        $statusEstoque
    );
}


// Monta o link da ficha Movimentações.
$urlMovimentacoes = BASE_URL . '/view/estoque.php?visao=movimentacoes';

// Monta os links das fichas preservando os filtros atuais.
$urlCategoria = static function (
    $categoria,
    $pesquisa = '',
    $status = 'todos'
) {
    return BASE_URL . '/view/estoque.php?' . http_build_query([
        'categoria' => $categoria,
        'pesquisa' => $pesquisa,
        'status' => $status
    ]);
};

$esc = static function ($valor) {
    return htmlspecialchars(
        (string) $valor,
        ENT_QUOTES,
        'UTF-8'
    );
};

$formatarQuantidade = static function ($valor) {
    return number_format((float) $valor, 2, ',', '.');
};

$totalProdutos = (int) ($resumoEstoque['total_produtos'] ?? 0);
$totalEstoqueBaixo = (int) ($resumoEstoque['produtos_baixo'] ?? 0);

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
    <script src="<?php echo BASE_URL; ?>/./public/js/scripts.js"></script>


    <link
        rel="stylesheet"
        href="<?php echo BASE_URL; ?>/./public/css/cssEstoque.css">
</head>

<body>

    <!-- Estrutura padrão das páginas -->

    <aside class="NavBarLateral">
        <div>
            <div class="logo">
                <img
                    src="/MinusTCC/public/img/MinusHorizontal.png"
                    alt="Minus - Agronegócio e Pecuária">
            </div>


            <ul class="NavBarLateral-menu">
                <li><a href="<?php echo BASE_URL; ?>/index.php">Início</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
                <li class="active"><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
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
            <div
                class="user-profile"
                onclick="abrirModalPerfil()"
                style="cursor: pointer;">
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
                        <?php echo $esc($user['nome']); ?>
                    </div>

                </div>
            </div>
        </header>

        <main class="estoque-conteudo">

            <?php echo get_flash_message(); ?>

            <section class="estoque-resumo">
                <div class="estoque-indicador">
                    <span class="estoque-indicador-label">
                        Produtos cadastrados
                    </span>

                    <strong class="estoque-indicador-valor">
                        <?php echo number_format($totalProdutos, 0, ',', '.'); ?>
                    </strong>
                </div>

                <div class="estoque-indicador">
                    <span class="estoque-indicador-label">
                        Estoque baixo
                    </span>

                    <strong class="estoque-indicador-valor">
                        <?php echo number_format($totalEstoqueBaixo, 0, ',', '.'); ?>
                    </strong>
                </div>
            </section>

            <section class="estoque-painel">

                <div class="estoque-painel-cabecalho">
                    <div>
                        <h2>Estoque</h2>
                        <p>Consulte os produtos e acompanhe suas quantidades.</p>
                    </div>
                </div>

                <!-- Fichas de categorias -->

                <nav
                    class="estoque-fichas"
                    aria-label="Categorias de estoque">
                    <a
                        href="<?php echo $esc($urlCategoria('todos')); ?>"
                        class="estoque-ficha <?php echo $visaoEstoque === 'produtos' && $categoriaId === null ? 'ativa' : ''; ?>"
                        <?php echo $visaoEstoque === 'produtos' && $categoriaId === null ? 'aria-current="page"' : ''; ?>>
                        <span>Todos</span>

                        <span class="estoque-ficha-contagem">
                            <?php echo number_format($totalProdutos, 0, ',', '.'); ?>
                        </span>
                    </a>

                    <?php foreach ($categoriasEstoque as $categoria): ?>



                        <?php
                        // Obtém o ID da categoria que está sendo percorrida.
                        $idCategoria = (int) $categoria['id'];

                        // Marca como ativa somente a categoria selecionada
                        // quando a visualização atual é a lista de produtos.
                        $fichaAtiva =
                            $visaoEstoque === 'produtos' &&
                            $categoriaId === $idCategoria;
                        ?>

                        <a
                            href="<?php echo $esc($urlCategoria($idCategoria)); ?>"
                            class="estoque-ficha <?php echo $fichaAtiva ? 'ativa' : ''; ?>"
                            <?php echo $fichaAtiva ? 'aria-current="page"' : ''; ?>>
                            <span>
                                <?php echo $esc($categoria['nome']); ?>
                            </span>

                            <span class="estoque-ficha-contagem">
                                <?php
                                echo number_format(
                                    (int) $categoria['total_produtos'],
                                    0,
                                    ',',
                                    '.'
                                );
                                ?>
                            </span>
                        </a>

                    <?php endforeach; ?>
                    <a
                        href="<?php echo $esc($urlMovimentacoes); ?>"
                        class="estoque-ficha estoque-ficha-movimentacoes <?php echo $visaoEstoque === 'movimentacoes' ? 'ativa' : ''; ?>"
                        <?php echo $visaoEstoque === 'movimentacoes' ? 'aria-current="page"' : ''; ?>>
                        <span>Movimentações</span>
                    </a>
                </nav>
                <div class="estoque-listagem">

                    <?php if ($visaoEstoque === 'movimentacoes'): ?>

                        <!-- FILTROS DE MOVIMENTAÇÕES -->

                        <form
                            class="estoque-filtros"
                            action="<?php echo BASE_URL; ?>/view/estoque.php"
                            method="get">

                            <input type="hidden" name="visao" value="movimentacoes">

                            <label class="estoque-campo-status">
                                <span>Produto</span>

                                <select name="produto_movimentacao">
                                    <option value="">
                                        Todos os produtos
                                    </option>

                                    <?php foreach ($produtosFiltroMovimentacoes as $produtoFiltro): ?>

                                        <option
                                            value="<?php echo (int) $produtoFiltro['id']; ?>"
                                            <?php echo $idProdutoMovimentacao === (int) $produtoFiltro['id'] ? 'selected' : ''; ?>>
                                            <?php echo $esc($produtoFiltro['nome']); ?>
                                        </option>

                                    <?php endforeach; ?>
                                </select>
                            </label>

                            <label class="estoque-campo-pesquisa">
                                <span class="estoque-texto-acessivel">
                                    Pesquisar movimentações
                                </span>

                                <input
                                    type="search"
                                    name="pesquisa"
                                    placeholder="Pesquisar produto..."
                                    value="<?php echo $esc($pesquisaEstoque); ?>">
                            </label>

                            <label>
                                <span class="estoque-texto-acessivel">
                                    Tipo de movimentação
                                </span>

                                <select name="tipo_movimentacao">
                                    <option
                                        value="todos"
                                        <?php echo $tipoMovimentacao === 'todos' ? 'selected' : ''; ?>>
                                        Todos os tipos
                                    </option>

                                    <option
                                        value="entrada"
                                        <?php echo $tipoMovimentacao === 'entrada' ? 'selected' : ''; ?>>
                                        Entrada
                                    </option>

                                    <option
                                        value="saida"
                                        <?php echo $tipoMovimentacao === 'saida' ? 'selected' : ''; ?>>
                                        Saída
                                    </option>

                                    <option
                                        value="descarte"
                                        <?php echo $tipoMovimentacao === 'descarte' ? 'selected' : ''; ?>>
                                        Descarte
                                    </option>
                                </select>
                            </label>

                            <label>
                                <span>Data inicial</span>
                                <input
                                    type="date"
                                    name="data_inicio"
                                    value="<?php echo $esc($dataInicioMovimentacao); ?>">
                            </label>

                            <label>
                                <span>Data final</span>
                                <input
                                    type="date"
                                    name="data_fim"
                                    value="<?php echo $esc($dataFimMovimentacao); ?>">
                            </label>


                            <button type="submit" class="estoque-botao-filtrar">
                                Filtrar
                            </button>




                            <a
                                href="<?php echo BASE_URL; ?>/view/estoque.php?visao=movimentacoes"
                                class="estoque-limpar-filtros">
                                Limpar filtros
                            </a>
                        </form>

                        <!-- CABEÇALHO DO HISTÓRICO -->

                        <div class="estoque-listagem-cabecalho">
                            <div>
                                <h3>Histórico de movimentações</h3>

                                <p>
                                    <?php
                                    echo number_format(
                                        count($movimentacoesEstoque),
                                        0,
                                        ',',
                                        '.'
                                    );
                                    ?>
                                    movimentação(ões) encontrada(s)
                                </p>
                            </div>
                        </div>

                        <!-- TABELA DE MOVIMENTAÇÕES -->

                        <div class="estoque-historico-dias">

                            <?php if (empty($movimentacoesPorDia)): ?>

                                <div class="estoque-sem-resultados">
                                    Nenhuma movimentação encontrada para os filtros selecionados.
                                </div>

                            <?php else: ?>

                                <?php foreach ($movimentacoesPorDia as $dia => $movimentacoesDoDia): ?>

                                    <?php
                                    $timestampDia = strtotime($dia);

                                    $diaExibicao = $timestampDia !== false
                                        ? date('d/m/Y', $timestampDia)
                                        : 'Data indisponível';
                                    ?>

                                    <section class="estoque-dia-movimentacoes">

                                        <header class="estoque-dia-cabecalho">
                                            <h4>
                                                <?php echo $esc($diaExibicao); ?>
                                            </h4>

                                            <span>
                                                <?php
                                                echo count($movimentacoesDoDia);
                                                ?>
                                                movimentação(ões)
                                            </span>
                                        </header>

                                        <div class="estoque-dia-lista">

                                            <?php foreach ($movimentacoesDoDia as $movimentacao): ?>

                                                <?php
                                                $tipo = $movimentacao['tipo_movimentacao'];

                                                $tiposMovimentacao = [
                                                    'entrada' => 'Entrada',
                                                    'saida' => 'Saída',
                                                    'descarte' => 'Descarte'
                                                ];

                                                $tipoExibicao =
                                                    $tiposMovimentacao[$tipo] ?? 'Não identificado';

                                                $timestamp = strtotime(
                                                    $movimentacao['data_movimentacao']
                                                );

                                                $horaExibicao = $timestamp !== false
                                                    ? date('H:i', $timestamp)
                                                    : '—';

                                                if ($tipo === 'entrada') {
                                                    $sinal = '+';
                                                    $classeValor = 'estoque-valor-entrada';
                                                } elseif ($tipo === 'saida') {
                                                    $sinal = '−';
                                                    $classeValor = 'estoque-valor-saida';
                                                } else {
                                                    $sinal = '−';
                                                    $classeValor = 'estoque-valor-descarte';
                                                }

                                                $unidade = $movimentacao['unidade_medida'] ?? '';
                                                ?>

                                                <article class="estoque-movimentacao-item">

                                                    <div class="estoque-movimentacao-detalhes">

                                                        <span class="estoque-movimentacao-hora">
                                                            <?php echo $esc($horaExibicao); ?>
                                                        </span>

                                                        <div class="estoque-movimentacao-principal">

                                                            <strong class="estoque-produto-nome">
                                                                <?php echo $esc($movimentacao['produto']); ?>
                                                            </strong>

                                                            <span class="estoque-movimentacao-etiqueta estoque-movimentacao-<?php echo $esc($tipo); ?>">
                                                                <?php echo $esc($tipoExibicao); ?>
                                                            </span>

                                                        </div>

                                                        <p class="estoque-movimentacao-observacoes">
                                                            <?php
                                                            echo $esc(
                                                                $movimentacao['observacoes'] ?: 'Sem observações'
                                                            );
                                                            ?>
                                                        </p>

                                                    </div>

                                                    <strong class="estoque-valor-movimentacao <?php echo $esc($classeValor); ?>">
                                                        <?php
                                                        echo $sinal .
                                                            $formatarQuantidade($movimentacao['quantidade']) .
                                                            ($unidade !== '' ? ' ' . $esc($unidade) : '');
                                                        ?>
                                                    </strong>

                                                </article>

                                            <?php endforeach; ?>

                                        </div>

                                    </section>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </div>
                    <?php else: ?>

                        <!-- FILTROS DE PRODUTOS -->

                        <form
                            class="estoque-filtros"
                            action="<?php echo BASE_URL; ?>/view/estoque.php"
                            method="get">

                            <input type="hidden" name="visao" value="produtos">

                            <input
                                type="hidden"
                                name="categoria"
                                value="<?php echo $esc($categoriaId ?? 'todos'); ?>">

                            <label class="estoque-campo-pesquisa">
                                <span class="estoque-texto-acessivel">
                                    Pesquisar produto
                                </span>

                                <input
                                    type="search"
                                    name="pesquisa"
                                    placeholder="Pesquisar produto..."
                                    value="<?php echo $esc($pesquisaEstoque); ?>">
                            </label>

                            <label class="estoque-campo-status">
                                <span class="estoque-texto-acessivel">
                                    Situação do estoque
                                </span>

                                <select name="status">
                                    <option
                                        value="todos"
                                        <?php echo $statusEstoque === 'todos' ? 'selected' : ''; ?>>
                                        Todas as situações
                                    </option>

                                    <option
                                        value="em_estoque"
                                        <?php echo $statusEstoque === 'em_estoque' ? 'selected' : ''; ?>>
                                        Em estoque
                                    </option>

                                    <option
                                        value="baixo"
                                        <?php echo $statusEstoque === 'baixo' ? 'selected' : ''; ?>>
                                        Estoque baixo
                                    </option>

                                    <option
                                        value="esgotado"
                                        <?php echo $statusEstoque === 'esgotado' ? 'selected' : ''; ?>>
                                        Esgotados
                                    </option>

                                    <option
                                        value="desativados"
                                        <?php echo $statusEstoque === 'desativados' ? 'selected' : ''; ?>>
                                        Desativados
                                    </option>
                                </select>
                            </label>


                            <button
                                type="button"
                                class="estoque-botao-filtrar"
                                onclick="abrirModalNovoProduto()">
                                + Novo Produto
                            </button>

                            <button type="submit" class="estoque-botao-filtrar">
                                Filtrar
                            </button>

                            <a
                                href="<?php echo $esc($urlCategoria($categoriaId ?? 'todos')); ?>"
                                class="estoque-limpar-filtros">
                                Limpar filtros
                            </a>
                        </form>

                        <!-- CABEÇALHO DOS PRODUTOS -->

                        <div class="estoque-listagem-cabecalho">
                            <div>
                                <h3><?php echo $esc($categoriaAtiva['nome']); ?></h3>

                                <p>
                                    <?php
                                    echo number_format(
                                        count($produtosEstoque),
                                        0,
                                        ',',
                                        '.'
                                    );
                                    ?>
                                    produto(s) encontrado(s)
                                </p>
                            </div>
                        </div>

                        <!-- TABELA ÚNICA DE PRODUTOS -->

                        <div class="estoque-tabela-container" style="max-height: 400px; overflow-y: auto; overflow-x: auto;">
                            <table class="estoque-tabela">
                                <thead>
                                    <tr>
                                        <th scope="col">Produto</th>
                                        <th scope="col">Categoria</th>
                                        <th scope="col">Unidade</th>
                                        <th scope="col">Saldo</th>
                                        <th scope="col">Estoque mínimo</th>
                                        <th scope="col">Situação</th>
                                        <th scope="col">Ações</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <?php if (empty($produtosEstoque)): ?>

                                        <tr>
                                            <td colspan="7" class="estoque-sem-resultados">
                                                Nenhum produto encontrado para os filtros selecionados.
                                            </td>
                                        </tr>

                                    <?php else: ?>

                                        <?php foreach ($produtosEstoque as $produto): ?>

                                            <?php
                                            $statusProduto = $produto['status_estoque'] ?? '';

                                            if ($statusProduto === 'desativado') {
                                                $classeLinha = 'estoque-produto-desativado';
                                            } elseif (
                                                $statusProduto === 'esgotado' ||
                                                (float) $produto['saldo_atual'] <= 0
                                            ) {
                                                $classeLinha = 'estoque-produto-esgotado';
                                            } else {
                                                $classeLinha = '';
                                            }
                                            ?>

                                            <tr class="<?php echo $esc($classeLinha); ?>">

                                                <td class="estoque-produto-nome">
                                                    <?php echo $esc($produto['nome']); ?>
                                                </td>

                                                <td>
                                                    <?php echo $esc($produto['categoria']); ?>
                                                </td>

                                                <td>
                                                    <?php echo $esc($produto['unidade_medida']); ?>
                                                </td>

                                                <td>
                                                    <?php echo $formatarQuantidade($produto['saldo_atual']); ?>
                                                </td>

                                                <td>
                                                    <?php echo $formatarQuantidade($produto['estoque_minimo']); ?>
                                                </td>

                                                <td>
                                                    <?php if ($statusProduto === 'desativado'): ?>

                                                        <span class="estoque-status estoque-status-desativado">
                                                            Desativado
                                                        </span>

                                                    <?php elseif ($statusProduto === 'esgotado'): ?>

                                                        <span class="estoque-status estoque-status-esgotado">
                                                            Esgotado
                                                        </span>

                                                    <?php elseif ($statusProduto === 'para_venda'): ?>

                                                        <span class="estoque-status estoque-status-normal">
                                                            Para venda
                                                        </span>

                                                    <?php elseif ($statusProduto === 'baixo'): ?>

                                                        <span class="estoque-status estoque-status-baixo">
                                                            Estoque baixo
                                                        </span>

                                                    <?php else: ?>

                                                        <span class="estoque-status estoque-status-normal">
                                                            Em estoque
                                                        </span>

                                                    <?php endif; ?>
                                                </td>

                                                <td>
                                                    <?php if ($statusProduto === 'desativado'): ?>

                                                        <form
                                                            action="<?php echo BASE_URL; ?>/controller/estoque.php"
                                                            method="POST"
                                                            onsubmit="return confirm('Deseja reativar este produto?');">

                                                            <input
                                                                type="hidden"
                                                                name="acao"
                                                                value="reativar_produto">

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
                                                                name="id_produto"
                                                                value="<?php echo (int) $produto['id']; ?>">

                                                            <input
                                                                type="hidden"
                                                                name="categoria_retorno"
                                                                value="<?php echo $esc($categoriaId ?? 'todos'); ?>">

                                                            <button type="submit" class="estoque-botao-filtrar">
                                                                Reativar
                                                            </button>
                                                        </form>

                                                    <?php else: ?><div class="estoque-acoes">
                                                            <button
                                                                type="button"
                                                                class="estoque-botao-filtrar"
                                                                data-id="<?php echo (int) $produto['id']; ?>"
                                                                data-nome="<?php echo $esc($produto['nome']); ?>"
                                                                data-categoria="<?php echo (int) $produto['id_categoria']; ?>"
                                                                data-unidade="<?php echo $esc($produto['unidade_medida']); ?>"
                                                                data-minimo="<?php echo $esc($produto['estoque_minimo']); ?>"
                                                                onclick="abrirModalEditarProduto(this)">
                                                                Editar
                                                            </button>

                                                            <button
                                                                type="button"
                                                                class="estoque-botao-filtrar"
                                                                data-id="<?php echo (int) $produto['id']; ?>"
                                                                data-nome="<?php echo $esc($produto['nome']); ?>"
                                                                data-unidade="<?php echo $esc($produto['unidade_medida']); ?>"
                                                                onclick="abrirModalMovimentacao(this)">
                                                                Movimentar
                                                            </button>

                                                            <form
                                                                action="<?php echo BASE_URL; ?>/controller/estoque.php"
                                                                method="POST"
                                                                onsubmit="return confirm('Deseja realmente desativar este produto?');">

                                                                <input
                                                                    type="hidden"
                                                                    name="acao"
                                                                    value="desativar_produto">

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
                                                                    name="id_produto"
                                                                    value="<?php echo (int) $produto['id']; ?>">

                                                                <input
                                                                    type="hidden"
                                                                    name="categoria_retorno"
                                                                    value="<?php echo $esc($categoriaId ?? 'todos'); ?>">

                                                                <button type="submit" class="btn-cancelar">
                                                                    Desativar
                                                                </button>
                                                            </form>

                                                        </div>



                                                    <?php endif; ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php endif; ?>

                </div><!-- Fecha .estoque-listagem -->








    </div>

    </section>

    </main>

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




    <!-- Modal de edição de produto -->

    <div id="modalEditarProduto" class="modal-overlay">
        <div class="modal-container">

            <div class="modal-header">
                <h3>Editar produto</h3>

                <button
                    type="button"
                    class="modal-close"
                    onclick="fecharModalEditarProduto()">
                    &times;
                </button>
            </div>

            <form
                action="<?php echo BASE_URL; ?>/controller/estoque.php"
                method="POST">

                <input
                    type="hidden"
                    name="acao"
                    value="atualizar_produto">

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
                    name="id_produto"
                    id="editarIdProduto">

                <input
                    type="hidden"
                    name="categoria_retorno"
                    value="<?php echo $esc($categoriaId ?? 'todos'); ?>">

                <div class="modal-body">

                    <div class="campo-modal">
                        <label for="editarCategoriaProduto">
                            Categoria
                        </label>

                        <select
                            name="id_categoria"
                            id="editarCategoriaProduto"
                            required>

                            <?php foreach ($categoriasEstoque as $categoria): ?>
                                <option
                                    value="<?php echo (int) $categoria['id']; ?>">
                                    <?php echo $esc($categoria['nome']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="campo-modal">
                        <label for="editarNomeProduto">
                            Nome do produto
                        </label>

                        <input
                            type="text"
                            name="nome"
                            id="editarNomeProduto"
                            maxlength="100"
                            required>
                    </div>

                    <div class="campo-modal">
                        <label for="editarUnidadeProduto">
                            Unidade de medida
                        </label>

                        <select
                            name="unidade_medida"
                            id="editarUnidadeProduto"
                            required>

                            <option value="kg">Quilogramas (kg)</option>
                            <option value="litros">Litros</option>
                            <option value="doses">Doses</option>
                            <option value="unidades">Unidades</option>
                            <option value="frascos">Frascos</option>
                            <option value="fardo">Fardos</option>

                        </select>
                    </div>

                    <div class="campo-modal">
                        <label for="editarEstoqueMinimo">
                            Estoque mínimo
                        </label>

                        <input
                            type="number"
                            name="estoque_minimo"
                            id="editarEstoqueMinimo"
                            min="0"
                            step="0.01"
                            required>
                    </div>

                    <small>
                        O saldo atual não é modificado por esta edição.
                    </small>

                </div>

                <div class="modal-footer">
                    <button
                        type="button"
                        class="btn-cancelar"
                        onclick="fecharModalEditarProduto()">
                        Cancelar
                    </button>

                    <button type="submit" class="btn-salvar">
                        Salvar alterações
                    </button>
                </div>

            </form>
        </div>
    </div>




    <!-- Modal de cadastro de produto -->

    <div id="modalNovoProduto" class="modal-overlay">
        <div class="modal-container">

            <div class="modal-header">
                <h3>Cadastrar novo produto</h3>

                <button
                    type="button"
                    class="modal-close"
                    onclick="fecharModalNovoProduto()">
                    &times;
                </button>
            </div>

            <form
                action="<?php echo BASE_URL; ?>/controller/estoque.php"
                method="POST">

                <input
                    type="hidden"
                    name="acao"
                    value="cadastrar_produto">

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
                    name="categoria_retorno"
                    value="<?php echo $esc($categoriaId ?? 'todos'); ?>">

                <div class="modal-body">

                    <div class="campo-modal">
                        <label for="categoriaNovoProduto">
                            Categoria
                        </label>

                        <select
                            id="categoriaNovoProduto"
                            name="id_categoria"
                            required>

                            <option value="" disabled selected>
                                Selecione uma categoria
                            </option>

                            <?php foreach ($categoriasEstoque as $categoria): ?>
                                <option
                                    value="<?php echo (int) $categoria['id']; ?>">
                                    <?php echo $esc($categoria['nome']); ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="campo-modal">
                        <label for="nomeNovoProduto">
                            Nome do produto
                        </label>

                        <input
                            type="text"
                            id="nomeNovoProduto"
                            name="nome"
                            maxlength="100"
                            placeholder="Ex.: Ração para vacas leiteiras"
                            required>
                    </div>

                    <div class="campo-modal">
                        <label for="unidadeNovoProduto">
                            Unidade de medida
                        </label>

                        <select
                            id="unidadeNovoProduto"
                            name="unidade_medida"
                            required>

                            <option value="" disabled selected>
                                Selecione uma unidade
                            </option>

                            <option value="kg">Quilogramas (kg)</option>
                            <option value="litros">Litros</option>
                            <option value="doses">Doses</option>
                            <option value="unidades">Unidades</option>
                            <option value="frascos">Frascos</option>
                            <option value="fardo">Fardos</option>

                        </select>
                    </div>

                    <div class="campo-modal">
                        <label for="estoqueInicialNovoProduto">
                            Estoque inicial
                        </label>

                        <input
                            type="number"
                            id="estoqueInicialNovoProduto"
                            name="estoque_inicial"
                            min="0"
                            step="0.01"
                            value="0"
                            required>

                    </div>

                    <div class="campo-modal">
                        <label for="estoqueMinimoNovoProduto">
                            Estoque mínimo
                        </label>

                        <input
                            type="number"
                            id="estoqueMinimoNovoProduto"
                            name="estoque_minimo"
                            min="0"
                            step="0.01"
                            value="0"
                            required>

                        <small>
                            Utilizado para alertar sobre estoque baixo.
                            A categoria Leite não utiliza estoque mínimo.
                        </small>
                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-cancelar"
                        onclick="fecharModalNovoProduto()">
                        Cancelar
                    </button>

                    <button
                        type="submit"
                        class="btn-salvar">
                        Cadastrar produto
                    </button>

                </div>

            </form>

        </div>
    </div>


    <!-- Modal de movimentação do estoque -->

    <div id="modalMovimentacaoEstoque" class="modal-overlay">
        <div class="modal-container">

            <div class="modal-header">
                <h3>Movimentar estoque</h3>

                <button
                    type="button"
                    class="modal-close"
                    onclick="fecharModalMovimentacao()">
                    &times;
                </button>
            </div>

            <form
                action="<?php echo BASE_URL; ?>/controller/estoque.php"
                method="POST">

                <input
                    type="hidden"
                    name="acao"
                    value="registrar_movimentacao">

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
                    name="id_produto"
                    id="movimentacaoIdProduto">

                <input
                    type="hidden"
                    name="categoria_retorno"
                    value="<?php echo $esc($categoriaId ?? 'todos'); ?>">

                <div class="modal-body">

                    <div class="campo-modal">
                        <label>Produto selecionado</label>

                        <p id="movimentacaoNomeProduto"></p>
                    </div>

                    <div class="campo-modal">
                        <label>Unidade de medida</label>

                        <p id="movimentacaoUnidadeProduto"></p>
                    </div>

                    <div class="campo-modal">
                        <label for="tipoMovimentacaoEstoque">
                            Tipo de movimentação
                        </label>

                        <select
                            name="tipo_movimentacao"
                            id="tipoMovimentacaoEstoque"
                            required>

                            <option value="entrada">Entrada</option>
                            <option value="saida">Saída</option>
                            <option value="descarte">Descarte</option>

                        </select>
                    </div>

                    <div class="campo-modal">
                        <label for="quantidadeMovimentacao">
                            Quantidade
                        </label>

                        <input
                            type="number"
                            name="quantidade"
                            id="quantidadeMovimentacao"
                            min="0.01"
                            step="0.01"
                            required>

                        <small>
                            Informe uma quantidade maior que zero.
                        </small>
                    </div>

                    <div class="campo-modal">
                        <label for="observacoesMovimentacao">
                            Observações
                        </label>

                        <textarea
                            name="observacoes"
                            id="observacoesMovimentacao"
                            rows="3"
                            maxlength="1000"
                            placeholder="Motivo da entrada, saída ou descarte..."></textarea>
                    </div>

                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-cancelar"
                        onclick="fecharModalMovimentacao()">
                        Cancelar
                    </button>

                    <button
                        type="submit"
                        class="btn-salvar">
                        Registrar movimentação
                    </button>

                </div>

            </form>

        </div>
    </div>



    <script>
        function abrirModalNovoProduto() {
            const modal = document.getElementById('modalNovoProduto');

            modal.classList.add('active');

            document.getElementById('nomeNovoProduto').focus();
        }

        function fecharModalNovoProduto() {
            document.getElementById('modalNovoProduto')
                .classList.remove('active');
        }

        function abrirModalPerfil() {
            document.getElementById('modalPerfil')
                .classList.add('active');
        }

        function fecharModalPerfil() {
            document.getElementById('modalPerfil')
                .classList.remove('active');
        }

        function previewFoto(event) {
            const arquivo = event.target.files[0];

            if (!arquivo) {
                return;
            }

            const reader = new FileReader();

            reader.onload = function() {
                const preview = document.getElementById('previewAvatar');
                const icon = document.getElementById('avatarIcon');

                preview.src = reader.result;
                preview.style.display = 'block';

                if (icon) {
                    icon.style.display = 'none';
                }
            };

            reader.readAsDataURL(arquivo);
        }

        function habilitarTrocaSenha() {
            const campoSenha = document.getElementById('senha');

            campoSenha.removeAttribute('readonly');
            campoSenha.value = '';
            campoSenha.focus();
            campoSenha.placeholder = 'Digite a nova senha';
        }



        function abrirModalEditarProduto(botao) {
            document.getElementById('editarIdProduto').value =
                botao.dataset.id;

            document.getElementById('editarNomeProduto').value =
                botao.dataset.nome;

            document.getElementById('editarCategoriaProduto').value =
                botao.dataset.categoria;

            document.getElementById('editarUnidadeProduto').value =
                botao.dataset.unidade;

            document.getElementById('editarEstoqueMinimo').value =
                botao.dataset.minimo;

            document.getElementById('modalEditarProduto')
                .classList.add('active');
        }

        function fecharModalEditarProduto() {
            document.getElementById('modalEditarProduto')
                .classList.remove('active');
        }




        function abrirModalMovimentacao(botao) {
            document.getElementById('movimentacaoIdProduto').value =
                botao.dataset.id;

            document.getElementById('movimentacaoNomeProduto').textContent =
                botao.dataset.nome;

            document.getElementById('movimentacaoUnidadeProduto').textContent =
                botao.dataset.unidade;

            document.getElementById('tipoMovimentacaoEstoque').value =
                'entrada';

            document.getElementById('quantidadeMovimentacao').value = '';

            document.getElementById('observacoesMovimentacao').value = '';

            document.getElementById('modalMovimentacaoEstoque')
                .classList.add('active');

            document.getElementById('quantidadeMovimentacao').focus();
        }

        function fecharModalMovimentacao() {
            document.getElementById('modalMovimentacaoEstoque')
                .classList.remove('active');
        }
    </script>

</body>

</html>