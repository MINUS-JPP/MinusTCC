<?php

require_once __DIR__ . '/config.php';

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
$uid = (int) get_current_user_id();

// Dados do usuário.
$stmt = $conn->prepare("
   SELECT nome, email, cpf, telefone, foto
    FROM usuario
    WHERE id = ?
");

$stmt->execute([$uid]);

$user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'nome' => 'Usuário',
    'email' => '',
];

$userName = $user['nome'] ?? 'Usuário';

$esc = static fn($value) => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES,
    'UTF-8'
);

// Datas do relatório.
$timezone = new DateTimeZone('America/Sao_Paulo');

$today = (new DateTimeImmutable('today', $timezone))->format('Y-m-d');

$defaultStart = (new DateTimeImmutable('today', $timezone))
    ->modify('-6 days')
    ->format('Y-m-d');

// Tipo de relatório selecionado.
$report = (string) ($_GET['relatorio'] ?? 'leite');

$allowedReports = [
    'leite',
    'animais',
    'vacinacao',
    'reproducao',
    'racao',
    'estoque',
    'custos',
    'mortalidade',
    'qualidade'
];

if (!in_array($report, $allowedReports, true)) {
    $report = 'leite';
}

// Valida as datas.
$validDate = static function ($date): bool {

    if (
        !is_string($date) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
    ) {
        return false;
    }

    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

    return $parsed !== false &&
        $parsed->format('Y-m-d') === $date;
};

$start = $_GET['inicio'] ?? $defaultStart;
$end = $_GET['fim'] ?? $today;

if (!$validDate($start)) {
    $start = $defaultStart;
}

if (!$validDate($end)) {
    $end = $today;
}

if ($start > $end) {
    [$start, $end] = [$end, $start];
}

// Filtro de animal.
$animal = isset($_GET['animal'])
    ? max(0, (int) $_GET['animal'])
    : 0;

// Verifica campos opcionais do banco.
$schemaColumns = [];

$hasColumn = static function (
    string $table,
    string $column
) use (
    $conn,
    &$schemaColumns
): bool {

    if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
        return false;
    }

    if (!array_key_exists($table, $schemaColumns)) {
        $stmt = $conn->query("SHOW COLUMNS FROM `{$table}`");

        $schemaColumns[$table] = array_column(
            $stmt->fetchAll(PDO::FETCH_ASSOC),
            'Field'
        );
    }

    return in_array(
        $column,
        $schemaColumns[$table],
        true
    );
};

// Executa consultas que retornam várias linhas.
$fetchAll = static function (
    string $sql,
    array $params = []
) use ($conn): array {

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
};

// Executa consultas que retornam apenas um valor.
$fetchValue = static function (
    string $sql,
    array $params = []
) use ($conn) {

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchColumn();
};

// Lista os animais disponíveis para o filtro.
$animals = $fetchAll(
    "SELECT id, brinco, nome
     FROM bovinos
     WHERE id_usuario = ?
     ORDER BY brinco",
    [$uid]
);

$validAnimalIds = array_map(
    static fn($row) => (int) $row['id'],
    $animals
);

if (
    $animal > 0 &&
    !in_array($animal, $validAnimalIds, true)
) {
    $animal = 0;
}

// Parâmetros utilizados nas consultas.
$animalClause = $animal > 0
    ? ' AND b.id = ?'
    : '';

$dateParams = [$uid, $start, $end];

$animalDateParams = $animal > 0
    ? array_merge($dateParams, [$animal])
    : $dateParams;

$animalParams = $animal > 0
    ? [$uid, $animal]
    : [$uid];

// Títulos dos relatórios.
$titleMap = [
    'leite' => 'Produção de leite',
    'animais' => 'Relatório de animais',
    'vacinacao' => 'Vacinação',
    'reproducao' => 'Reprodução',
    'racao' => 'Consumo de ração',
    'estoque' => 'Estoque',
    'custos' => 'Custos da propriedade',

    'qualidade' => 'Qualidade do leite'
];

$title = $titleMap[$report];

// Inicializa os dados da tela.
$summary = [];
$sections = [];
$chart = null;
$notes = [];
$error = '';

$showAnimalFilter = $report !== 'estoque';

// Adiciona uma tabela ao relatório.
$addSection = static function (
    string $heading,
    array $columns,
    array $rows
) use (&$sections): void {

    $sections[] = [
        'heading' => $heading,
        'columns' => $columns,
        'rows' => $rows
    ];
};

// Formata números.
$formatNumber = static function (
    $value,
    int $decimals = 2
): string {

    return number_format(
        (float) $value,
        $decimals,
        ',',
        '.'
    );
};

// Monta os dados dos gráficos.
$chartData = static function (
    string $type,
    array $labels,
    string $label,
    array $values,
    bool $fill = false
): array {

    return [
        'type' => $type,
        'labels' => $labels,
        'datasets' => [[
            'label' => $label,
            'data' => $values,
            'borderWidth' => 2,
            'borderColor' => '#398f20',
            'backgroundColor' => $type === 'doughnut'
                ? [
                    '#398f20',
                    '#8fbd75',
                    '#c5dcb8',
                    '#e4efdf',
                    '#b2c5a9',
                    '#668d58'
                ]
                : 'rgba(57,143,32,.16)',
            'tension' => .25,
            'fill' => $fill
        ]]
    ];
};

