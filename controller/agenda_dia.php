<?php
// controller/agenda_dia.php
// Devolve em JSON as tarefas do usuário logado para um dia: ?data=YYYY-MM-DD

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/Agenda.php';


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode([]);
    exit;
}

// Valida o formato da data
$data = $_GET['data'] ?? '';
$d = DateTime::createFromFormat('Y-m-d', $data);

if (!$d || $d->format('Y-m-d') !== $data) {
    http_response_code(400);
    echo json_encode(['erro' => 'Data inválida']);
    exit;
}

$agenda = new Agenda(get_db_connection());
$tarefas = $agenda->buscarTarefasPorData(get_current_user_id(), $data) ?: [];

echo json_encode(
    $tarefas,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
