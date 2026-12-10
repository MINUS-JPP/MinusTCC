<?php

class Reproducao
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }


    /**
     * Retorna os indicadores utilizados no resumo da aba Reprodução.
     */
    public function obterResumo($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT

            (
                SELECT COUNT(*)
                FROM bovinos b
                WHERE b.id_usuario = ?
                  AND b.sexo = 'feminino'
                  AND b.ativo = TRUE
                  AND b.estado = 'vivo'
                  AND (
                      b.status_reprodutivo = 'prenha'
                      OR EXISTS (
                          SELECT 1
                          FROM reproducao r
                          WHERE r.id_vaca = b.id
                            AND r.id_usuario = b.id_usuario
                            AND r.status_resultado = 'sucesso'
                            AND r.data_parto IS NULL
                      )
                  )
            ) AS vacas_prenhas,

            (
                SELECT COUNT(*)
                FROM bovinos b
                WHERE b.id_usuario = ?
                  AND b.sexo = 'feminino'
                  AND b.fase = 'adulto'
                  AND b.ativo = TRUE
                  AND b.estado = 'vivo'
                  AND b.status_reprodutivo = 'vazia'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM reproducao r
                      WHERE r.id_vaca = b.id
                        AND r.id_usuario = b.id_usuario
                        AND r.status_resultado = 'sucesso'
                        AND r.data_parto IS NULL
                  )
            ) AS vacas_vazias,

            (
                SELECT COUNT(*)
                FROM reproducao
                WHERE id_usuario = ?
                  AND status_resultado = 'aguardando'
            ) AS procedimentos_pendentes,

            (
                SELECT COUNT(*)
                FROM reproducao
                WHERE id_usuario = ?
                  AND status_resultado = 'sucesso'
                  AND data_parto IS NULL
                  AND data_prevista_parto >= CURDATE()
            ) AS partos_previstos
    ");

        $stmt->execute([
            $usuarioId,
            $usuarioId,
            $usuarioId,
            $usuarioId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    /**
     * Retorna a quantidade de fêmeas em cada filtro da reprodução.
     */
    /**
     * Retorna a quantidade de vacas em cada filtro da reprodução.
     */
    public function obterContagemFiltros($usuarioId, $pesquisa = '')
    {
        $sql = "
        SELECT
            SUM(
                CASE
                    WHEN gestacao.id IS NOT NULL
                      OR pendente.id IS NOT NULL
                    THEN 1 ELSE 0
                END
            ) AS todas,

            SUM(
                CASE
                    WHEN gestacao.id IS NULL
                     AND pendente.id IS NOT NULL
                    THEN 1 ELSE 0
                END
            ) AS aguardando,

            SUM(
                CASE
                    WHEN gestacao.id IS NOT NULL
                    THEN 1 ELSE 0
                END
            ) AS prenhas,

            SUM(
                CASE
                    WHEN gestacao.id IS NOT NULL
                     AND gestacao.data_prevista_parto <=
                         DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                    THEN 1 ELSE 0
                END
            ) AS secagem

        FROM bovinos b

        LEFT JOIN reproducao pendente
            ON pendente.id = (
                SELECT p.id
                FROM reproducao p
                WHERE p.id_vaca = b.id
                  AND p.id_usuario = b.id_usuario
                  AND p.status_resultado = 'aguardando'
                ORDER BY p.data_procedimento DESC, p.id DESC
                LIMIT 1
            )

        LEFT JOIN reproducao gestacao
            ON gestacao.id = (
                SELECT g.id
                FROM reproducao g
                WHERE g.id_vaca = b.id
                  AND g.id_usuario = b.id_usuario
                  AND g.status_resultado = 'sucesso'
                  AND g.data_parto IS NULL
                ORDER BY
                    g.data_confirmacao DESC,
                    g.data_procedimento DESC,
                    g.id DESC
                LIMIT 1
            )

        WHERE b.id_usuario = ?
          AND b.sexo = 'feminino'
          AND b.ativo = TRUE
          AND b.estado = 'vivo'
    ";

        $parametros = [$usuarioId];

        $pesquisa = is_string($pesquisa) ? trim($pesquisa) : '';

        if ($pesquisa !== '') {
            $sql .= "
            AND (
                b.nome LIKE ?
                OR b.brinco LIKE ?
            )
        ";

            $termo = '%' . $pesquisa . '%';

            $parametros[] = $termo;
            $parametros[] = $termo;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($parametros);

        $contagens = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'todas' => (int) ($contagens['todas'] ?? 0),
            'aguardando' => (int) ($contagens['aguardando'] ?? 0),
            'prenha' => (int) ($contagens['prenhas'] ?? 0),
            'seca' => (int) ($contagens['secagem'] ?? 0)
        ];
    }
    /**
     * Lista vacas aguardando diagnóstico ou com prenhez confirmada.
     */
    public function listarFemeas(
        $usuarioId,
        $filtroSituacao = 'todas',
        $pesquisa = ''
    ) {
        $filtrosPermitidos = [
            'todas',
            'aguardando',
            'prenha',
            'seca'
        ];

        if (!in_array($filtroSituacao, $filtrosPermitidos, true)) {
            $filtroSituacao = 'todas';
        }

        $pesquisa = is_string($pesquisa) ? trim($pesquisa) : '';

        $sql = "
        SELECT
            b.id,
            b.brinco,
            b.nome,
            b.raca,
            b.fase,
            b.data_nasc,
            b.status_reprodutivo,
            l.nome AS nome_lote,

            pendente.id AS id_procedimento_pendente,
            pendente.tipo_procedimento AS tipo_procedimento_pendente,
            pendente.data_procedimento AS data_procedimento_pendente,

            gestacao.id AS id_gestacao_confirmada,
            gestacao.tipo_procedimento AS tipo_procedimento_confirmado,
            gestacao.data_procedimento AS data_cobertura_confirmada,
            gestacao.data_prevista_parto,

            DATE_SUB(
                gestacao.data_prevista_parto,
                INTERVAL 60 DAY
            ) AS data_prevista_secagem,

            DATEDIFF(
                gestacao.data_prevista_parto,
                CURDATE()
            ) AS dias_para_parto,

            CASE
                WHEN gestacao.id IS NOT NULL
                     AND gestacao.data_prevista_parto < CURDATE()
                    THEN 'parto_atrasado'

                WHEN gestacao.id IS NOT NULL
                     AND gestacao.data_prevista_parto <=
                         DATE_ADD(CURDATE(), INTERVAL 60 DAY)
                    THEN 'periodo_seco'

                WHEN gestacao.id IS NOT NULL
                    THEN 'prenha'

                WHEN pendente.id IS NOT NULL
                    THEN 'aguardando'

                ELSE b.status_reprodutivo
            END AS situacao_reproducao

        FROM bovinos b

        LEFT JOIN lote l
            ON l.id = b.id_lote
            AND l.usuario_id = b.id_usuario

        LEFT JOIN reproducao pendente
            ON pendente.id = (
                SELECT p.id
                FROM reproducao p
                WHERE p.id_vaca = b.id
                  AND p.id_usuario = b.id_usuario
                  AND p.status_resultado = 'aguardando'
                ORDER BY p.data_procedimento DESC, p.id DESC
                LIMIT 1
            )

        LEFT JOIN reproducao gestacao
            ON gestacao.id = (
                SELECT g.id
                FROM reproducao g
                WHERE g.id_vaca = b.id
                  AND g.id_usuario = b.id_usuario
                  AND g.status_resultado = 'sucesso'
                  AND g.data_parto IS NULL
                ORDER BY
                    g.data_confirmacao DESC,
                    g.data_procedimento DESC,
                    g.id DESC
                LIMIT 1
            )

        WHERE b.id_usuario = ?
          AND b.sexo = 'feminino'
          AND b.ativo = TRUE
          AND b.estado = 'vivo'
    ";

        $parametros = [$usuarioId];

        if ($filtroSituacao === 'aguardando') {

            $sql .= "
            AND gestacao.id IS NULL
            AND pendente.id IS NOT NULL
        ";
        } elseif ($filtroSituacao === 'prenha') {

            $sql .= "
            AND gestacao.id IS NOT NULL
        ";
        } elseif ($filtroSituacao === 'seca') {

            $sql .= "
            AND gestacao.id IS NOT NULL
            AND gestacao.data_prevista_parto <=
                DATE_ADD(CURDATE(), INTERVAL 60 DAY)
        ";
        } else {

            $sql .= "
            AND (
                gestacao.id IS NOT NULL
                OR pendente.id IS NOT NULL
            )
        ";
        }

        if ($pesquisa !== '') {
            $sql .= "
            AND (
                b.nome LIKE ?
                OR b.brinco LIKE ?
            )
        ";

            $termo = '%' . $pesquisa . '%';

            $parametros[] = $termo;
            $parametros[] = $termo;
        }

        $sql .= " ORDER BY b.brinco ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista fêmeas adultas disponíveis para um novo procedimento.
     * Exclui animais prenhes e aqueles com procedimento pendente.
     */
    public function listarFemeasParaProcedimento($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT
            b.id,
            b.brinco,
            b.nome,
            b.raca,
            b.status_reprodutivo

        FROM bovinos b

        WHERE b.id_usuario = ?
          AND b.sexo = 'feminino'
          AND b.fase = 'adulto'
          AND b.ativo = TRUE
          AND b.estado = 'vivo'
          AND COALESCE(b.status_reprodutivo, 'vazia') <> 'prenha'

          -- Impede seleção de vacas com diagnóstico pendente.
          AND NOT EXISTS (
              SELECT 1
              FROM reproducao r
              WHERE r.id_vaca = b.id
                AND r.id_usuario = b.id_usuario
                AND r.status_resultado = 'aguardando'
          )

          -- Impede seleção de vacas com gestação confirmada.
          AND NOT EXISTS (
              SELECT 1
              FROM reproducao r
              WHERE r.id_vaca = b.id
                AND r.id_usuario = b.id_usuario
                AND r.status_resultado = 'sucesso'
                AND r.data_parto IS NULL
          )

        ORDER BY b.brinco ASC
    ");

        $stmt->execute([$usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista os machos ativos do proprietário para seleção como touro.
     */
    public function listarTouros($usuarioId)
    {
        $stmt = $this->conn->prepare("
            SELECT
                id,
                brinco,
                nome,
                raca
            FROM bovinos
            WHERE id_usuario = ?
              AND sexo = 'masculino'
              AND ativo = TRUE
              AND estado = 'vivo'
            ORDER BY brinco ASC
        ");

        $stmt->execute([$usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lista o histórico de procedimentos reprodutivos do proprietário.
     */
    public function listarProcedimentos(
        $usuarioId,
        $filtroResultado = 'todos'
    ) {
        $resultadosPermitidos = [
            'aguardando',
            'sucesso',
            'falha',
            'natimorto',
            'aborto'
        ];

        $sql = "
            SELECT
                r.id,
                r.id_vaca,
                r.id_touro,
                r.tipo_procedimento,
                r.data_procedimento,
                r.data_prevista_parto,
                r.data_confirmacao,
                r.metodo_confirmacao,
                r.status_resultado,
                r.data_parto,
                r.numero_crias,
                r.observacoes,

                vaca.brinco AS brinco_vaca,
                vaca.nome AS nome_vaca,
                touro.brinco AS brinco_touro,
                touro.nome AS nome_touro

            FROM reproducao r

            INNER JOIN bovinos vaca
                ON vaca.id = r.id_vaca
                AND vaca.id_usuario = r.id_usuario

            LEFT JOIN bovinos touro
                ON touro.id = r.id_touro
                AND touro.id_usuario = r.id_usuario

            WHERE r.id_usuario = ?
        ";

        $parametros = [$usuarioId];

        if (in_array($filtroResultado, $resultadosPermitidos, true)) {
            $sql .= " AND r.status_resultado = ?";
            $parametros[] = $filtroResultado;
        }

        $sql .= " ORDER BY r.data_procedimento DESC, r.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Registra uma inseminação ou monta natural sem marcar a vaca como prenha.
     */
    /**
     * Registra uma inseminação ou monta natural.
     * Não altera a situação reprodutiva da vaca.
     */
    public function criarProcedimento($usuarioId, $dados)
    {
        $tiposPermitidos = [
            'inseminacao',
            'monta_natural'
        ];

        $idVaca = filter_var(
            $dados['id_vaca'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $tipoProcedimento = $dados['tipo_procedimento'] ?? '';

        $dataProcedimento = $dados['data_procedimento'] ?? '';

        $idTouroRecebido = $dados['id_touro'] ?? null;

        $idTouro = $idTouroRecebido === null
            ? null
            : filter_var(
                $idTouroRecebido,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

        $observacoes = $dados['observacoes'] ?? null;

        // Valida os dados principais.
        if (
            !$usuarioId ||
            !$idVaca ||
            !in_array($tipoProcedimento, $tiposPermitidos, true) ||
            !is_string($dataProcedimento) ||
            (
                $idTouroRecebido !== null &&
                !$idTouro
            ) ||
            (
                $observacoes !== null &&
                !is_string($observacoes)
            )
        ) {
            return false;
        }

        // Confere se a data é válida e não está no futuro.
        $data = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dataProcedimento,
            new DateTimeZone('America/Sao_Paulo')
        );

        $errosData = DateTimeImmutable::getLastErrors();

        if (
            !$data ||
            $data->format('Y-m-d') !== $dataProcedimento ||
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
            return false;
        }

        $this->conn->beginTransaction();

        try {

            // Verifica se a fêmea pertence ao proprietário.
            $stmtVaca = $this->conn->prepare("
            SELECT
                id,
                status_reprodutivo
            FROM bovinos
            WHERE id = ?
              AND id_usuario = ?
              AND sexo = 'feminino'
              AND fase = 'adulto'
              AND ativo = TRUE
              AND estado = 'vivo'
            FOR UPDATE
        ");

            $stmtVaca->execute([
                $idVaca,
                $usuarioId
            ]);

            $vaca = $stmtVaca->fetch(PDO::FETCH_ASSOC);

            if (
                !$vaca ||
                $vaca['status_reprodutivo'] === 'prenha'
            ) {
                $this->conn->rollBack();
                return false;
            }

            // Verifica se a vaca já possui uma gestação confirmada.
            $stmtGestacao = $this->conn->prepare("
            SELECT id
            FROM reproducao
            WHERE id_vaca = ?
              AND id_usuario = ?
              AND status_resultado = 'sucesso'
              AND data_parto IS NULL
            LIMIT 1
            FOR UPDATE
        ");

            $stmtGestacao->execute([
                $idVaca,
                $usuarioId
            ]);

            if ($stmtGestacao->fetchColumn()) {
                $this->conn->rollBack();
                return false;
            }

            // Impede mais de um procedimento aguardando diagnóstico.
            $stmtPendente = $this->conn->prepare("
            SELECT id
            FROM reproducao
            WHERE id_vaca = ?
              AND id_usuario = ?
              AND status_resultado = 'aguardando'
            LIMIT 1
            FOR UPDATE
        ");

            $stmtPendente->execute([
                $idVaca,
                $usuarioId
            ]);

            if ($stmtPendente->fetchColumn()) {
                $this->conn->rollBack();
                return false;
            }

            // Valida o touro, caso tenha sido informado.
            if ($idTouro !== null) {

                $stmtTouro = $this->conn->prepare("
                SELECT id
                FROM bovinos
                WHERE id = ?
                  AND id_usuario = ?
                  AND sexo = 'masculino'
                  AND ativo = TRUE
                  AND estado = 'vivo'
            ");

                $stmtTouro->execute([
                    $idTouro,
                    $usuarioId
                ]);

                if (!$stmtTouro->fetchColumn()) {
                    $this->conn->rollBack();
                    return false;
                }
            }

            // Registra o procedimento no histórico.
            $stmt = $this->conn->prepare("
            INSERT INTO reproducao (
                id_vaca,
                id_touro,
                id_usuario,
                tipo_procedimento,
                data_procedimento,
                status_resultado,
                observacoes
            ) VALUES (?, ?, ?, ?, ?, 'aguardando', ?)
        ");

            $sucesso = $stmt->execute([
                $idVaca,
                $idTouro,
                $usuarioId,
                $tipoProcedimento,
                $dataProcedimento,
                $observacoes
            ]);

            if (!$sucesso) {
                $this->conn->rollBack();
                return false;
            }

            $this->conn->commit();

            return true;
        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }



/**
 * Confirma o resultado de um procedimento reprodutivo.
 */
public function confirmarProcedimento($usuarioId, $dados)
{
    $idProcedimento = filter_var(
        $dados['id_procedimento'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $statusResultado = $dados['status_resultado'] ?? '';
    $dataConfirmacao = $dados['data_confirmacao'] ?? '';
    $metodoConfirmacao = $dados['metodo_confirmacao'] ?? '';

    if (
        !$idProcedimento ||
        !in_array($statusResultado, ['sucesso', 'falha'], true) ||
        !in_array(
            $metodoConfirmacao,
            ['ultrassom', 'palpacao', 'teste_quimico'],
            true
        ) ||
        !is_string($dataConfirmacao)
    ) {
        return [
            'sucesso' => false,
            'mensagem' => 'Os dados do diagnóstico são inválidos.'
        ];
    }

    $data = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dataConfirmacao,
        new DateTimeZone('America/Sao_Paulo')
    );

    $errosData = DateTimeImmutable::getLastErrors();

    if (
        !$data ||
        $data->format('Y-m-d') !== $dataConfirmacao ||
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
        return [
            'sucesso' => false,
            'mensagem' => 'A data do diagnóstico é inválida ou futura.'
        ];
    }

    $this->conn->beginTransaction();

    try {

        // Busca o procedimento e a vaca correspondente.
        $stmt = $this->conn->prepare("
            SELECT
                r.id,
                r.id_vaca,
                r.data_procedimento,
                b.status_reprodutivo

            FROM reproducao r

            INNER JOIN bovinos b
                ON b.id = r.id_vaca
                AND b.id_usuario = r.id_usuario

            WHERE r.id = ?
              AND r.id_usuario = ?
              AND r.status_resultado = 'aguardando'
              AND b.sexo = 'feminino'
              AND b.ativo = TRUE
              AND b.estado = 'vivo'

            FOR UPDATE
        ");

        $stmt->execute([
            $idProcedimento,
            $usuarioId
        ]);

        $procedimento = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$procedimento) {
            $this->conn->rollBack();

            return [
                'sucesso' => false,
                'mensagem' => 'Procedimento não encontrado ou já confirmado.'
            ];
        }

        // Impede datas anteriores ao procedimento.
        $dataProcedimento = substr(
            $procedimento['data_procedimento'],
            0,
            10
        );

        if ($dataConfirmacao < $dataProcedimento) {
            $this->conn->rollBack();

            return [
                'sucesso' => false,
                'mensagem' => 'A data do diagnóstico não pode ser anterior ao procedimento.'
            ];
        }

        // Impede confirmar outra gestação enquanto existir uma ativa.
        if ($statusResultado === 'sucesso') {

            $stmtGestacao = $this->conn->prepare("
                SELECT id
                FROM reproducao
                WHERE id_vaca = ?
                  AND id_usuario = ?
                  AND status_resultado = 'sucesso'
                  AND data_parto IS NULL
                  AND id <> ?
                LIMIT 1
                FOR UPDATE
            ");

            $stmtGestacao->execute([
                $procedimento['id_vaca'],
                $usuarioId,
                $idProcedimento
            ]);

            if ($stmtGestacao->fetchColumn()) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'Esta vaca já possui uma prenhez confirmada sem registro de parto.'
                ];
            }
        }

        // Atualiza o resultado do procedimento.
        $stmtAtualizacao = $this->conn->prepare("
            UPDATE reproducao
            SET
                status_resultado = ?,
                data_confirmacao = ?,
                metodo_confirmacao = ?
            WHERE id = ?
              AND id_usuario = ?
              AND status_resultado = 'aguardando'
        ");

        $stmtAtualizacao->execute([
            $statusResultado,
            $dataConfirmacao,
            $metodoConfirmacao,
            $idProcedimento,
            $usuarioId
        ]);

        if ($stmtAtualizacao->rowCount() !== 1) {
            $this->conn->rollBack();

            return [
                'sucesso' => false,
                'mensagem' => 'Não foi possível atualizar o procedimento.'
            ];
        }

        // Atualiza a situação reprodutiva do bovino.
        // A situação de lactação permanece independente.
        $novaSituacao = $statusResultado === 'sucesso'
            ? 'prenha'
            : 'vazia';

        $stmtStatus = $this->conn->prepare("
            UPDATE bovinos
            SET status_reprodutivo = ?
            WHERE id = ?
              AND id_usuario = ?
              AND sexo = 'feminino'
              AND ativo = TRUE
              AND estado = 'vivo'
        ");

        $stmtStatus->execute([
            $novaSituacao,
            $procedimento['id_vaca'],
            $usuarioId
        ]);

        if ($stmtStatus->rowCount() !== 1) {
            $this->conn->rollBack();

            return [
                'sucesso' => false,
                'mensagem' => 'Não foi possível atualizar a situação reprodutiva da vaca.'
            ];
        }

        // Uma única confirmação da transação.
        $this->conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => $statusResultado === 'sucesso'
                ? 'Prenhez confirmada com sucesso!'
                : 'Diagnóstico registrado. A prenhez não foi confirmada.'
        ];

    } catch (Throwable $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        throw $e;
    }
}

    /**
     * Registra o parto e cadastra individualmente todas as crias.
     */
    public function registrarParto($usuarioId, $dados)
    {
        $idProcedimento = filter_var(
            $dados['id_procedimento'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $idLote = filter_var(
            $dados['id_lote'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $dataParto = $dados['data_parto'] ?? '';
        $crias = $dados['crias'] ?? null;

        // Validação inicial dos dados.
        if (
            !$usuarioId ||
            !$idProcedimento ||
            !$idLote ||
            !is_string($dataParto) ||
            !is_array($crias) ||
            count($crias) < 1 ||
            count($crias) > 4
        ) {
            return false;
        }

        // Valida a data do parto.
        $data = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dataParto,
            new DateTimeZone('America/Sao_Paulo')
        );

        $errosData = DateTimeImmutable::getLastErrors();

        if (
            !$data ||
            $data->format('Y-m-d') !== $dataParto ||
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
            return false;
        }

        // Valida e organiza os dados individuais das crias.
        $criasValidadas = [];
        $brincosInformados = [];

       foreach ($crias as $cria) {

    if (!is_array($cria)) {
        return false;
    }

    $brinco = $cria['brinco'] ?? '';
    $nome = $cria['nome'] ?? '';
    $raca = $cria['raca'] ?? '';
    $sexo = $cria['sexo'] ?? '';
    $localNascimento = $cria['local_nascimento'] ?? '';
    $peso = $cria['peso_registrado'] ?? null;

    if (
        !is_string($brinco) ||
        !is_string($nome) ||
        !is_string($raca) ||
        !is_string($sexo) ||
        !is_string($localNascimento) ||
        !is_numeric($peso) ||
        !is_finite((float) $peso) ||
        (float) $peso <= 0 ||
        (float) $peso > 999999.99
    ) {
        return false;
    }

    $brinco = trim($brinco);
    $nome = trim($nome);
    $raca = trim($raca);
    $localNascimento = trim($localNascimento);

    if (
        $brinco === '' ||
        $raca === '' ||
        !in_array($sexo, ['masculino', 'feminino'], true) ||
        mb_strlen($brinco, 'UTF-8') > 100 ||
        mb_strlen($nome, 'UTF-8') > 100 ||
        mb_strlen($raca, 'UTF-8') > 100 ||
        mb_strlen($localNascimento, 'UTF-8') > 100
    ) {
        return false;
    }

    // Impede brincos repetidos no mesmo formulário.
    $brincoNormalizado = mb_strtolower(
        $brinco,
        'UTF-8'
    );

    if (isset($brincosInformados[$brincoNormalizado])) {
        return false;
    }

    $brincosInformados[$brincoNormalizado] = true;

    $criasValidadas[] = [
        'brinco' => $brinco,
        'nome' => $nome !== '' ? $nome : null,
        'raca' => $raca,
        'sexo' => $sexo,
        'local_nascimento' => $localNascimento !== ''
            ? $localNascimento
            : null,
        'peso_registrado' => (float) $peso
    ];
}

        $this->conn->beginTransaction();

        try {

            // Confere se o lote pertence ao proprietário.
            $stmtLote = $this->conn->prepare("
            SELECT id
            FROM lote
            WHERE id = ?
              AND usuario_id = ?
            FOR UPDATE
        ");

            $stmtLote->execute([
                $idLote,
                $usuarioId
            ]);

            if (!$stmtLote->fetchColumn()) {
                $this->conn->rollBack();
                return false;
            }

            // Localiza a gestação e identifica os pais.
            $stmtProcedimento = $this->conn->prepare("
            SELECT
                r.id,
                r.id_vaca,
                r.id_touro,
                r.tipo_procedimento,
                r.data_procedimento,
                r.data_confirmacao

            FROM reproducao r

            INNER JOIN bovinos b
                ON b.id = r.id_vaca
                AND b.id_usuario = r.id_usuario

            WHERE r.id = ?
              AND r.id_usuario = ?
              AND r.status_resultado = 'sucesso'
              AND r.data_parto IS NULL
              AND b.sexo = 'feminino'
              AND b.ativo = TRUE
              AND b.estado = 'vivo'

            FOR UPDATE
        ");

            $stmtProcedimento->execute([
                $idProcedimento,
                $usuarioId
            ]);

            $procedimento = $stmtProcedimento->fetch(
                PDO::FETCH_ASSOC
            );

            if (
                !$procedimento ||
                $dataParto < $procedimento['data_procedimento'] ||
                (
                    $procedimento['data_confirmacao'] !== null &&
                    $dataParto < $procedimento['data_confirmacao']
                )
            ) {
                $this->conn->rollBack();
                return false;
            }

            // Verifica se o touro ainda pertence à propriedade.
            if ($procedimento['id_touro'] !== null) {

                $stmtTouro = $this->conn->prepare("
                SELECT id
                FROM bovinos
                WHERE id = ?
                  AND id_usuario = ?
                  AND sexo = 'masculino'
            ");

                $stmtTouro->execute([
                    $procedimento['id_touro'],
                    $usuarioId
                ]);

                if (!$stmtTouro->fetchColumn()) {
                    $this->conn->rollBack();
                    return false;
                }
            }

            // Prepara o cadastro individual das crias.
            $stmtBrinco = $this->conn->prepare("
            SELECT id
            FROM bovinos
            WHERE brinco = ?
              AND id_usuario = ?
            LIMIT 1
        ");

            $stmtCriarCria = $this->conn->prepare("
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
                metodo_nascimento,
                origem,
                id_usuario,
                id_lote
            ) VALUES (
                ?, ?, ?, ?, 'recem-nascido',
                ?, ?, ?, ?, NULL, ?,
                'nascido_na_propriedade',
                ?, ?
            )
        ");

        $stmtRegistrarPeso = $this->conn->prepare("
    INSERT INTO historico_peso (
        id_bovino,
        id_usuario,
        peso_registrado,
        data_pesagem,
        unidade_medida,
        fase,
        observacoes
    ) VALUES (
        ?, ?, ?, ?, 'kg', 'nascimento', ?
    )
");

            foreach ($criasValidadas as $cria) {

                // Confere se o brinco já existe na propriedade.
                $stmtBrinco->execute([
                    $cria['brinco'],
                    $usuarioId
                ]);

                if ($stmtBrinco->fetchColumn()) {
                    $this->conn->rollBack();
                    return false;
                }

                $sucesso = $stmtCriarCria->execute([
                    $cria['brinco'],
                    $cria['nome'],
                    $cria['raca'],
                    $cria['sexo'],
                    $dataParto,
                    $cria['local_nascimento'],
                    $procedimento['id_touro'],
                    $procedimento['id_vaca'],
                    $procedimento['tipo_procedimento'],
                    $usuarioId,
                    $idLote
                ]);

                if (!$sucesso) {
                    $this->conn->rollBack();
                    return false;
                }

                // Recupera o ID da cria recém-cadastrada.
$idCria = (int) $this->conn->lastInsertId();

if ($idCria <= 0) {
    throw new RuntimeException(
        'Não foi possível identificar a cria para registrar seu peso.'
    );
}

// Registra o peso inicial da cria.
// Continua dentro da mesma transação do parto.
$stmtRegistrarPeso->execute([
    $idCria,
    $usuarioId,
    $cria['peso_registrado'],
    $dataParto,
    'Peso registrado no momento do nascimento.'
]);
            }

            // Atualiza o registro da gestação com os dados do parto.
            $stmtAtualizarParto = $this->conn->prepare("
            UPDATE reproducao
            SET
                data_parto = ?,
                numero_crias = ?
            WHERE id = ?
              AND id_usuario = ?
              AND status_resultado = 'sucesso'
              AND data_parto IS NULL
        ");

            $stmtAtualizarParto->execute([
                $dataParto,
                count($criasValidadas),
                $idProcedimento,
                $usuarioId
            ]);

            if ($stmtAtualizarParto->rowCount() !== 1) {
                $this->conn->rollBack();
                return false;
            }

            // Após o parto, a mãe passa para o estado de lactação.
            $stmtMae = $this->conn->prepare("
            UPDATE bovinos
            SET status_reprodutivo = 'lactacao'
            WHERE id = ?
              AND id_usuario = ?
              AND sexo = 'feminino'
              AND ativo = TRUE
              AND estado = 'vivo'
        ");

            $stmtMae->execute([
                $procedimento['id_vaca'],
                $usuarioId
            ]);

            $this->conn->commit();

            return true;
        } catch (Throwable $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }





    /**
     * Lista gestações confirmadas que ainda não possuem parto registrado.
     */
    public function listarGestacoesParaParto($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT
            r.id AS id_procedimento,
            r.id_vaca,
            r.id_touro,
            r.tipo_procedimento,
            r.data_procedimento,
            r.data_confirmacao,
            r.data_prevista_parto,

            DATEDIFF(
                r.data_prevista_parto,
                CURDATE()
            ) AS dias_para_parto,

            vaca.brinco AS brinco_vaca,
            vaca.nome AS nome_vaca,
            vaca.raca AS raca_vaca,

            touro.brinco AS brinco_touro,
            touro.nome AS nome_touro

        FROM reproducao r

        INNER JOIN bovinos vaca
            ON vaca.id = r.id_vaca
            AND vaca.id_usuario = r.id_usuario

        LEFT JOIN bovinos touro
            ON touro.id = r.id_touro
            AND touro.id_usuario = r.id_usuario

        WHERE r.id_usuario = ?
          AND r.status_resultado = 'sucesso'
          AND r.data_parto IS NULL

          AND vaca.sexo = 'feminino'
          AND vaca.ativo = TRUE
          AND vaca.estado = 'vivo'

          AND r.id = (
              SELECT g.id
              FROM reproducao g
              WHERE g.id_vaca = r.id_vaca
                AND g.id_usuario = r.id_usuario
                AND g.status_resultado = 'sucesso'
                AND g.data_parto IS NULL
              ORDER BY
                  g.data_confirmacao DESC,
                  g.data_procedimento DESC,
                  g.id DESC
              LIMIT 1
          )

        ORDER BY
            ABS(DATEDIFF(r.data_prevista_parto, CURDATE())) ASC,
            r.data_prevista_parto ASC
    ");

        $stmt->execute([$usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