try {

    switch ($report) {

        // RELATÓRIO DE PRODUÇÃO DE LEITE.
        case 'leite': {

                $rows = $fetchAll(
                    "SELECT
                    pl.data_coleta AS data,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    pl.periodo,
                    pl.litros,
                    pl.qualidade,
                    pl.observacoes
                 FROM producao_leite pl
                 INNER JOIN bovinos b
                    ON b.id = pl.id_bovino
                 WHERE b.id_usuario = ?
                    AND pl.data_coleta BETWEEN ? AND ?
                    {$animalClause}
                 ORDER BY
                    pl.data_coleta DESC,
                    b.brinco,
                    FIELD(pl.periodo,'manha','tarde','noite')",
                    $animalDateParams
                );

                $totalLitros = array_sum(
                    array_map(
                        static fn($row) => (float) $row['litros'],
                        $rows
                    )
                );

                $days = count(
                    array_unique(array_column($rows, 'data'))
                );

                $producingAnimals = count(
                    array_unique(array_column($rows, 'brinco'))
                );

                $summary = [
                    'Leite produzido' =>
                    $formatNumber($totalLitros) . ' L',

                    'Média por dia com coleta' =>
                    $formatNumber(
                        $days ? $totalLitros / $days : 0
                    ) . ' L',

                    'Média por animal participante' =>
                    $formatNumber(
                        $producingAnimals
                            ? $totalLitros / $producingAnimals
                            : 0
                    ) . ' L',

                    'Registros de ordenha' => count($rows),

                    'Animais que produziram' => $producingAnimals
                ];

                $daily = $fetchAll(
                    "SELECT
                    pl.data_coleta AS data,
                    SUM(pl.litros) AS total
                 FROM producao_leite pl
                 INNER JOIN bovinos b
                    ON b.id = pl.id_bovino
                 WHERE b.id_usuario = ?
                    AND pl.data_coleta BETWEEN ? AND ?
                    {$animalClause}
                 GROUP BY pl.data_coleta
                 ORDER BY pl.data_coleta",
                    $animalDateParams
                );

                $chart = $chartData(
                    'line',
                    array_map(
                        static fn($r) =>
                        date('d/m', strtotime($r['data'])),
                        $daily
                    ),
                    'Litros produzidos',
                    array_map(
                        'floatval',
                        array_column($daily, 'total')
                    ),
                    true
                );

                $byShift = $fetchAll(
                    "SELECT
                    pl.periodo,
                    COUNT(*) AS registros,
                    SUM(pl.litros) AS litros,
                    AVG(pl.litros) AS media
                 FROM producao_leite pl
                 INNER JOIN bovinos b
                    ON b.id = pl.id_bovino
                 WHERE b.id_usuario = ?
                    AND pl.data_coleta BETWEEN ? AND ?
                    {$animalClause}
                 GROUP BY pl.periodo
                 ORDER BY FIELD(pl.periodo,'manha','tarde','noite')",
                    $animalDateParams
                );

                $addSection(
                    'Produção por turno de ordenha',
                    [
                        'Turno' => 'periodo',
                        'Registros' => 'registros',
                        'Litros' => 'litros',
                        'Média por registro (L)' => 'media'
                    ],
                    $byShift
                );

                $addSection(
                    'Detalhamento das coletas',
                    [
                        'Data' => 'data',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Turno' => 'periodo',
                        'Litros' => 'litros',
                        'Qualidade registrada' => 'qualidade',
                        'Observações' => 'observacoes'
                    ],
                    $rows
                );

                break;
            }

            // RELATÓRIO DE ANIMAIS.
        case 'animais': {

                $ativoExpr = $hasColumn('bovinos', 'ativo')
                    ? 'COALESCE(b.ativo,1)'
                    : '1';

                $rows = $fetchAll(
                    "SELECT
                    b.id,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS nome,
                    b.sexo,
                    b.raca,
                    b.fase,
                    b.estado,
                    b.status_reprodutivo,
                    b.funcao,
                    b.origem,
                    b.data_nasc,

                    TIMESTAMPDIFF(
                        YEAR,
                        b.data_nasc,
                        CURDATE()
                    ) AS idade_anos,

                    {$ativoExpr} AS ativo,

                    COALESCE(l.nome,'—') AS lote,

                    (
                        SELECT hp.peso_registrado
                        FROM historico_peso hp
                        WHERE hp.id_bovino=b.id
                        ORDER BY hp.data_pesagem DESC, hp.id DESC
                        LIMIT 1
                    ) AS ultimo_peso,

                    (
                        SELECT hp.unidade_medida
                        FROM historico_peso hp
                        WHERE hp.id_bovino=b.id
                        ORDER BY hp.data_pesagem DESC, hp.id DESC
                        LIMIT 1
                    ) AS unidade_peso,

                    (
                        SELECT hp.data_pesagem
                        FROM historico_peso hp
                        WHERE hp.id_bovino=b.id
                        ORDER BY hp.data_pesagem DESC, hp.id DESC
                        LIMIT 1
                    ) AS data_pesagem,

                    (
                        SELECT t.doenca_diagnosticada
                        FROM tratamentos t
                        WHERE t.id_bovino=b.id
                            AND t.data_inicio<=CURDATE()
                            AND (
                                t.data_fim IS NULL
                                OR t.data_fim>=CURDATE()
                            )
                        ORDER BY t.data_inicio DESC, t.id DESC
                        LIMIT 1
                    ) AS tratamento_atual,

                    (
                        SELECT r.data_prevista_parto
                        FROM reproducao r
                        WHERE r.id_vaca=b.id
                            AND r.status_resultado IN ('sucesso','aguardando')
                            AND r.data_prevista_parto>=CURDATE()
                        ORDER BY r.data_prevista_parto
                        LIMIT 1
                    ) AS parto_previsto

                 FROM bovinos b
                 LEFT JOIN lote l
                    ON l.id=b.id_lote
                    AND l.usuario_id=b.id_usuario

                 WHERE b.id_usuario = ?
                    " . ($animal > 0 ? ' AND b.id=? ' : '') . "

                 ORDER BY
                    FIELD(b.estado,'vivo','vendido','falecido'),
                    b.brinco",
                    $animalParams
                );

                $total = count($rows);

                // Animais vendidos atualmente.
                $Vendidos = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['estado'] === 'vendido'
                    )
                );

                // Animais falecidos atualmente.
                $Falecidos = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['estado'] === 'falecido'
                    )
                );

                $prenha = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['estado'] === 'vivo' &&
                            $r['status_reprodutivo'] === 'prenha'
                    )
                );

                $lactacao = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['estado'] === 'vivo' &&
                            $r['status_reprodutivo'] === 'lactacao'
                    )
                );

                $EmTratamento = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        !empty($r['tratamento_atual'])
                    )
                );

                $Nascidos = (int) $fetchValue(
                    "SELECT COUNT(*)
                 FROM bovinos b
                 WHERE b.id_usuario=?
                    AND b.data_nasc BETWEEN ? AND ?"
                        . ($animal ? ' AND b.id=?' : ''),
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                $PartosPrevistos = (int) $fetchValue(
                    "SELECT COUNT(DISTINCT r.id_vaca)
                 FROM reproducao r
                 INNER JOIN bovinos b
                    ON b.id=r.id_vaca
                 WHERE r.id_usuario=?
                    AND r.status_resultado IN ('sucesso','aguardando')
                    AND r.data_prevista_parto BETWEEN CURDATE()
                    AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)"
                        . ($animal ? ' AND b.id=?' : ''),
                    $animalParams
                );

                // Vendas realizadas no período selecionado.
                $VendasPeriodo = (int) $fetchValue(
                    "SELECT COUNT(*)
                 FROM vendas v
                 LEFT JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE v.id_usuario=?
                    AND v.tipo_venda='bovino'
                    AND v.data_venda BETWEEN ? AND ?"
                        . ($animal ? ' AND v.id_bovino=?' : ''),
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                // Partos registrados no período selecionado.
                $PartosPeriodo = (int) $fetchValue(
                    "SELECT COUNT(*)
                 FROM reproducao r
                 INNER JOIN bovinos b
                    ON b.id=r.id_vaca
                 WHERE r.id_usuario=?
                    AND r.data_parto BETWEEN ? AND ?"
                        . ($animal ? ' AND b.id=?' : ''),
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                $summary = [
                    'Animais cadastrados' => $total,
                    'Prenhas' => $prenha,
                    'Em lactação' => $lactacao,
                    'Em tratamento' => $EmTratamento,
                    'Vendidos' => $Vendidos,
                    'Falecidos' => $Falecidos,
                    'Nascimentos no período' => $Nascidos,
                    'Partos registrados no período' => $PartosPeriodo,
                    'Partos previstos (30 dias)' => $PartosPrevistos,
                    'Vendas no período' => $VendasPeriodo
                ];

                $Vivos = count(
                    array_filter(
                        $rows,
                        static fn($r) => $r['estado'] === 'vivo'
                    )
                );

                $chart = $chartData(
                    'doughnut',
                    ['Vivos', 'Vendidos', 'Falecidos'],
                    'Animais por situação',
                    [$Vivos, $Vendidos, $Falecidos]
                );

                $eventRows = [];

                // Nascimentos.
                $birthRows = $fetchAll(
                    "SELECT
                    b.data_nasc AS data,
                    'Nascimento cadastrado' AS tipo,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    b.origem AS detalhe
                 FROM bovinos b
                 WHERE b.id_usuario=?
                    AND b.data_nasc BETWEEN ? AND ?"
                        . ($animal ? ' AND b.id=?' : '') .
                        ' ORDER BY b.data_nasc DESC',
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                foreach ($birthRows as $row) {
                    $eventRows[] = $row;
                }

                // Partos registrados.
                $calvingRows = $fetchAll(
                    "SELECT
                    r.data_parto AS data,
                    'Parto registrado' AS tipo,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    CONCAT(
                        'Número de crias: ',
                        COALESCE(r.numero_crias,1)
                    ) AS detalhe
                 FROM reproducao r
                 INNER JOIN bovinos b
                    ON b.id=r.id_vaca
                 WHERE r.id_usuario=?
                    AND r.data_parto BETWEEN ? AND ?"
                        . ($animal ? ' AND b.id=?' : '') .
                        ' ORDER BY r.data_parto DESC',
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                foreach ($calvingRows as $row) {
                    $eventRows[] = $row;
                }

                // Mortes registradas.
                $deathRows = $fetchAll(
                    "SELECT
                    a.data_agenda AS data,
                    'Morte registrada' AS tipo,
                    COALESCE(b.brinco,'—') AS brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    COALESCE(
                        a.descricao,
                        'Sem motivo informado'
                    ) AS detalhe
                 FROM agenda a
                 LEFT JOIN bovinos b
                    ON b.id=a.id_bovino
                 WHERE a.id_usuario=?
                    AND a.tipo_agenda='morte'
                    AND a.data_agenda BETWEEN ? AND ?"
                        . ($animal ? ' AND a.id_bovino=?' : '') .
                        ' ORDER BY a.data_agenda DESC',
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                foreach ($deathRows as $row) {
                    $eventRows[] = $row;
                }

                // Vendas de bovinos.
                $saleRows = $fetchAll(
                    "SELECT
                    v.data_venda AS data,
                    'Venda de bovino' AS tipo,
                    COALESCE(b.brinco,'—') AS brinco,
                    COALESCE(
                        NULLIF(b.nome,''),
                        'Venda sem animal vinculado'
                    ) AS animal,
                    CONCAT(
                        'Valor da venda (R$): ',
                        CAST(v.valor_venda AS CHAR)
                    ) AS detalhe
                 FROM vendas v
                 LEFT JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE v.id_usuario=?
                    AND v.tipo_venda='bovino'
                    AND v.data_venda BETWEEN ? AND ?"
                        . ($animal ? ' AND v.id_bovino=?' : '') .
                        ' ORDER BY v.data_venda DESC',
                    array_merge(
                        [$uid, $start, $end],
                        $animal ? [$animal] : []
                    )
                );

                foreach ($saleRows as $row) {
                    $eventRows[] = $row;
                }

                // Ordena os eventos por data.
                usort(
                    $eventRows,
                    static fn($a, $b) =>
                    strcmp(
                        (string) $b['data'],
                        (string) $a['data']
                    )
                );

                $addSection(
                    'Cadastro atual do rebanho',
                    [
                        'Brinco' => 'brinco',
                        'Nome' => 'nome',
                        'Sexo' => 'sexo',
                        'Raça' => 'raca',
                        'Fase' => 'fase',
                        'Estado' => 'estado',
                        'Situação reprodutiva' => 'status_reprodutivo',
                        'Função' => 'funcao',
                        'Lote' => 'lote',
                        'Idade (anos)' => 'idade_anos',
                        'Último peso' => 'ultimo_peso',
                        'Unidade do peso' => 'unidade_peso',
                        'Data da pesagem' => 'data_pesagem',
                        'Nascimento' => 'data_nasc',
                        'Tratamento em aberto' => 'tratamento_atual',
                        'Parto previsto' => 'parto_previsto',
                        'Origem' => 'origem'
                    ],
                    $rows
                );

                $addSection(
                    'Eventos do período',
                    [
                        'Data' => 'data',
                        'Evento' => 'tipo',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Detalhes' => 'detalhe'
                    ],
                    $eventRows
                );

                break;
            }

            // RELATÓRIO DE VACINAÇÃO.
        case 'vacinacao': {

                $rows = $fetchAll(
                    "SELECT
                    v.data_aplicacao AS data,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    v.nome_vacina,
                    v.proxima_dose,
                    v.lote,
                    v.local_aplicacao,
                    v.via_aplicacao,
                    v.quant_aplicada,
                    v.unidade_medida,
                    v.observacoes
                 FROM vacinacao v
                 INNER JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE b.id_usuario=?
                    AND v.data_aplicacao BETWEEN ? AND ?
                    {$animalClause}
                 ORDER BY v.data_aplicacao DESC, v.nome_vacina",
                    $animalDateParams
                );

                $QuantAnimais = count(
                    array_unique(array_column($rows, 'brinco'))
                );

                $QuantVacinas = count(
                    array_unique(array_column($rows, 'nome_vacina'))
                );

                $VacinasAtrasadas =
                    'b.id_usuario=? AND v.proxima_dose IS NOT NULL
                 AND v.proxima_dose<CURDATE()'
                    . ($animal ? ' AND b.id=?' : '');

                $VacinasProximas =
                    'b.id_usuario=? AND v.proxima_dose BETWEEN CURDATE()
                 AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)'
                    . ($animal ? ' AND b.id=?' : '');

                $ParametroAnimal = $animal
                    ? [$uid, $animal]
                    : [$uid];

                $DosesAtrasadas = (int) $fetchValue(
                    "SELECT COUNT(*)
                 FROM vacinacao v
                 INNER JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE {$VacinasAtrasadas}",
                    $ParametroAnimal
                );

                $DosesProx = (int) $fetchValue(
                    "SELECT COUNT(*)
                 FROM vacinacao v
                 INNER JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE {$VacinasProximas}",
                    $ParametroAnimal
                );

                $summary = [
                    'Aplicações no período' => count($rows),
                    'Animais vacinados' => $QuantAnimais,
                    'Tipos de vacina registrados' => $QuantVacinas,
                    'Doses atrasadas' => $DosesAtrasadas,
                    'Doses nos próximos 30 dias' => $DosesProx
                ];

                $byVaccine = $fetchAll(
                    "SELECT
                    v.nome_vacina,
                    COUNT(*) AS aplicacoes
                 FROM vacinacao v
                 INNER JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE b.id_usuario=?
                    AND v.data_aplicacao BETWEEN ? AND ?
                    {$animalClause}
                 GROUP BY v.nome_vacina
                 ORDER BY aplicacoes DESC, v.nome_vacina
                 LIMIT 12",
                    $animalDateParams
                );

                $chart = $chartData(
                    'bar',
                    array_column($byVaccine, 'nome_vacina'),
                    'Aplicações',
                    array_map(
                        'intval',
                        array_column($byVaccine, 'aplicacoes')
                    )
                );

                $overdueRows = $fetchAll(
                    "SELECT
                    v.proxima_dose AS data_prevista,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    v.nome_vacina,
                    v.lote,
                    v.via_aplicacao
                 FROM vacinacao v
                 INNER JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE {$VacinasAtrasadas}
                 ORDER BY v.proxima_dose, b.brinco",
                    $ParametroAnimal
                );

                $upcomingRows = $fetchAll(
                    "SELECT
                    v.proxima_dose AS data_prevista,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    v.nome_vacina,
                    v.lote,
                    v.via_aplicacao
                 FROM vacinacao v
                 INNER JOIN bovinos b
                    ON b.id=v.id_bovino
                 WHERE {$VacinasProximas}
                 ORDER BY v.proxima_dose, b.brinco",
                    $ParametroAnimal
                );

                $withoutVaccines = $fetchAll(
                    "SELECT
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    b.raca,
                    b.fase
                 FROM bovinos b
                 WHERE b.id_usuario=?
                    AND b.estado='vivo'
                    AND b.ativo=1
                    AND NOT EXISTS (
                        SELECT 1
                        FROM vacinacao v
                        WHERE v.id_bovino=b.id
                    )"
                        . ($animal ? ' AND b.id=?' : '') .
                        ' ORDER BY b.brinco',
                    $animalParams
                );

                $addSection(
                    'Doses atrasadas',
                    [
                        'Data prevista' => 'data_prevista',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Vacina' => 'nome_vacina',
                        'Lote' => 'lote',
                        'Via' => 'via_aplicacao'
                    ],
                    $overdueRows
                );

                $addSection(
                    'Próximas doses (30 dias)',
                    [
                        'Data prevista' => 'data_prevista',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Vacina' => 'nome_vacina',
                        'Lote' => 'lote',
                        'Via' => 'via_aplicacao'
                    ],
                    $upcomingRows
                );

                $addSection(
                    'Animais vivos sem aplicação registrada',
                    [
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Raça' => 'raca',
                        'Fase' => 'fase'
                    ],
                    $withoutVaccines
                );

                $addSection(
                    'Histórico de aplicações no período',
                    [
                        'Data da aplicação' => 'data',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Vacina' => 'nome_vacina',
                        'Próxima dose' => 'proxima_dose',
                        'Lote' => 'lote',
                        'Local' => 'local_aplicacao',
                        'Via' => 'via_aplicacao',
                        'Quantidade' => 'quant_aplicada',
                        'Unidade' => 'unidade_medida',
                        'Observações' => 'observacoes'
                    ],
                    $rows
                );

                break;
            }

            // RELATÓRIO DE ESTOQUE.
        case 'estoque': {

                $hasProductActive = $hasColumn('produtos', 'ativo');

                $activeExpr = $hasProductActive
                    ? 'COALESCE(p.ativo,1)'
                    : '1';

                $rows = $fetchAll(
                    "SELECT
                    p.id,
                    p.nome AS produto,
                    c.nome AS categoria,
                    p.estoque_atual AS saldo,
                    p.estoque_minimo AS minimo,
                    p.unidade_medida AS unidade,

                    CASE
                        WHEN {$activeExpr}=0 THEN 'Inativo'
                        WHEN p.estoque_atual<=0 THEN 'Esgotado'
                        WHEN p.estoque_atual<=p.estoque_minimo THEN 'Baixo'
                        ELSE 'Normal'
                    END AS status

                 FROM produtos p
                 INNER JOIN categorias_estoque c
                    ON c.id=p.id_categoria
                 WHERE p.id_usuario=?
                 ORDER BY c.nome,p.nome",
                    [$uid]
                );

                $totalProducts = count($rows);

                $lowStock = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['status'] === 'Baixo'
                    )
                );

                $emptyStock = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['status'] === 'Esgotado'
                    )
                );

                $inactiveProducts = count(
                    array_filter(
                        $rows,
                        static fn($r) =>
                        $r['status'] === 'Inativo'
                    )
                );

                $summary = [
                    'Produtos cadastrados' => $totalProducts,
                    'Estoque baixo' => $lowStock,
                    'Esgotados' => $emptyStock,
                    'Produtos inativos' => $hasProductActive
                        ? $inactiveProducts
                        : 'Campo não disponível no schema'
                ];

                $movements = $fetchAll(
                    "SELECT
                    m.data_movimentacao AS data,
                    p.nome AS produto,
                    c.nome AS categoria,
                    m.tipo_movimentacao AS tipo,
                    m.quantidade,
                    p.unidade_medida AS unidade,
                    m.valor_unitario,
                    m.observacoes
                 FROM movimentacao_estoque m
                 INNER JOIN produtos p
                    ON p.id=m.id_produto
                 INNER JOIN categorias_estoque c
                    ON c.id=p.id_categoria
                 WHERE m.id_usuario=?
                    AND DATE(m.data_movimentacao) BETWEEN ? AND ?
                 ORDER BY m.data_movimentacao DESC, m.id DESC",
                    [$uid, $start, $end]
                );

                $movementCounts = [
                    'entrada' => 0,
                    'saida' => 0,
                    'descarte' => 0
                ];

                foreach ($movements as $movement) {

                    if (isset($movementCounts[$movement['tipo']])) {
                        $movementCounts[$movement['tipo']]++;
                    }
                }

                $summary['Entradas no período'] =
                    $movementCounts['entrada'];

                $summary['Saídas no período'] =
                    $movementCounts['saida'];

                $summary['Descartes no período'] =
                    $movementCounts['descarte'];

                $categoryCounts = [];

                foreach ($rows as $row) {
                    $categoryCounts[$row['categoria']] =
                        ($categoryCounts[$row['categoria']] ?? 0) + 1;
                }

                arsort($categoryCounts);

                $chart = $chartData(
                    'doughnut',
                    array_keys($categoryCounts),
                    'Produtos cadastrados',
                    array_values($categoryCounts)
                );

                $addSection(
                    'Posição atual do estoque',
                    [
                        'Produto' => 'produto',
                        'Categoria' => 'categoria',
                        'Saldo atual' => 'saldo',
                        'Estoque mínimo' => 'minimo',
                        'Unidade' => 'unidade',
                        'Situação' => 'status'
                    ],
                    $rows
                );

                $addSection(
                    'Movimentações no período',
                    [
                        'Data' => 'data',
                        'Produto' => 'produto',
                        'Categoria' => 'categoria',
                        'Movimentação' => 'tipo',
                        'Quantidade' => 'quantidade',
                        'Unidade' => 'unidade',
                        'Valor unitário (R$)' => 'valor_unitario',
                        'Observações' => 'observacoes'
                    ],
                    $movements
                );

                break;
            }

            // RELATÓRIO DE QUALIDADE DO LEITE.
        case 'qualidade': {

                $rows = $fetchAll(
                    "SELECT
                    pl.data_coleta AS data,
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    pl.periodo,
                    pl.qualidade,
                    pl.litros,
                    pl.observacoes
                 FROM producao_leite pl
                 INNER JOIN bovinos b
                    ON b.id=pl.id_bovino
                 WHERE b.id_usuario=?
                    AND pl.data_coleta BETWEEN ? AND ?
                    {$animalClause}
                 ORDER BY
                    pl.data_coleta DESC,
                    pl.qualidade,
                    b.brinco",
                    $animalDateParams
                );

                $total = 0.0;
                $normal = 0.0;
                $abnormal = 0.0;
                $flaggedRecords = 0;
                $affectedAnimals = [];
                $qualityTotals = [];

                foreach ($rows as $row) {

                    $liters = (float) $row['litros'];
                    $total += $liters;

                    $quality = (string) (
                        $row['qualidade'] ?? 'normal'
                    );

                    $qualityTotals[$quality] =
                        ($qualityTotals[$quality] ?? 0) + $liters;

                    if ($quality === 'normal') {

                        $normal += $liters;
                    } else {

                        $abnormal += $liters;
                        $flaggedRecords++;

                        $affectedAnimals[$row['brinco']] = true;
                    }
                }

                $summary = [
                    'Volume analisado' =>
                    $formatNumber($total) . ' L',

                    'Classificação normal' =>
                    $formatNumber($normal) . ' L',

                    'Classificações de alerta' =>
                    $formatNumber($abnormal) . ' L',

                    'Volume em alerta' =>
                    $formatNumber(
                        $total > 0
                            ? ($abnormal / $total) * 100
                            : 0
                    ) . '%',

                    'Registros fora do normal' => $flaggedRecords,

                    'Animais com alerta' => count($affectedAnimals)
                ];

                arsort($qualityTotals);

                $chart = $chartData(
                    'bar',
                    array_map(
                        static fn($value) => ucfirst($value),
                        array_keys($qualityTotals)
                    ),
                    'Litros por classificação',
                    array_values($qualityTotals)
                );

                $affectedRows = $fetchAll(
                    "SELECT
                    b.brinco,
                    COALESCE(NULLIF(b.nome,''),'—') AS animal,
                    pl.qualidade,
                    COUNT(*) AS registros,
                    SUM(pl.litros) AS litros
                 FROM producao_leite pl
                 INNER JOIN bovinos b
                    ON b.id=pl.id_bovino
                 WHERE b.id_usuario=?
                    AND pl.data_coleta BETWEEN ? AND ?
                    AND pl.qualidade<>'normal'
                    {$animalClause}
                 GROUP BY
                    b.id,
                    b.brinco,
                    b.nome,
                    pl.qualidade
                 ORDER BY litros DESC, b.brinco",
                    $animalDateParams
                );

                $addSection(
                    'Animais e volumes com classificação de alerta',
                    [
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Classificação' => 'qualidade',
                        'Registros' => 'registros',
                        'Litros' => 'litros'
                    ],
                    $affectedRows
                );

                $addSection(
                    'Detalhamento da qualidade por coleta',
                    [
                        'Data' => 'data',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Turno' => 'periodo',
                        'Classificação' => 'qualidade',
                        'Litros' => 'litros',
                        'Observações' => 'observacoes'
                    ],
                    $rows
                );

                break;
            }

            // RELATÓRIO DE REPRODUÇÃO.
        case 'reproducao': {

                $sql = "
                SELECT
                    r.data_procedimento AS data,
                    b.brinco,
                    COALESCE(b.nome,'') AS animal,
                    r.status_resultado AS resultado,
                    r.data_prevista_parto,
                    r.data_parto,
                    r.numero_crias,
                    r.data_confirmacao
                FROM reproducao r
                INNER JOIN bovinos b
                    ON b.id=r.id_vaca
                WHERE r.id_usuario=?
                    AND r.data_procedimento BETWEEN ? AND ?
                    {$animalClause}
                ORDER BY r.data_procedimento DESC
            ";

                $rows = $fetchAll(
                    $sql,
                    $animalDateParams
                );

                $summary = [
                    'Procedimentos' => count($rows),

                    'Sucessos' => count(
                        array_filter(
                            $rows,
                            static fn($r) =>
                            $r['resultado'] === 'sucesso'
                        )
                    )
                ];

                $resultados = [
                    'Aguardando' => 0,
                    'Sucesso' => 0,
                    'Falha' => 0,
                    'Natimorto' => 0,
                    'Aborto' => 0
                ];
                $rotulosResultado = [
                    'aguardando' => 'Aguardando',
                    'sucesso' => 'Sucesso',
                    'falha' => 'Falha',
                    'natimorto' => 'Natimorto',
                    'aborto' => 'Aborto'
                ];
                foreach ($rows as $registro) {
                    $nome = $rotulosResultado[$registro['resultado'] ?? 'aguardando'] ?? 'Aguardando';
                    $resultados[$nome]++;
                }
                $chart = $chartData(
                    'bar',
                    array_keys($resultados),
                    'Procedimentos por resultado',
                    array_values($resultados)
                );

                $addSection(
                    'Detalhamento',
                    [
                        'Procedimento' => 'data',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Resultado' => 'resultado',
                        'Parto previsto' => 'data_prevista_parto',
                        'Parto real' => 'data_parto',
                        'Crias' => 'numero_crias',
                        'Confirmação' => 'data_confirmacao'
                    ],
                    $rows
                );

                break;
            }

            // RELATÓRIO DE RAÇÃO.
        case 'racao': {

                $sql = "
                SELECT
                    a.data_trato AS data,
                    b.brinco,
                    COALESCE(b.nome,'') AS animal,
                    a.tipo_alimento AS alimento,
                    SUM(a.quantidade) AS quantidade,
                    a.unidade_medida AS unidade
                FROM alimentacao a
                INNER JOIN bovinos b
                    ON b.id=a.id_bovino
                WHERE a.id_usuario=?
                    AND a.data_trato BETWEEN ? AND ?
                    {$animalClause}
                GROUP BY
                    a.data_trato,
                    b.id,
                    b.brinco,
                    b.nome,
                    a.tipo_alimento,
                    a.unidade_medida
                ORDER BY a.data_trato DESC
            ";

                $rows = $fetchAll(
                    $sql,
                    $animalDateParams
                );

                $summary = [
                    'Registros' => count($rows)
                ];

                // Quantidades em unidades diferentes não devem ser somadas.
                $registrosPorAlimento = [];
                foreach ($rows as $registro) {
                    $nome = (string) $registro['alimento'];
                    $registrosPorAlimento[$nome] = ($registrosPorAlimento[$nome] ?? 0) + 1;
                }
                arsort($registrosPorAlimento);
                $registrosPorAlimento = array_slice($registrosPorAlimento, 0, 10, true);
                $chart = $chartData(
                    'bar',
                    array_keys($registrosPorAlimento),
                    'Registros por alimento',
                    array_values($registrosPorAlimento)
                );

                $addSection(
                    'Detalhamento',
                    [
                        'Data' => 'data',
                        'Brinco' => 'brinco',
                        'Animal' => 'animal',
                        'Alimento' => 'alimento',
                        'Quantidade' => 'quantidade',
                        'Unidade' => 'unidade'
                    ],
                    $rows
                );

                break;
            }

            // RELATÓRIO DE CUSTOS.
        case 'custos': {

                $sql = "
                SELECT
                    c.data_custo AS data,
                    c.tipo_custo AS tipo,
                    c.descricao,
                    c.valor,
                    COALESCE(b.brinco,'—') AS brinco
                FROM custos c
                LEFT JOIN bovinos b
                    ON b.id=c.id_bovino
                WHERE c.id_usuario=?
                    AND c.data_custo BETWEEN ? AND ?
            " . ($animal ? ' AND c.id_bovino=?' : '') . "
                ORDER BY c.data_custo DESC
            ";

                $whereCustos = 'c.id_usuario=? AND c.data_custo BETWEEN ? AND ?'
                    . ($animal ? ' AND c.id_bovino=?' : '');

                $totalRegistros = (int) $fetchValue(
                    'SELECT COUNT(*) FROM custos c WHERE ' . $whereCustos,
                    $animalDateParams
                );

                $paginaSql = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
                $paginaSql = is_int($paginaSql) ? max(1, min(100000, $paginaSql)) : 1;

                $totalPaginasSql = max(1, (int) ceil($totalRegistros / 20));
                $paginaSql = min($paginaSql, $totalPaginasSql);
                $offsetSql = ($paginaSql - 1) * 20;

                $todosOsRegistros = ($_GET['imprimir'] ?? '') === 'todos'
                    || in_array($_GET['export'] ?? '', ['csv', 'excel'], true);

                if (!$todosOsRegistros) {
                    $sql .= ' LIMIT 20 OFFSET ' . $offsetSql;
                }

                $rows = $fetchAll($sql, $animalDateParams);

                $sum = (float) $fetchValue(
                    'SELECT COALESCE(SUM(c.valor), 0) FROM custos c WHERE ' . $whereCustos,
                    $animalDateParams
                );

                $summary = [
                    'Despesas no período' =>
                    'R$ ' . $formatNumber($sum)
                ];

                $valoresPorTipo = [];

                $linhasTipos = $fetchAll(
                    'SELECT c.tipo_custo AS tipo, SUM(c.valor) AS total
     FROM custos c WHERE ' . $whereCustos . '
     GROUP BY c.tipo_custo',
                    $animalDateParams
                );

                foreach ($linhasTipos as $registro) {
                    $valoresPorTipo[(string) $registro['tipo']] = (float) $registro['total'];
                }
                arsort($valoresPorTipo);
                $chart = $chartData(
                    'bar',
                    array_map('ucfirst', array_keys($valoresPorTipo)),
                    'Despesas por categoria (R$)',
                    array_values($valoresPorTipo)
                );

                $addSection(
                    'Detalhamento',
                    [
                        'Data' => 'data',
                        'Tipo' => 'tipo',
                        'Descrição' => 'descricao',
                        'Animal' => 'brinco',
                        'Valor (R$)' => 'valor'
                    ],
                    $rows
                );


                $indice = array_key_last($sections);

$sections[$indice]['total_rows'] = $totalRegistros;
$sections[$indice]['sql_paginado'] = !$todosOsRegistros;

                break;
            }
    }
} catch (Throwable $exception) {

    error_log(
        'Relatórios Minus: ' . $exception->getMessage()
    );

    $error = 'Não foi possível concluir a consulta deste relatório. Confira se o banco usado no XAMPP corresponde a uma das versões do schema incluídas no projeto.';

    $summary = [];
    $sections = [];
    $chart = null;
}

