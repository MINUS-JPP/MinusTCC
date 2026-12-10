<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/Estoque.php';

// Verifica se o usuário está autenticado.
if (!is_logged_in()) {
    redirect(BASE_URL . '/view/login.php');
}

$conn = get_db_connection();

$estoque = new Estoque($conn);

$usuarioId = (int) get_current_user_id();

// Processa o cadastro de um produto enviado pelo formulário.
// Processa as operações de produtos do estoque.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {

    $categoriaDestino = $_POST['categoria_retorno'] ?? 'todos';

    if (!is_scalar($categoriaDestino)) {
        $categoriaDestino = 'todos';
    }

    $categoriaDestino = (string) $categoriaDestino;

    if (
        $categoriaDestino !== 'todos' &&
        filter_var(
            $categoriaDestino,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) === false
    ) {
        $categoriaDestino = 'todos';
    }

    $destino = BASE_URL . '/view/estoque.php?' . http_build_query([
        'visao' => 'produtos',
        'categoria' => $categoriaDestino
    ]);

    try {
        // Valida o token de segurança do formulário.
        if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException(
                'Formulário expirado. Atualize a página e tente novamente.'
            );
        }

        $acao = $_POST['acao'] ?? '';

        if (!is_string($acao)) {
            throw new InvalidArgumentException('Operação inválida.');
        }

        switch ($acao) {

            case 'cadastrar_produto':

                $dadosProduto = [
                    'id_categoria' => $_POST['id_categoria'] ?? null,
                    'nome' => $_POST['nome'] ?? '',
                    'unidade_medida' => $_POST['unidade_medida'] ?? '',
                    'estoque_inicial' => $_POST['estoque_inicial'] ?? '0',
                    'estoque_minimo' => $_POST['estoque_minimo'] ?? '0'
                ];

                $resultado = $estoque->cadastrarProduto(
                    $usuarioId,
                    $dadosProduto
                );

                break;

            case 'atualizar_produto':

                $dadosProduto = [
                    'id_categoria' => $_POST['id_categoria'] ?? null,
                    'nome' => $_POST['nome'] ?? '',
                    'unidade_medida' => $_POST['unidade_medida'] ?? '',
                    'estoque_minimo' => $_POST['estoque_minimo'] ?? ''
                ];

                $resultado = $estoque->atualizarProduto(
                    $usuarioId,
                    $_POST['id_produto'] ?? null,
                    $dadosProduto
                );

                break;

            case 'desativar_produto':

                $resultado = $estoque->desativarProduto(
                    $usuarioId,
                    $_POST['id_produto'] ?? null
                );

                break;

            case 'registrar_movimentacao':

                $dadosMovimentacao = [
                    'id_produto' => $_POST['id_produto'] ?? null,
                    'tipo_movimentacao' => $_POST['tipo_movimentacao'] ?? '',
                    'quantidade' => $_POST['quantidade'] ?? '',
                    'observacoes' => $_POST['observacoes'] ?? ''
                ];

                $resultado = $estoque->registrarMovimentacao(
                    $usuarioId,
                    $dadosMovimentacao
                );

                break;

            case 'reativar_produto':

                $produtoId = $_POST['id_produto'] ?? null;

                $resultado = $estoque->reativarProduto(
                    $usuarioId,
                    $produtoId
                );

                break;




            default:
                throw new InvalidArgumentException(
                    'Operação de estoque desconhecida.'
                );
        }

        // Exibe o resultado da operação.
        $sucesso = !empty($resultado['sucesso']);

        set_flash_message(
            $resultado['mensagem'] ??
                ($sucesso
                    ? 'Operação realizada com sucesso.'
                    : 'Não foi possível realizar a operação.'),
            $sucesso ? 'success' : 'danger'
        );
    } catch (InvalidArgumentException | DomainException $e) {

        set_flash_message($e->getMessage(), 'danger');
    } catch (Throwable $e) {

        error_log(
            'Erro em operação de estoque: ' . $e->getMessage()
        );

        set_flash_message(
            'Ocorreu um erro ao processar a operação de estoque.',
            'danger'
        );
    }

    // Evita o reenvio do formulário ao atualizar a página.
    header('Location: ' . $destino);
    exit;
}
// Dados do usuário já disponíveis na sessão.
$user = [
    'nome' => $_SESSION['user_name'] ?? 'Usuário',
    'email' => $_SESSION['user_email'] ?? '',
];

