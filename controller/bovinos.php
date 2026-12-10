<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/Bovinos.php';

// =====================================================
// AUTENTICAÇÃO
// =====================================================

if (!is_logged_in()) {

    // Retorno JSON para consultas feitas pelo JavaScript.
    if (
        ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' &&
        ($_GET['acao'] ?? '') === 'historico_peso'
    ) {
        http_response_code(401);

        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Sua sessão expirou.'
        ]);

        exit;
    }

    redirect(BASE_URL . '/view/login.php');
    exit;
}


// =====================================================
// CONSULTA DO HISTÓRICO DE PESO
// =====================================================

$acao = $_GET['acao'] ?? $_POST['acao'] ?? '';

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' &&
    $acao === 'historico_peso'
) {

    header('Content-Type: application/json; charset=utf-8');

    header(
        'Cache-Control: no-store, no-cache, must-revalidate, max-age=0'
    );

    try {

        $idBovino = filter_var(
            $_GET['id_bovino'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($idBovino === false) {

            http_response_code(400);

            echo json_encode([
                'sucesso' => false,
                'mensagem' => 'Identificação do bovino inválida.'
            ]);

            exit;
        }

        $usuarioId = (int) get_current_user_id();

        $bovinos = new bovinos(get_db_connection());

        $historico = $bovinos->listarHistoricoPeso(
            $usuarioId,
            $idBovino
        );

        echo json_encode([
            'sucesso' => true,
            'historico' => $historico
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        exit;

    } catch (Throwable $e) {

        error_log(
            'Erro ao consultar histórico de peso: ' . $e->getMessage()
        );

        http_response_code(500);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Não foi possível consultar o histórico de peso.'
        ]);

        exit;
    }
}


// =====================================================
// A PARTIR DAQUI, SOMENTE REQUISIÇÕES POST
// =====================================================

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect(BASE_URL . '/view/bovinos.php');
    exit;
}

// Validação CSRF.
if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Falha na validação de segurança.');
}

$acao = $_POST['acao'] ?? '';


// =====================================================
// REGISTRAR PESAGENS COLETIVAS
// =====================================================

if ($acao === 'registrar_pesagens') {

    $usuarioId = (int) get_current_user_id();

    $dataPesagem = $_POST['data_pesagem'] ?? '';

    $pesagens = $_POST['pesagens'] ?? [];

    $observacoes = $_POST['observacoes'] ?? '';

    try {

        if (!is_array($pesagens)) {
            throw new InvalidArgumentException(
                'Os dados das pesagens são inválidos.'
            );
        }

        $model = new bovinos(get_db_connection());

        $resultado = $model->registrarPesagens(
            $usuarioId,
            $dataPesagem,
            $pesagens,
            $observacoes
        );

        set_flash_message(
            $resultado['mensagem'],
            'success'
        );

    } catch (InvalidArgumentException | DomainException $e) {

        set_flash_message(
            $e->getMessage(),
            'danger'
        );

    } catch (Throwable $e) {

        error_log(
            'Erro ao registrar pesagem coletiva: ' . $e->getMessage()
        );

        set_flash_message(
            'Não foi possível registrar as pesagens. Nenhuma alteração foi mantida.',
            'danger'
        );
    }

    redirect(BASE_URL . '/view/bovinos.php');
    exit;
}

//criar lote
if ($acao === 'criar_lote') {

    $nomeLote = trim($_POST['nome_lote'] ?? '');

    if ($nomeLote === '') {
        http_response_code(422);
        exit('Informe o nome do lote.');
    }

    if (mb_strlen($nomeLote, 'UTF-8') > 100) {
        http_response_code(422);
        exit('O nome do lote deve ter no máximo 100 caracteres.');
    }

    $usuarioId = get_current_user_id();

    $bovinos = new bovinos(get_db_connection());

    $sucesso = $bovinos->criarLote(
        $usuarioId,
        $nomeLote
    );

    if (!$sucesso) {
        http_response_code(500);
        exit('Não foi possível cadastrar o lote.');
    }

    redirect(BASE_URL . '/view/bovinos.php');
    exit;
}