// Exportação CSV.
if (
    isset($_GET['export']) &&
    in_array($_GET['export'], ['csv', 'excel'], true)
) {

    header('Content-Type: text/csv; charset=utf-8');

    header(
        'Content-Disposition: attachment; filename="minus-relatorio-' .
            $report . '-' . $start . '-' . $end . '.csv"'
    );

    $output = fopen('php://output', 'w');

    fwrite($output, "\xEF\xBB\xBF");

    foreach ($sections as $section) {

        fputcsv(
            $output,
            [$section['heading']],
            ';'
        );

        fputcsv(
            $output,
            array_keys($section['columns']),
            ';'
        );

        foreach ($section['rows'] as $row) {

            $line = [];

            foreach ($section['columns'] as $field) {
                $line[] = $row[$field] ?? '';
            }

            fputcsv($output, $line, ';');
        }

        fputcsv($output, [], ';');
    }

    fclose($output);
    exit;
}

// Link de impressão e exportação.
$printQuery = http_build_query([
    'relatorio' => $report,
    'inicio' => $start,
    'fim' => $end,
    'animal' => $animal
]);


// Paginação apenas da visualização: os gráficos, os totais e a exportação continuam completos.
// Em bases muito grandes, a próxima otimização é usar LIMIT/OFFSET nas consultas SQL.
$reportPageSize = 20;
$reportPrintAll = ($_GET['imprimir'] ?? '') === 'todos';
$reportPage = filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT);
$reportPage = $reportPage !== false && $reportPage !== null ? max(1, min(100000, $reportPage)) : 1;
foreach ($sections as &$section) {
   $section['total_rows'] = $section['total_rows'] ?? count($section['rows']);
    $section['total_pages'] = max(1, (int) ceil($section['total_rows'] / $reportPageSize));
    $section['page'] = min($reportPage, $section['total_pages']);
    if (!$reportPrintAll && empty($section['sql_paginado'])) {
        $section['rows'] = array_slice($section['rows'], ($section['page'] - 1) * $reportPageSize, $reportPageSize);
    }
}
unset($section);