// Pesquisa e filtros recebidos pela URL.
$pesquisaEstoque = isset($_GET['pesquisa']) &&
    is_string($_GET['pesquisa'])
    ? trim($_GET['pesquisa'])
    : '';

$statusEstoque = isset($_GET['status']) &&
    is_string($_GET['status'])
    ? $_GET['status']
    : 'todos';

// Aceita somente os filtros previstos.
$statusPermitidos = [
    'todos',
    'baixo',
    'em_estoque'
];

if (!in_array($statusEstoque, $statusPermitidos, true)) {
    $statusEstoque = 'todos';
}

// Limita o tamanho da pesquisa.
$pesquisaEstoque = mb_substr(
    $pesquisaEstoque,
    0,
    100,
    'UTF-8'
);

// Variáveis utilizadas pela futura View.
$categoriasEstoque = [];
$categoriaId = null;
$categoriaAtiva = null;
$produtosEstoque = [];

$resumoEstoque = [
    'total_produtos' => 0,
    'produtos_baixo' => 0
];

$erroEstoque = null;

try {
    // Busca as categorias disponíveis.
    $categoriasEstoque = $estoque->listarCategorias(
        $usuarioId
    );

    // Identifica a categoria selecionada.
    $categoriaRecebida = $_GET['categoria'] ?? 'todos';

    if ($categoriaRecebida === 'todos') {

        // Exibe produtos de todas as categorias.
        $categoriaId = null;

        $totalProdutosCategorias = 0;

        foreach ($categoriasEstoque as $categoria) {
            $totalProdutosCategorias +=
                (int) $categoria['total_produtos'];
        }

        $categoriaAtiva = [
            'id' => null,
            'nome' => 'Todos os produtos',
            'total_produtos' => $totalProdutosCategorias
        ];
    } else {

        // Aceita somente IDs de categorias existentes.
        $categoriaInformada = filter_var(
            is_scalar($categoriaRecebida)
                ? (string) $categoriaRecebida
                : '',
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

        // Para uma categoria inválida, utiliza a primeira disponível.
        if (
            $categoriaAtiva === null &&
            !empty($categoriasEstoque)
        ) {
            $categoriaId = (int) $categoriasEstoque[0]['id'];
            $categoriaAtiva = $categoriasEstoque[0];
        }
    }
    // Ao abrir a tela, seleciona a primeira ficha disponível.
    if (
        $categoriaId === null &&
        !empty($categoriasEstoque)
    ) {
        $categoriaId = (int) $categoriasEstoque[0]['id'];
    }

    // Identifica a ficha ativa para a apresentação.
    foreach ($categoriasEstoque as $categoria) {
        if ((int) $categoria['id'] === $categoriaId) {
            $categoriaAtiva = $categoria;
            break;
        }
    }

    // Carrega os produtos conforme categoria, pesquisa e filtro.
    $produtosEstoque = $estoque->listarProdutos(
        $usuarioId,
        $categoriaId,
        $pesquisaEstoque,
        $statusEstoque
    );

    // Carrega os indicadores gerais.
    $resumoEstoque = $estoque->obterResumo(
        $usuarioId
    );
} catch (Throwable $e) {
    error_log(
        'Erro ao carregar a tela de estoque: ' .
            $e->getMessage()
    );

    $erroEstoque = 'Não foi possível carregar os dados do estoque.';
}

require __DIR__ . '/../view/estoque.php';