//registrar animal
if ($acao === 'cadastrar_bovino') {

    $usuarioId = get_current_user_id();

    $brinco = trim($_POST['brinco'] ?? '');
    $nome = trim($_POST['nome'] ?? '');
    $raca = trim($_POST['raca'] ?? '');
    $sexo = $_POST['sexo'] ?? '';
    $fase = $_POST['fase'] ?? '';
    $dataNasc = $_POST['data_nasc'] ?? '';
    $localNascimento = trim($_POST['local_nascimento'] ?? '');
    $funcao = $_POST['funcao'] ?? '';
    $statusReprodutivo = $_POST['status_reprodutivo'] ?? 'vazia';
    $fertilidade = $_POST['fertilidade'] ?? '0';
    $metodoNascimento = $_POST['metodo_nascimento'] ?? '';
    $origem = $_POST['origem'] ?? '';
    $idLote = filter_var($_POST['id_lote'] ?? null, FILTER_VALIDATE_INT);

    $idPai = ($_POST['id_pai'] ?? '') === ''
        ? null
        : filter_var($_POST['id_pai'], FILTER_VALIDATE_INT);

    $idMae = ($_POST['id_mae'] ?? '') === ''
        ? null
        : filter_var($_POST['id_mae'], FILTER_VALIDATE_INT);

    // Campos obrigatórios.
    if (
        $brinco === '' ||
        $raca === '' ||
        $dataNasc === '' ||
        !$idLote
    ) {
        http_response_code(422);
        exit('Preencha os campos obrigatórios corretamente.');
    }

    // Valores permitidos pelo banco.
    if (!in_array($sexo, ['masculino', 'feminino'], true)) {
        exit('Sexo inválido.');
    }

    if (!in_array($fase, [
        'recem-nascido',
        'desmame',
        'recria',
        'terminacao',
        'adulto'
    ], true)) {
        exit('Fase inválida.');
    }

    if (!in_array($funcao, [
        '',
        'corte',
        'reprodutor',
        'leiteira'
    ], true)) {
        exit('Função inválida.');
    }

    if (!in_array($statusReprodutivo, [
        'vazia',
        'prenha',
        'lactacao',
        'seca'
    ], true)) {
        exit('Situação reprodutiva inválida.');
    }

    if (!in_array($metodoNascimento, [
        '',
        'inseminacao',
        'monta_natural'
    ], true)) {
        exit('Método de nascimento inválido.');
    }

    if (!in_array($origem, [
        'nascido_na_propriedade',
        'comprado',
        'transferido'
    ], true)) {
        exit('Origem inválida.');
    }

    if (
        ($idPai !== null && (!$idPai || $idPai < 1)) ||
        ($idMae !== null && (!$idMae || $idMae < 1))
    ) {
        exit('Referência de pai ou mãe inválida.');
    }

    // Valida a data e impede nascimento no futuro.
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dataNasc);

    if (
        !$data ||
        $data->format('Y-m-d') !== $dataNasc ||
        $data > new DateTimeImmutable('today')
    ) {
        exit('Data de nascimento inválida.');
    }

    if (
        !is_numeric($fertilidade) ||
        $fertilidade < 0 ||
        $fertilidade > 100
    ) {
        exit('A fertilidade deve estar entre 0 e 100.');
    }

    $dados = [
        'brinco' => $brinco,
        'nome' => $nome !== '' ? $nome : null,
        'raca' => $raca,
        'sexo' => $sexo,
        'fase' => $fase,
        'data_nasc' => $dataNasc,
        'local_nascimento' => $localNascimento !== ''
            ? $localNascimento
            : null,
        'id_pai' => $idPai,
        'id_mae' => $idMae,
        'funcao' => $funcao !== '' ? $funcao : null,
        'status_reprodutivo' => $statusReprodutivo,
        'fertilidade' => (float) $fertilidade,
        'metodo_nascimento' => $metodoNascimento !== ''
            ? $metodoNascimento
            : null,
        'origem' => $origem,
        'id_lote' => $idLote
    ];

    $bovinos = new bovinos(get_db_connection());

    try {
        $sucesso = $bovinos->criarBovino(
            $usuarioId,
            $dados
        );
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            http_response_code(409);
            exit('Esse brinco já está cadastrado ou existe uma referência inválida.');
        }

        throw $e;
    }

    if (!$sucesso) {
        http_response_code(422);
        exit('Não foi possível cadastrar o bovino. Confira o lote e os pais selecionados.');
    }

    redirect(BASE_URL . '/view/bovinos.php');
    exit;
}