// Tradução dos valores do banco.
$enumLabels = [
    'manha' => 'Manhã',
    'tarde' => 'Tarde',
    'noite' => 'Noite',
    'masculino' => 'Macho',
    'feminino' => 'Fêmea',
    'vivo' => 'Vivo',
    'falecido' => 'Falecido',
    'vendido' => 'Vendido',
    'prenha' => 'Prenha',
    'vazia' => 'Vazia',
    'lactacao' => 'Em lactação',
    'seca' => 'Seca',
    'normal' => 'Normal',
    'mastite' => 'Mastite',
    'sangue' => 'Sangue',
    'aguado' => 'Aguado',
    'recem-nascido' => 'Recém-nascido',
    'desmame' => 'Desmame',
    'recria' => 'Recria',
    'terminacao' => 'Terminação',
    'adulto' => 'Adulto',
    'corte' => 'Corte',
    'reprodutor' => 'Reprodutor',
    'leiteira' => 'Leiteira',
    'nascido_na_propriedade' => 'Nascido na propriedade',
    'comprado' => 'Comprado',
    'transferido' => 'Transferido',
    'pescoco' => 'Pescoço',
    'garupa' => 'Garupa',
    'axilar' => 'Axilar',
    'outro' => 'Outro',
    'IM' => 'Intramuscular',
    'SC' => 'Subcutânea',
    'IV' => 'Intravenosa',
    'ID' => 'Intradérmica',
    'entrada' => 'Entrada',
    'saida' => 'Saída',
    'descarte' => 'Descarte',
    'sucesso' => 'Sucesso',
    'falha' => 'Falha',
    'natimorto' => 'Natimorto',
    'aborto' => 'Aborto',
    'aguardando' => 'Aguardando',
    'veterinario' => 'Veterinário',
    'alimentacao' => 'Alimentação',
    'medicamento' => 'Medicamento',
    'vacina' => 'Vacina',
    'mao_obra' => 'Mão de obra',
    'oral' => 'Oral',
    'injetavel' => 'Injetável',
    'topico' => 'Tópico',
    'ml' => 'mL',
    'dose' => 'Dose',
    'kg' => 'kg',
    'gramas' => 'g',
    'litros' => 'L',
    'tonelada' => 't'
];

