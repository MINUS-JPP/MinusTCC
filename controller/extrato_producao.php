
<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/ProducaoLeite.php';


function responderExtrato($status, array $dados)
{
    http_response_code($status);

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


function validarDataExtrato($valor)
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

    if (!$data || $data->format('Y-m-d') !== $valor) {
        return null;
    }

    return $valor;
}


if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');

    responderExtrato(405, [
        'sucesso' => false,
        'mensagem' => 'Método de requisição não permitido.'
    ]);
}


try {
    if (!is_logged_in()) {
        responderExtrato(401, [
            'sucesso' => false,
            'mensagem' => 'Sua sessão expirou. Entre novamente no sistema.'
        ]);
    }

    $usuarioId = get_current_user_id();

    $idBovino = filter_input(
        INPUT_GET,
        'id_bovino',
        FILTER_VALIDATE_INT
    );

    if (!$idBovino || $idBovino < 1) {
        responderExtrato(400, [
            'sucesso' => false,
            'mensagem' => 'Identificação do animal inválida.'
        ]);
    }


    // Define o período inicial: últimos 7 dias.
    $hoje = new DateTimeImmutable(
        'today',
        new DateTimeZone('America/Sao_Paulo')
    );

    $inicioPadrao = $hoje->modify('-6 days')->format('Y-m-d');
    $fimPadrao = $hoje->format('Y-m-d');

    $inicioRecebido = $_GET['data_inicio'] ?? null;
    $fimRecebido = $_GET['data_fim'] ?? null;


    if ($inicioRecebido === null && $fimRecebido === null) {
        $dataInicio = $inicioPadrao;
        $dataFim = $fimPadrao;
    } else {
        $dataInicio = validarDataExtrato($inicioRecebido);
        $dataFim = validarDataExtrato($fimRecebido);

        if ($dataInicio === null || $dataFim === null) {
            responderExtrato(400, [
                'sucesso' => false,
                'mensagem' => 'Informe um intervalo de datas válido.'
            ]);
        }

        if ($dataInicio > $dataFim) {
            responderExtrato(400, [
                'sucesso' => false,
                'mensagem' => 'A data inicial não pode ser posterior à final.'
            ]);
        }
    }


    // Consulta o animal e suas ordenhas pelo Model.
    $conn = get_db_connection();

    $producaoLeite = new ProducaoLeite($conn);

    $extrato = $producaoLeite->obterExtratoAnimal(
        $usuarioId,
        $idBovino,
        $dataInicio,
        $dataFim
    );

    if (!$extrato) {
        responderExtrato(404, [
            'sucesso' => false,
            'mensagem' => 'Animal leiteiro não encontrado.'
        ]);
    }


    $animal = $extrato['animal'];
    $registros = $extrato['registros'];

    $nomesPeriodos = [
        'manha' => 'Manhã',
        'tarde' => 'Tarde',
        'noite' => 'Noite'
    ];

    $nomesQualidades = [
        'normal' => 'Normal',
        'mastite' => 'Mastite',
        'sangue' => 'Sangue',
        'aguado' => 'Aguado'
    ];

    $dias = [];
    $totalContabilizado = 0;
    $totalOrdenhas = count($registros);


    foreach ($registros as $registro) {
        $dataBanco = $registro['data_coleta'];
        $qualidade = $registro['qualidade'];

        $contabilizado = ($qualidade === 'normal');

        if (!isset($dias[$dataBanco])) {
            $data = new DateTimeImmutable(
                $dataBanco,
                new DateTimeZone('America/Sao_Paulo')
            );

            $dias[$dataBanco] = [
                'data_formatada' => $data->format('d/m/Y'),
                'total_contabilizado' => 0,
                'registros' => []
            ];
        }

        $litros = (float) $registro['litros'];

        // Apenas o leite normal entra no total contabilizado.
        if ($contabilizado) {
            $dias[$dataBanco]['total_contabilizado'] += $litros;
            $totalContabilizado += $litros;
        }

        $dias[$dataBanco]['registros'][] = [
            'id' => (int) $registro['id'],
            'periodo' => $registro['periodo'],
            'periodo_label' =>
            $nomesPeriodos[$registro['periodo']]
                ?? $registro['periodo'],
            'litros' => $litros,
            'qualidade' => $qualidade,
            'qualidade_label' =>
            $nomesQualidades[$qualidade]
                ?? 'Não informada',
            'contabilizado' => $contabilizado
        ];
    }


    // Arredonda os totais para evitar diferenças de precisão decimal.
    foreach ($dias as &$dia) {
        $dia['total_contabilizado'] = round(
            $dia['total_contabilizado'],
            2
        );
    }

    unset($dia);


    responderExtrato(200, [
        'sucesso' => true,

        'animal' => [
            'id' => (int) $animal['id'],
            'nome' => $animal['nome'] ?? '',
            'brinco' => $animal['brinco'] ?? '',
            'nome_lote' => $animal['nome_lote'] ?? ''
        ],

        'data_inicio' => $dataInicio,
        'data_fim' => $dataFim,

        'total_contabilizado' => round(
            $totalContabilizado,
            2
        ),

        'total_ordenhas' => $totalOrdenhas,

        'dias' => array_values($dias)
    ]);
} catch (Throwable $e) {
    error_log(
        'Erro no extrato de produção: ' . $e->getMessage()
    );

    responderExtrato(500, [
        'sucesso' => false,
        'mensagem' => 'Não foi possível carregar o extrato. Verifique o servidor.'
    ]);
}
