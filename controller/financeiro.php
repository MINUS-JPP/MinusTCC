<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/Financeiro.php';

// Verifica se o usuário está autenticado.
if (!is_logged_in()) {
    redirect(BASE_URL . '/view/login.php');
    exit;
}

// Aceita somente requisições POST.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(BASE_URL . '/view/financeiro.php');
    exit;
}

$conn = get_db_connection();
$usuarioId = (int) get_current_user_id();

$destino = BASE_URL . '/view/financeiro.php?aba=compras';

try {

    // Validação CSRF.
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

    case 'registrar_compra_bovinos':

    $dadosCompra = [
        'data_compra' => $_POST['data_compra'] ?? '',
        'id_lote' => $_POST['id_lote'] ?? '',
        'fornecedor_nome' => $_POST['fornecedor_nome'] ?? '',
        'fornecedor_cpf_cnpj' => $_POST['fornecedor_cpf_cnpj'] ?? '',
        'nota_fiscal' => $_POST['nota_fiscal'] ?? '',
        'forma_pagamento' => $_POST['forma_pagamento'] ?? '',
        'animais' => $_POST['animais'] ?? []
    ];

    $financeiro = new Financeiro($conn);

    $resultado = $financeiro->registrarCompraBovinos(
        $usuarioId,
        $dadosCompra
    );

    if (!is_array($resultado)) {
        throw new RuntimeException(
            'O sistema não retornou um resultado válido.'
        );
    }

    $sucesso = !empty($resultado['sucesso']);

    $mensagem = $resultado['mensagem'] ??
        'Não foi possível registrar a compra de bovinos.';

    set_flash_message(
        $mensagem,
        $sucesso ? 'success' : 'danger'
    );

    break;

        case 'registrar_compra_produtos':

    $dadosCompra = [
        'data_compra' => $_POST['data_compra'] ?? '',

        'fornecedor_nome' => $_POST['fornecedor_nome'] ?? '',

        'fornecedor_cpf_cnpj' => $_POST['fornecedor_cpf_cnpj'] ?? '',

        'nota_fiscal' => $_POST['nota_fiscal'] ?? '',

        'forma_pagamento' => $_POST['forma_pagamento'] ?? '',

        'produtos' => $_POST['produtos'] ?? []
    ];

    $financeiro = new Financeiro($conn);

    $resultado = $financeiro->registrarCompraProdutos(
        $usuarioId,
        $dadosCompra
    );

    if (!is_array($resultado)) {
        throw new RuntimeException(
            'O sistema não retornou um resultado válido.'
        );
    }

    $sucesso = !empty($resultado['sucesso']);

    $mensagem = $resultado['mensagem'] ??
        'Não foi possível processar a compra.';

    set_flash_message(
        htmlspecialchars(
            $mensagem,
            ENT_QUOTES,
            'UTF-8'
        ),
        $sucesso ? 'success' : 'danger'
    );

    break;



    case 'registrar_venda_coletiva':

    $financeiro = new Financeiro($conn);

    $resultado = $financeiro->registrarVendaColetiva(
        $usuarioId,
        $_POST
    );

    set_flash_message(
        $resultado['mensagem'] ?? 'Não foi possível registrar a venda.',
        !empty($resultado['sucesso']) ? 'success' : 'danger'
    );

    $destino = BASE_URL . '/view/financeiro.php?tipo=vendas';

    break;


    case 'registrar_venda':

    $financeiro = new Financeiro($conn);

    $resultado = $financeiro->registrarVenda(
        $usuarioId,
        $_POST
    );

    set_flash_message(
        $resultado['mensagem'] ?? 'Não foi possível registrar a venda.',
        !empty($resultado['sucesso']) ? 'success' : 'danger'
    );

    $destino = BASE_URL . '/view/financeiro.php?tipo=vendas';

    break;

        default:

            throw new InvalidArgumentException(
                'Operação financeira desconhecida.'
            );
    }

} catch (InvalidArgumentException | DomainException $e) {

    set_flash_message(
        htmlspecialchars(
            $e->getMessage(),
            ENT_QUOTES,
            'UTF-8'
        ),
        'danger'
    );

} catch (Throwable $e) {

    error_log(
        'Erro no Financeiro: ' . $e->getMessage()
    );

    set_flash_message(
        'Ocorreu um erro ao processar a operação financeira. Consulte o log de erros.',
        'danger'
    );
}

// Evita que atualizar a página envie novamente a compra.
header('Location: ' . $destino);
exit;