$dateFields = [
    'data',
    'data_prevista',
    'proxima_dose',
    'data_prevista_parto',
    'data_parto',
    'data_confirmacao',
    'data_nasc',
    'data_pesagem',
    'parto_previsto'
];

$numericFields = [
    'litros',
    'saldo',
    'minimo',
    'quantidade',
    'media',
    'ultimo_peso',
    'idade_anos',
    'quant_aplicada',
    'valor',
    'valor_venda',
    'valor_unitario',
    'peso_final'
];

$moneyFields = [
    'valor',
    'valor_venda',
    'valor_unitario'
];

// Formata os dados das células.
$displayCell = static function (
    string $field,
    $value
) use (
    $enumLabels,
    $dateFields,
    $numericFields,
    $moneyFields
): string {

    if ($value === null || $value === '') {
        return '—';
    }

    $valueString = (string) $value;

    if (isset($enumLabels[$valueString])) {
        return $enumLabels[$valueString];
    }

    if (in_array($field, $dateFields, true)) {

        $timestamp = strtotime($valueString);

        if ($timestamp !== false) {
            return date('d/m/Y', $timestamp);
        }
    }

    if (
        in_array($field, $numericFields, true) &&
        is_numeric($value)
    ) {

        $formatted = number_format(
            (float) $value,
            $field === 'idade_anos' ? 0 : 2,
            ',',
            '.'
        );

        return in_array($field, $moneyFields, true)
            ? 'R$ ' . $formatted
            : $formatted;
    }

    if ($field === 'concluido') {
        return (int) $value === 1 ? 'Sim' : 'Não';
    }

    return $valueString;
};