// desativa animal
if ($acao === 'desativar') {

    $id = filter_var(
        $_POST['id'] ?? null,
        FILTER_VALIDATE_INT
    );

    if (!$id || $id < 1) {
        http_response_code(400);
        exit('ID do bovino inválido.');
    }

    $usuarioId = get_current_user_id();

    $bovinos = new bovinos(get_db_connection());

    $sucesso = $bovinos->desativarBovino(
        $id,
        $usuarioId
    );

    if (!$sucesso) {
        http_response_code(404);
        exit('Bovino não encontrado ou já desativado.');
    }

    redirect(BASE_URL . '/view/bovinos.php');
    exit;
}






if ($acao !== 'editar') {
    http_response_code(400);
    exit('Ação inválida.');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

$usuarioId = get_current_user_id();

$nome = trim($_POST['nome'] ?? '');
$brinco = trim($_POST['brinco'] ?? '');
$raca = trim($_POST['raca'] ?? '');
$sexo = $_POST['sexo'] ?? '';
$fase = $_POST['fase'] ?? '';
$dataNasc = $_POST['data_nasc'] ?? '';
$localNascimento = trim($_POST['local_nascimento'] ?? '');
$funcao = $_POST['funcao'] ?? '';
$statusReprodutivo = $_POST['status_reprodutivo'] ?? '';
$fertilidade = $_POST['fertilidade'] ?? '0';
$metodoNascimento = $_POST['metodo_nascimento'] ?? '';
$origem = $_POST['origem'] ?? '';
$idLote = filter_var($_POST['id_lote'] ?? null, FILTER_VALIDATE_INT);

// Validar campos obrigatórios.
if (!$id || $brinco === '' || $raca === '' || $dataNasc === '' || !$idLote) {
    exit('Preencha corretamente os campos obrigatórios.');
}

// Validar os valores permitidos pelos ENUMs do banco.
if (!in_array($sexo, ['masculino', 'feminino'], true)) {
    exit('Sexo inválido.');
}

if (!in_array($fase, [
    'recem-nascido',
    'desmame',
    'recria',
    'terminacao',
    'adulto'
], true)) {
    exit('Fase inválida.');
}

if (!in_array($funcao, ['', 'corte', 'reprodutor', 'leiteira'], true)) {
    exit('Função inválida.');
}

if (!in_array($statusReprodutivo, [
    'vazia',
    'prenha',
    'lactacao',
    'seca'
], true)) {
    exit('Situação reprodutiva inválida.');
}

if (!in_array($metodoNascimento, ['', 'inseminacao', 'monta_natural'], true)) {
    exit('Método de nascimento inválido.');
}

if (!in_array($origem, [
    'nascido_na_propriedade',
    'comprado',
    'transferido'
], true)) {
    exit('Origem inválida.');
}

// Verificar se a data realmente existe.
$data = DateTimeImmutable::createFromFormat('!Y-m-d', $dataNasc);

if (!$data || $data->format('Y-m-d') !== $dataNasc) {
    exit('Data de nascimento inválida.');
}

// Validar a fertilidade.
if (!is_numeric($fertilidade) || $fertilidade < 0 || $fertilidade > 100) {
    exit('A fertilidade deve ficar entre 0 e 100.');
}

// Campos opcionais vazios serão gravados como NULL.
$dados = [
    'nome' => $nome !== '' ? $nome : null,
    'brinco' => $brinco,
    'raca' => $raca,
    'sexo' => $sexo,
    'fase' => $fase,
    'data_nasc' => $dataNasc,
    'local_nascimento' => $localNascimento !== '' ? $localNascimento : null,
    'funcao' => $funcao !== '' ? $funcao : null,
    'status_reprodutivo' => $statusReprodutivo,
    'fertilidade' => (float) $fertilidade,
    'metodo_nascimento' => $metodoNascimento !== '' ? $metodoNascimento : null,
    'origem' => $origem,
    'id_lote' => $idLote
];

$bovinos = new bovinos(get_db_connection());

try {
    $sucesso = $bovinos->atualizarBovino(
        $id,
        $usuarioId,
        $dados
    );
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        exit('Não foi possível salvar. Confira se esse brinco já está cadastrado.');
    }

    throw $e;
}

if (!$sucesso) {
    exit('Não foi possível atualizar o bovino.');
}

redirect(BASE_URL . '/view/bovinos.php');
exit;
