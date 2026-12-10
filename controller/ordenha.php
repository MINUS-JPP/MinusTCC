<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/ProducaoLeite.php';

header('Cache-Control: no-store, no-cache, must-revalidate');

function responderProdutosOrdenha(int $status, $dados): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $dados,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_AMP |
        JSON_HEX_QUOT
    );

    exit;
}

function voltarParaOrdenha(): void
{
    header('Location: ' . BASE_URL . '/view/ordenha.php');
    exit;
}

function validarDataOrdenha($valor): ?string
{
    if (
        !is_string($valor) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor)
    ) {
        return null;
    }

    $data = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $valor,
        new DateTimeZone('America/Sao_Paulo')
    );

    $erros = DateTimeImmutable::getLastErrors();

    if (
        !$data ||
        $data->format('Y-m-d') !== $valor ||
        (
            $erros !== false &&
            (
                $erros['warning_count'] > 0 ||
                $erros['error_count'] > 0
            )
        )
    ) {
        return null;
    }

    return $valor;
}

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$acao = (string) ($_GET['acao'] ?? $_POST['acao'] ?? '');

/*
 * Consulta usada pelo seletor de produto no modal.
 */
if ($metodo === 'GET' && $acao === 'produtos') {
    try {
        if (!is_logged_in()) {
            responderProdutosOrdenha(401, [
                'sucesso' => false,
                'mensagem' => 'Sua sessão expirou. Entre novamente no sistema.'
            ]);
        }

        $conn = get_db_connection();
        $model = new ProducaoLeite($conn);

        $produtos = $model->listarProdutosLeite(
            (int) get_current_user_id()
        );

        responderProdutosOrdenha(200, [
            'sucesso' => true,
            'produtos' => $produtos
        ]);
    } catch (Throwable $e) {
        error_log(
            'Erro ao carregar produtos para ordenha: ' .
            $e->getMessage()
        );

        responderProdutosOrdenha(500, [
            'sucesso' => false,
            'mensagem' => 'Não foi possível carregar os produtos de destino.'
        ]);
    }
}

/*
 * O registro da ordenha aceita somente POST.
 */
if ($metodo !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método de requisição não permitido.');
}

try {
    if (!is_logged_in()) {
        set_flash_message(
            'Sua sessão expirou. Entre novamente no sistema.',
            'danger'
        );

        header('Location: ' . BASE_URL . '/view/login.php');
        exit;
    }

    if ($acao !== 'registrar_ordenha') {
        throw new InvalidArgumentException(
            'Solicitação de registro inválida.'
        );
    }

    if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
        throw new InvalidArgumentException(
            'O formulário expirou ou não é válido. Atualize a página e tente novamente.'
        );
    }

    $usuarioId = (int) get_current_user_id();

    $dataColeta = validarDataOrdenha(
        $_POST['data_coleta'] ?? null
    );

    if ($dataColeta === null) {
        throw new InvalidArgumentException(
            'Informe uma data válida para a ordenha.'
        );
    }

    $periodo = (string) ($_POST['periodo'] ?? '');

    if (!in_array($periodo, ['manha', 'tarde', 'noite'], true)) {
        throw new InvalidArgumentException(
            'Selecione um período válido para a ordenha.'
        );
    }

    // Aceita os possíveis nomes do campo de destino.
    $produtoRecebido =
        $_POST['id_produto'] ??
        $_POST['produto_id'] ??
        $_POST['id_produto_destino'] ??
        $_POST['produto_destino'] ??
        null;

    $idProduto = filter_var(
        is_scalar($produtoRecebido)
            ? (string) $produtoRecebido
            : '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$idProduto) {
        throw new InvalidArgumentException(
            'Selecione o produto de destino do leite.'
        );
    }

    $ordenhas = $_POST['ordenhas'] ?? null;

    if (!is_array($ordenhas) || empty($ordenhas)) {
        throw new InvalidArgumentException(
            'Selecione pelo menos um animal para registrar a ordenha.'
        );
    }

    $conn = get_db_connection();
    $producaoLeite = new ProducaoLeite($conn);

    /*
     * O Model valida os animais e as quantidades,
     * grava os registros e controla a transação.
     */
    $resultado = $producaoLeite->registrarOrdenha(
        $usuarioId,
        $dataColeta,
        $periodo,
        (int) $idProduto,
        $ordenhas
    );

    $totalOrdenhado = number_format(
        $resultado['total_ordenhado'],
        2,
        ',',
        '.'
    );

    $totalAproveitavel = number_format(
        $resultado['total_aproveitavel'],
        2,
        ',',
        '.'
    );

    $mensagem = sprintf(
        'Ordenha registrada com sucesso: %d animal(is), %s L ordenhados e %s L aproveitáveis.',
        $resultado['animais_registrados'],
        $totalOrdenhado,
        $totalAproveitavel
    );

    if ($resultado['total_aproveitavel'] > 0) {
        $mensagem .= ' A entrada de leite aproveitável foi registrada no estoque.';
    } else {
        $mensagem .= ' Não foi criada entrada no estoque porque não houve leite de qualidade normal.';
    }

    set_flash_message($mensagem, 'success');

} catch (InvalidArgumentException | DomainException $e) {
    set_flash_message($e->getMessage(), 'danger');

} catch (Throwable $e) {
    error_log(
        'Erro ao registrar ordenha: ' . $e->getMessage()
    );

    set_flash_message(
        'Não foi possível registrar a ordenha. Confira os dados e tente novamente.',
        'danger'
    );
}

voltarParaOrdenha();