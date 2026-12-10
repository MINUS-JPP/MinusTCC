<?php

class bovinos
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function resumoLeite($usuarioId)
    {
        $stmtLeite = $this->conn->prepare("
            SELECT COALESCE(SUM(pl.litros), 0)
            FROM producao_leite pl
            INNER JOIN bovinos b ON b.id = pl.id_bovino
            WHERE b.id_usuario = ?
              AND pl.qualidade = 'normal'
              AND pl.data_coleta >= CURDATE() - INTERVAL 6 DAY
              AND pl.data_coleta < CURDATE() + INTERVAL 1 DAY
        ");

        $stmtLeite->execute([$usuarioId]);

        return (float) $stmtLeite->fetchColumn();
    }

    public function bovinosAtivos($usuarioId)
    {
        $stmtAnimais = $this->conn->prepare("
            SELECT COUNT(*)
            FROM bovinos
            WHERE id_usuario = ?
              AND ativo = TRUE
              AND estado = 'vivo'
        ");

        $stmtAnimais->execute([$usuarioId]);

        return (int) $stmtAnimais->fetchColumn();
    }

    public function bovinosPrenhos($usuarioId)
    {
        $stmtPrenhas = $this->conn->prepare("
        SELECT COUNT(*)
        FROM bovinos b
        WHERE b.id_usuario = ?
          AND b.sexo = 'feminino'
          AND b.ativo = TRUE
          AND b.estado = 'vivo'

          AND EXISTS (
              SELECT 1
              FROM reproducao r
              WHERE r.id_vaca = b.id
                AND r.id_usuario = b.id_usuario
                AND r.status_resultado = 'sucesso'
                AND r.data_parto IS NULL
          )
    ");

        $stmtPrenhas->execute([$usuarioId]);

        return (int) $stmtPrenhas->fetchColumn();
    }

    public function lucro7Dias($usuarioId)
    {
        $stmtLucro = $this->conn->prepare("
        SELECT
            (
                SELECT COALESCE(SUM(valor_venda), 0)
                FROM vendas
                WHERE id_usuario = ?
                  AND data_venda >= CURDATE() - INTERVAL 6 DAY
                  AND data_venda < CURDATE() + INTERVAL 1 DAY
            )
            -
            (
                SELECT COALESCE(SUM(valor), 0)
                FROM custos
                WHERE id_usuario = ?
                  AND data_custo >= CURDATE() - INTERVAL 6 DAY
                  AND data_custo < CURDATE() + INTERVAL 1 DAY
            )
    ");

        $stmtLucro->execute([$usuarioId, $usuarioId]);

        return (float) $stmtLucro->fetchColumn();
    }

    public function bovinos($usuarioId)
    {
        $stmtBovinos = $this->conn->prepare("
        SELECT
            id,
            brinco,
            data_nasc,
            fase,
            fertilidade,
            funcao,
            local_nascimento
        FROM bovinos
        WHERE id_usuario = ?
          AND ativo = TRUE
          AND estado = 'vivo'
        ORDER BY brinco ASC
    ");

        $stmtBovinos->execute([$usuarioId]);

        return $stmtBovinos->fetchAll(PDO::FETCH_ASSOC);
    }


    public function bovinosEmLactacao($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT COUNT(*)
        FROM bovinos
        WHERE id_usuario = ?
          AND sexo = 'feminino'
          AND ativo = TRUE
          AND estado = 'vivo'
          AND status_lactacao = 'lactando'
    ");

        $stmt->execute([$usuarioId]);

        return (int) $stmt->fetchColumn();
    }

    public function bovinosDoentes($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT COUNT(DISTINCT t.id_bovino)
        FROM tratamentos t
        INNER JOIN bovinos b
            ON b.id = t.id_bovino
        WHERE b.id_usuario = ?
          AND b.ativo = TRUE
          AND  b.estado= 'vivo'
          AND t.data_inicio <= CURDATE()
          AND (
              t.data_fim IS NULL
              OR t.data_fim >= CURDATE()
          )
    ");

        $stmt->execute([$usuarioId]);

        return (int) $stmt->fetchColumn();
    }




    public function producaoPorPeriodo($usuarioId, $periodo = '7dias')
    {
        $hoje = new DateTimeImmutable(
            'today',
            new DateTimeZone('America/Sao_Paulo')
        );

        $agruparPorMes = false;

        // Define o intervalo que será consultado
        switch ($periodo) {

            case '30dias':
                $inicio = $hoje->modify('-29 days');
                $fim = $hoje->modify('+1 day');
                break;

            case '12meses':
                $inicio = $hoje
                    ->modify('first day of this month')
                    ->modify('-11 months');

                $fim = $hoje->modify('first day of next month');

                $agruparPorMes = true;
                break;

            case '7dias':
            default:
                $inicio = $hoje->modify('-6 days');
                $fim = $hoje->modify('+1 day');
                break;
        }

        // Define como o banco deve agrupar as datas
        $formatoSQL = $agruparPorMes ? '%Y-%m' : '%Y-%m-%d';

        $stmt = $this->conn->prepare("
        SELECT
            DATE_FORMAT(pl.data_coleta, ?) AS periodo,
            SUM(pl.litros) AS total_litros
        FROM producao_leite pl
        INNER JOIN bovinos b
            ON b.id = pl.id_bovino
        WHERE b.id_usuario = ?
          AND pl.qualidade = 'normal'
          AND pl.data_coleta >= ?
          AND pl.data_coleta < ?
        GROUP BY periodo
        ORDER BY periodo ASC
    ");

        $stmt->execute([
            $formatoSQL,
            $usuarioId,
            $inicio->format('Y-m-d'),
            $fim->format('Y-m-d')
        ]);

        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Organiza os resultados por data ou mês
        $totais = [];

        foreach ($registros as $registro) {
            $totais[$registro['periodo']] =
                (float) $registro['total_litros'];
        }

        // Prepara todos os pontos, inclusive os dias sem produção
        $labels = [];
        $valores = [];
        $cursor = $inicio;

        while ($cursor < $fim) {

            if ($agruparPorMes) {
                $chave = $cursor->format('Y-m');
                $labels[] = $cursor->format('m/Y');

                $cursor = $cursor->modify('+1 month');
            } else {
                $chave = $cursor->format('Y-m-d');
                $labels[] = $cursor->format('d/m');

                $cursor = $cursor->modify('+1 day');
            }

            $valores[] = $totais[$chave] ?? 0;
        }

        return [
            'labels' => $labels,
            'valores' => $valores
        ];
    }



    public function distribuicaoPorFase($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT fase, COUNT(*) AS quantidade
        FROM bovinos
        WHERE id_usuario = ?
          AND ativo = TRUE
          AND estado = 'vivo'
        GROUP BY fase
    ");

        $stmt->execute([$usuarioId]);
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Mantém todas as fases na mesma ordem,
        // mesmo quando alguma delas não possui animais.
        $fases = [
            'recem-nascido' => 'Recém-nascido',
            'desmame'       => 'Desmame',
            'recria'        => 'Recria',
            'terminacao'    => 'Terminação',
            'adulto'        => 'Adulto'
        ];

        $quantidades = array_fill_keys(array_keys($fases), 0);

        foreach ($registros as $registro) {
            $quantidades[$registro['fase']] =
                (int) $registro['quantidade'];
        }

        return [
            'labels'  => array_values($fases),
            'valores' => array_values($quantidades)
        ];
    }


    public function distribuicaoPorFuncao($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT
            COALESCE(funcao, 'nao_definida') AS funcao,
            COUNT(*) AS quantidade
        FROM bovinos
        WHERE id_usuario = ?
          AND ativo = TRUE
          AND estado = 'vivo'
        GROUP BY funcao
    ");

        $stmt->execute([$usuarioId]);
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $funcoes = [
            'corte'         => 'Corte',
            'reprodutor'    => 'Reprodutor',
            'leiteira'      => 'Leiteira',
            'nao_definida'  => 'Não definida'
        ];

        $quantidades = array_fill_keys(array_keys($funcoes), 0);

        foreach ($registros as $registro) {
            $quantidades[$registro['funcao']] =
                (int) $registro['quantidade'];
        }

        return [
            'labels'  => array_values($funcoes),
            'valores' => array_values($quantidades)
        ];
    }



    public function cadBovinos($usuarioId)
    {
        $stmtBovinos = $this->conn->prepare("
        SELECT
            b.id,
            b.brinco,
            b.nome,
            b.raca,
            b.sexo,
            b.fase,
            b.data_nasc,
            b.local_nascimento,
            b.id_pai,
            b.id_mae,
            pai.brinco AS brinco_pai,
            mae.brinco AS brinco_mae,
            b.estado,
            b.funcao,
            b.status_reprodutivo,
            b.status_lactacao,
            b.fertilidade,
            b.metodo_nascimento,
            b.origem,
            b.ativo,
            b.id_lote,
            l.nome AS nome_lote
        FROM bovinos b

        LEFT JOIN lote l
            ON l.id = b.id_lote
            AND l.usuario_id = b.id_usuario

        LEFT JOIN bovinos pai
            ON pai.id = b.id_pai
            AND pai.id_usuario = b.id_usuario

        LEFT JOIN bovinos mae
            ON mae.id = b.id_mae
            AND mae.id_usuario = b.id_usuario

        WHERE b.id_usuario = ?
          AND b.ativo = TRUE
          AND b.estado = 'vivo'

        ORDER BY b.brinco ASC
    ");

        $stmtBovinos->execute([$usuarioId]);

        return $stmtBovinos->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lotesDoUsuario($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT id, nome
        FROM lote
        WHERE usuario_id = ?
        ORDER BY nome ASC
    ");

        $stmt->execute([$usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }



    public function atualizarBovino($id, $usuarioId, $dados)
    {
        $stmt = $this->conn->prepare("
        UPDATE bovinos
        SET
            nome = ?,
            brinco = ?,
            raca = ?,
            sexo = ?,
            fase = ?,
            data_nasc = ?,
            local_nascimento = ?,
            funcao = ?,
            status_reprodutivo = ?,
            fertilidade = ?,
            metodo_nascimento = ?,
            origem = ?,
            id_lote = ?
        WHERE id = ?
          AND id_usuario = ?
          AND EXISTS (
              SELECT 1
              FROM lote l
              WHERE l.id = ?
                AND l.usuario_id = ?
          )
    ");

        return $stmt->execute([
            $dados['nome'],
            $dados['brinco'],
            $dados['raca'],
            $dados['sexo'],
            $dados['fase'],
            $dados['data_nasc'],
            $dados['local_nascimento'],
            $dados['funcao'],
            $dados['status_reprodutivo'],
            $dados['fertilidade'],
            $dados['metodo_nascimento'],
            $dados['origem'],
            $dados['id_lote'],
            $id,
            $usuarioId,
            $dados['id_lote'],
            $usuarioId
        ]);
    }


    public function criarLote($usuarioId, $nome)
    {
        $stmt = $this->conn->prepare("
        INSERT INTO lote (nome, usuario_id)
        VALUES (?, ?)
    ");

        return $stmt->execute([
            $nome,
            $usuarioId
        ]);
    }


    public function criarBovino($usuarioId, $dados)
    {
        // Confere se o lote pertence ao usuário.
        $stmtLote = $this->conn->prepare("
        SELECT id
        FROM lote
        WHERE id = ?
          AND usuario_id = ?
    ");

        $stmtLote->execute([
            $dados['id_lote'],
            $usuarioId
        ]);

        if (!$stmtLote->fetchColumn()) {
            return false;
        }

        // Se foi informado um pai, verifica se ele é válido.
        if ($dados['id_pai'] !== null) {
            $stmtPai = $this->conn->prepare("
            SELECT id
            FROM bovinos
            WHERE id = ?
              AND id_usuario = ?
              AND sexo = 'masculino'
        ");

            $stmtPai->execute([
                $dados['id_pai'],
                $usuarioId
            ]);

            if (!$stmtPai->fetchColumn()) {
                return false;
            }
        }

        // Se foi informada uma mãe, verifica se ela é válida.
        if ($dados['id_mae'] !== null) {
            $stmtMae = $this->conn->prepare("
            SELECT id
            FROM bovinos
            WHERE id = ?
              AND id_usuario = ?
              AND sexo = 'feminino'
        ");

            $stmtMae->execute([
                $dados['id_mae'],
                $usuarioId
            ]);

            if (!$stmtMae->fetchColumn()) {
                return false;
            }
        }

        // Cadastra o bovino.
        $stmt = $this->conn->prepare("
        INSERT INTO bovinos (
            brinco,
            nome,
            raca,
            sexo,
            fase,
            data_nasc,
            local_nascimento,
            id_pai,
            id_mae,
            funcao,
            status_reprodutivo,
            fertilidade,
            metodo_nascimento,
            origem,
            id_usuario,
            id_lote
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?
        )
    ");

        return $stmt->execute([
            $dados['brinco'],
            $dados['nome'],
            $dados['raca'],
            $dados['sexo'],
            $dados['fase'],
            $dados['data_nasc'],
            $dados['local_nascimento'],
            $dados['id_pai'],
            $dados['id_mae'],
            $dados['funcao'],
            $dados['status_reprodutivo'],
            $dados['fertilidade'],
            $dados['metodo_nascimento'],
            $dados['origem'],
            $usuarioId,
            $dados['id_lote']
        ]);
    }


    public function desativarBovino($id, $usuarioId)
    {
        $stmt = $this->conn->prepare("
        UPDATE bovinos
        SET ativo = FALSE
        WHERE id = ?
          AND id_usuario = ?
          AND ativo = TRUE
    ");

        $stmt->execute([
            $id,
            $usuarioId
        ]);

        return $stmt->rowCount() > 0;
    }


    public function listarHistoricoPeso($usuarioId, $idBovino)
    {
        $usuarioId = filter_var(
            $usuarioId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $idBovino = filter_var(
            $idBovino,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($usuarioId === false || $idBovino === false) {
            throw new InvalidArgumentException(
                'Usuário ou bovino inválido.'
            );
        }

        $stmt = $this->conn->prepare("
        SELECT
            hp.id,
            hp.id_bovino,
            hp.peso_registrado,
            hp.data_pesagem,
            hp.unidade_medida,
            hp.fase,
            hp.observacoes

        FROM historico_peso hp

        INNER JOIN bovinos b
            ON b.id = hp.id_bovino
            AND b.id_usuario = hp.id_usuario

        WHERE hp.id_usuario = ?
          AND hp.id_bovino = ?

        ORDER BY
            hp.data_pesagem DESC,
            hp.id DESC
    ");

        $stmt->execute([
            $usuarioId,
            $idBovino
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   
public function registrarPesagens(
    $usuarioId,
    $dataPesagem,
    array $pesagens,
    $observacoes = ''
) {
    $usuarioId = filter_var(
        $usuarioId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($usuarioId === false) {
        throw new InvalidArgumentException(
            'Usuário inválido.'
        );
    }

    // Valida a data da pesagem.
    if (!is_string($dataPesagem)) {
        throw new InvalidArgumentException(
            'Data de pesagem inválida.'
        );
    }

    $data = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dataPesagem,
        new DateTimeZone('America/Sao_Paulo')
    );

    $errosData = DateTimeImmutable::getLastErrors();

    if (
        !$data ||
        $data->format('Y-m-d') !== $dataPesagem ||
        (
            $errosData !== false &&
            (
                $errosData['warning_count'] > 0 ||
                $errosData['error_count'] > 0
            )
        ) ||
        $data > new DateTimeImmutable(
            'today',
            new DateTimeZone('America/Sao_Paulo')
        )
    ) {
        throw new InvalidArgumentException(
            'Informe uma data válida, que não seja futura.'
        );
    }

    // Valida observações compartilhadas pela sessão.
    if (!is_string($observacoes)) {
        throw new InvalidArgumentException(
            'As observações da pesagem são inválidas.'
        );
    }

    $observacoes = trim($observacoes);

    if (mb_strlen($observacoes, 'UTF-8') > 1000) {
        throw new InvalidArgumentException(
            'As observações devem ter no máximo 1000 caracteres.'
        );
    }

    // Organiza os animais selecionados antes da transação.
    $animaisValidados = [];

    foreach ($pesagens as $idBovino => $dados) {

        if (
            !is_array($dados) ||
            !isset($dados['selecionada']) ||
            (string) $dados['selecionada'] !== '1'
        ) {
            continue;
        }

        $idBovino = filter_var(
            $idBovino,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($idBovino === false) {
            throw new InvalidArgumentException(
                'Um dos animais selecionados é inválido.'
            );
        }

        $pesoTexto = $dados['peso'] ?? null;

        if (!is_scalar($pesoTexto)) {
            throw new InvalidArgumentException(
                'Informe um peso válido para cada animal selecionado.'
            );
        }

        $pesoTexto = str_replace(
            ',',
            '.',
            trim((string) $pesoTexto)
        );

        if (
            !preg_match(
                '/^\d{1,6}(?:\.\d{1,2})?$/',
                $pesoTexto
            )
        ) {
            throw new InvalidArgumentException(
                'Um dos pesos está inválido. Utilize até duas casas decimais.'
            );
        }

        $peso = (float) $pesoTexto;

        if ($peso <= 0 || $peso > 999999.99) {
            throw new InvalidArgumentException(
                'O peso deve ser maior que zero e não pode ultrapassar 999999,99 kg.'
            );
        }

        if (isset($animaisValidados[$idBovino])) {
            throw new InvalidArgumentException(
                'Um animal foi selecionado mais de uma vez.'
            );
        }

        $animaisValidados[$idBovino] = [
            'id_bovino' => (int) $idBovino,
            'peso' => number_format(
                $peso,
                2,
                '.',
                ''
            )
        ];
    }

    if (empty($animaisValidados)) {
        throw new InvalidArgumentException(
            'Selecione pelo menos um animal para a pesagem.'
        );
    }

    // Inicia uma única transação para toda a sessão.
    $this->conn->beginTransaction();

    try {

        $stmtAnimal = $this->conn->prepare("
            SELECT
                id,
                fase

            FROM bovinos

            WHERE id = ?
              AND id_usuario = ?
              AND ativo = TRUE
              AND estado = 'vivo'

            FOR UPDATE
        ");

        $stmtDuplicidade = $this->conn->prepare("
            SELECT id

            FROM historico_peso

            WHERE id_bovino = ?
              AND id_usuario = ?
              AND data_pesagem = ?

            LIMIT 1
        ");

        $stmtInserirPeso = $this->conn->prepare("
            INSERT INTO historico_peso (
                id_bovino,
                id_usuario,
                peso_registrado,
                data_pesagem,
                unidade_medida,
                fase,
                observacoes
            ) VALUES (?, ?, ?, ?, 'kg', ?, ?)
        ");

        $fasesPermitidas = [
            'recem-nascido' => 'nascimento',
            'desmame' => 'desmame',
            'recria' => 'recria',
            'terminacao' => 'terminacao',
            'adulto' => 'adulto'
        ];

        $totalPeso = 0;
        $quantidadeRegistrada = 0;
        $animaisIgnorados = [];

        foreach ($animaisValidados as $animal) {

            // Confirma que o animal pertence ao usuário,
            // permanece ativo e está vivo.
            $stmtAnimal->execute([
                $animal['id_bovino'],
                $usuarioId
            ]);

            $bovino = $stmtAnimal->fetch(PDO::FETCH_ASSOC);

            if (!$bovino) {
                throw new DomainException(
                    'Um dos animais não está disponível para pesagem.'
                );
            }

            if (!isset($fasesPermitidas[$bovino['fase']])) {
                throw new DomainException(
                    'A fase de um dos animais não permite registrar o histórico de peso.'
                );
            }

            // Verifica se o animal já possui pesagem na data.
            $stmtDuplicidade->execute([
                $animal['id_bovino'],
                $usuarioId,
                $dataPesagem
            ]);

            if ($stmtDuplicidade->fetchColumn()) {

                // Guarda o ID do animal para informar no resultado.
                $animaisIgnorados[] = $animal['id_bovino'];

                // Ignora somente este animal e continua o lote.
                continue;
            }

            $observacaoFinal = 'Pesagem coletiva';

            if ($observacoes !== '') {
                $observacaoFinal .= ': ' . $observacoes;
            }

            // Registra o peso com a fase atual do animal.
            $stmtInserirPeso->execute([
                $animal['id_bovino'],
                $usuarioId,
                $animal['peso'],
                $dataPesagem,
                $fasesPermitidas[$bovino['fase']],
                $observacaoFinal
            ]);

            $totalPeso += (float) $animal['peso'];
            $quantidadeRegistrada++;
        }

        // Se todos já possuíam pesagem, não há novos registros.
        if ($quantidadeRegistrada === 0) {
            throw new DomainException(
                'Nenhuma pesagem foi registrada. Todos os animais selecionados já possuem pesagem nessa data. IDs: ' .
                implode(', ', $animaisIgnorados)
            );
        }

        $this->conn->commit();

        // Monta a mensagem com o resultado da operação.
        $mensagem = $quantidadeRegistrada .
            ' pesagem(ns) registrada(s) com sucesso.';

        if (!empty($animaisIgnorados)) {
            $mensagem .= ' ' .
                count($animaisIgnorados) .
                ' animal(is) ignorado(s) por já possuir(em) pesagem nessa data. IDs: ' .
                implode(', ', $animaisIgnorados) . '.';
        }

        return [
            'sucesso' => true,
            'animais_registrados' => $quantidadeRegistrada,
            'animais_ignorados' => count($animaisIgnorados),
            'ids_animais_ignorados' => $animaisIgnorados,
            'peso_total' => round($totalPeso, 2),
            'peso_medio' => round(
                $totalPeso / $quantidadeRegistrada,
                2
            ),
            'mensagem' => $mensagem
        ];

    } catch (Throwable $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        throw $e;
    }
}

}
