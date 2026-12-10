<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/Agenda.php';

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/view/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$token = $_POST['csrf_token'] ?? '';
if (!validateCsrfToken($token)) {
    http_response_code(403);
    exit('Solicitação inválida. Atualize a página e tente novamente.');
}

$conn = get_db_connection();
$agenda = new Agenda($conn);
$usuarioId = (int) get_current_user_id();
$acao = $_POST['acao'] ?? '';

function voltarInicioAgenda() {
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$titulo = trim($_POST['titulo'] ?? '');
$tipo = $_POST['tipo_agenda'] ?? 'outro';
$data = $_POST['data_agenda'] ?? '';
$horario = trim($_POST['horario'] ?? '');
$local = trim($_POST['local'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');

$tiposPermitidos = ['vacinacao', 'parto', 'pesagem', 'doenca', 'venda', 'morte', 'outro'];

if ($acao === 'criar') {
    $dataHora = $_POST['data_horario'] ?? '';
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $dataHora);
    if (!$dt || $dt->format('Y-m-d\TH:i') !== $dataHora || $titulo === '' || !in_array($tipo, $tiposPermitidos, true)) {
        http_response_code(422);
        exit('Confira o título, tipo e data/horário da tarefa.');
    }

    $data = $dt->format('Y-m-d');
    $horario = $dt->format('H:i:s');

    try {
        if (!$agenda->criarTarefa($usuarioId, $titulo, $tipo, $data, $descricao, $horario, $local)) {
            throw new RuntimeException('Falha ao inserir tarefa.');
        }
    } catch (Throwable $e) {
        error_log('Erro ao criar tarefa: ' . $e->getMessage());
        http_response_code(500);
        exit('Não foi possível salvar a tarefa.');
    }
    voltarInicioAgenda();
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Tarefa inválida.');
}

if ($acao === 'editar') {
    $dt = DateTime::createFromFormat('Y-m-d', $data);
    if (!$dt || $dt->format('Y-m-d') !== $data || $titulo === '' || !in_array($tipo, $tiposPermitidos, true)) {
        http_response_code(422);
        exit('Confira os dados da tarefa.');
    }
    if (!$agenda->buscarTarefaPorId($id, $usuarioId)) {
        http_response_code(404);
        exit('Tarefa não encontrada.');
    }
    if (!$agenda->atualizarTarefa($id, $usuarioId, $titulo, $tipo, $data, $descricao, $horario ?: null, $local)) {
        http_response_code(409);
        exit('Tarefa já concluída ou não disponível para edição.');
    }
    voltarInicioAgenda();
}

if ($acao === 'concluir') {
    if (!$agenda->concluirTarefa($id, $usuarioId)) {
        http_response_code(404);
        exit('Tarefa não encontrada ou já concluída.');
    }
    voltarInicioAgenda();
}

http_response_code(400);
exit('Ação não reconhecida.');
