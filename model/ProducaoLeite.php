
<?php

class ProducaoLeite
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /**
     * Lista os animais disponíveis para ordenha,
     * excluindo vacas que entraram no período seco.
     */
    /**
     * Lista os animais disponíveis para ordenha,
     * excluindo vacas que entraram no período seco.
     */
    public function listarAnimaisParaOrdenha(
        $usuarioId,
        $dataColeta,
        $periodo
    ) {
        $stmt = $this->conn->prepare("
        SELECT
            b.id AS id_bovino,
            b.brinco,
            b.nome,
            b.raca,

            pl.id AS id_producao,
            pl.litros,
            pl.qualidade,
            pl.observacoes,

            CASE
                WHEN pl.id IS NULL THEN 0
                ELSE 1
            END AS ja_registrado

        FROM bovinos b

        LEFT JOIN producao_leite pl
            ON pl.id_bovino = b.id
            AND pl.data_coleta = ?
            AND pl.periodo = ?

        WHERE b.id_usuario = ?
          AND b.ativo = TRUE
          AND b.estado = 'vivo'
          AND b.status_lactacao = 'lactando'
          AND b.fase = 'adulto'

          AND NOT EXISTS (
              SELECT 1
              FROM reproducao r
              WHERE r.id_vaca = b.id
                AND r.id_usuario = b.id_usuario
                AND r.status_resultado = 'sucesso'
                AND r.data_parto IS NULL
                AND r.data_prevista_parto <= DATE_ADD(
                    ?,
                    INTERVAL 60 DAY
                )
          )

        ORDER BY b.brinco ASC
    ");

        $stmt->execute([
            $dataColeta,
            $periodo,
            $usuarioId,
            $dataColeta
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function resumoProducao($usuarioId)
    {
        $sql = "
        SELECT
            (
                SELECT COALESCE(SUM(pl.litros), 0)
                FROM producao_leite pl
                INNER JOIN bovinos b
                    ON b.id = pl.id_bovino
                WHERE b.id_usuario = :usuario_producao
                  AND pl.data_coleta = CURDATE()
            ) AS litros_hoje,

            (
                SELECT COUNT(*)
                FROM bovinos b
                WHERE b.id_usuario = :usuario_lactacao
                  AND b.ativo = TRUE
                  AND b.estado = 'vivo'
                  AND b.status_lactacao = 'lactando'
            ) AS animais_lactacao,

            (
                SELECT COALESCE(SUM(pl.litros), 0)
                FROM producao_leite pl
                INNER JOIN bovinos b
                    ON b.id = pl.id_bovino
                WHERE b.id_usuario = :usuario_qualidade
                  AND pl.data_coleta = CURDATE()
                  AND pl.qualidade = 'normal'
            ) AS litros_qualidade_normal
    ";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            'usuario_producao' => $usuarioId,
            'usuario_lactacao' => $usuarioId,
            'usuario_qualidade' => $usuarioId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }


    public function dadosProducaoUltimos7Dias($usuarioId)
    {
        $hoje = new DateTimeImmutable(
            'today',
            new DateTimeZone('America/Sao_Paulo')
        );

        $inicio = $hoje->modify('-6 days');
        $fim = $hoje->modify('+1 day');

        $stmt = $this->conn->prepare("
        SELECT
            pl.data_coleta,
            SUM(pl.litros) AS total_litros
        FROM producao_leite pl
        INNER JOIN bovinos b
            ON b.id = pl.id_bovino
        WHERE b.id_usuario = ?
          AND pl.data_coleta >= ?
          AND pl.data_coleta < ?
        GROUP BY pl.data_coleta
        ORDER BY pl.data_coleta ASC
    ");

        $stmt->execute([
            $usuarioId,
            $inicio->format('Y-m-d'),
            $fim->format('Y-m-d')
        ]);

        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totais = [];

        foreach ($registros as $registro) {
            $totais[$registro['data_coleta']] =
                (float) $registro['total_litros'];
        }

        $labels = [];
        $valores = [];
        $dataAtual = $inicio;

        while ($dataAtual < $fim) {
            $dataBanco = $dataAtual->format('Y-m-d');

            $labels[] = $dataAtual->format('d/m');
            $valores[] = $totais[$dataBanco] ?? 0;

            $dataAtual = $dataAtual->modify('+1 day');
        }

        return [
            'labels' => $labels,
            'valores' => $valores
        ];
    }


    public function volumePorQualidadeUltimos7Dias($usuarioId)
    {
        $hoje = new DateTimeImmutable(
            'today',
            new DateTimeZone('America/Sao_Paulo')
        );

        $inicio = $hoje->modify('-6 days');
        $fim = $hoje->modify('+1 day');

        $stmt = $this->conn->prepare("
        SELECT
            pl.qualidade,
            SUM(pl.litros) AS total_litros
        FROM producao_leite pl
        INNER JOIN bovinos b
            ON b.id = pl.id_bovino
        WHERE b.id_usuario = ?
          AND pl.data_coleta >= ?
          AND pl.data_coleta < ?
        GROUP BY pl.qualidade
    ");

        $stmt->execute([
            $usuarioId,
            $inicio->format('Y-m-d'),
            $fim->format('Y-m-d')
        ]);

        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $qualidades = [
            'normal' => 'Normal',
            'mastite' => 'Mastite',
            'sangue' => 'Sangue',
            'aguado' => 'Aguado'
        ];

        $totais = array_fill_keys(
            array_keys($qualidades),
            0
        );

        foreach ($registros as $registro) {
            $qualidade = $registro['qualidade'];

            if (array_key_exists($qualidade, $totais)) {
                $totais[$qualidade] =
                    (float) $registro['total_litros'];
            }
        }

        return [
            'labels' => array_values($qualidades),
            'valores' => array_values($totais)
        ];
    }


    public function listarAnimaisLeiteiros($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT
            b.id,
            b.brinco,
            b.nome,
            b.id_lote,
            l.nome AS nome_lote,
            b.status_reprodutivo,
            b.status_lactacao
        FROM bovinos b

        LEFT JOIN lote l
            ON l.id = b.id_lote
            AND l.usuario_id = b.id_usuario

        WHERE b.id_usuario = ?
          AND b.ativo = TRUE
          AND b.estado = 'vivo'
          AND b.funcao = 'leiteira'

        ORDER BY b.brinco ASC
    ");

        $stmt->execute([$usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function consultarHistoricoOrdenhas(
        $usuarioId,
        $dataInicio = null,
        $dataFim = null,
        $filtroQualidade = 'todas',
        $pagina = 1
    ) {
        $pagina = max(1, (int) $pagina);
        $limite = 10;
        $offset = ($pagina - 1) * $limite;

        $sqlBase = "
        FROM producao_leite pl

        INNER JOIN bovinos b
            ON b.id = pl.id_bovino

        LEFT JOIN lote l
            ON l.id = b.id_lote
            AND l.usuario_id = b.id_usuario

        WHERE b.id_usuario = ?
    ";

        $parametros = [$usuarioId];

        if (!empty($dataInicio)) {
            $sqlBase .= " AND pl.data_coleta >= ?";
            $parametros[] = $dataInicio;
        }

        if (!empty($dataFim)) {
            $sqlBase .= " AND pl.data_coleta <= ?";
            $parametros[] = $dataFim;
        }

        switch ($filtroQualidade) {
            case 'normal':
                $sqlBase .= " AND pl.qualidade = 'normal'";
                break;

            case 'mastite':
                $sqlBase .= " AND pl.qualidade = 'mastite'";
                break;

            case 'nao_contabilizados':
                $sqlBase .= " AND pl.qualidade <> 'normal'";
                break;

            default:
                $filtroQualidade = 'todas';
                break;
        }

        // Total de registros e litros do filtro selecionado
        $sqlResumo = "
        SELECT
            COUNT(*) AS total_registros,
            COALESCE(SUM(pl.litros), 0) AS total_litros
        " . $sqlBase;

        $stmtResumo = $this->conn->prepare($sqlResumo);
        $stmtResumo->execute($parametros);

        $resumo = $stmtResumo->fetch(PDO::FETCH_ASSOC);

        // Registros da página atual
        $sqlRegistros = "
        SELECT
            pl.id AS id_producao,
            b.id AS id_bovino,
            b.brinco,
            b.nome AS nome_bovino,
            l.nome AS nome_lote,
            pl.data_coleta,
            pl.periodo,
            pl.litros,
            pl.qualidade

        " . $sqlBase . "

        ORDER BY
            pl.data_coleta DESC,
            FIELD(
                pl.periodo,
                'manha',
                'tarde',
                'noite'
            ) DESC,
            pl.id DESC

        LIMIT ? OFFSET ?
    ";

        $stmtRegistros = $this->conn->prepare($sqlRegistros);

        $stmtRegistros->bindValue(1, $usuarioId, PDO::PARAM_INT);

        $indice = 2;

        foreach (array_slice($parametros, 1) as $parametro) {
            $stmtRegistros->bindValue(
                $indice++,
                $parametro,
                PDO::PARAM_STR
            );
        }

        $stmtRegistros->bindValue(
            $indice++,
            $limite,
            PDO::PARAM_INT
        );

        $stmtRegistros->bindValue(
            $indice,
            $offset,
            PDO::PARAM_INT
        );

        $stmtRegistros->execute();

        $totalRegistros = (int) $resumo['total_registros'];

        return [
            'registros' => $stmtRegistros->fetchAll(PDO::FETCH_ASSOC),
            'total_registros' => $totalRegistros,
            'total_litros' => (float) $resumo['total_litros'],
            'pagina' => $pagina,
            'limite' => $limite,
            'total_paginas' => max(
                1,
                (int) ceil($totalRegistros / $limite)
            )
        ];
    }



    public function obterExtratoAnimal(
        $usuarioId,
        $idBovino,
        $dataInicio,
        $dataFim
    ) {
        // Busca os dados básicos do animal
        $stmtAnimal = $this->conn->prepare("
        SELECT
            b.id,
            b.brinco,
            b.nome,
            b.id_lote,
            l.nome AS nome_lote
        FROM bovinos b
        LEFT JOIN lote l
            ON l.id = b.id_lote
            AND l.usuario_id = b.id_usuario
        WHERE b.id = ?
          AND b.id_usuario = ?
          AND b.funcao = 'leiteira'
          AND b.ativo = TRUE
          AND b.estado = 'vivo'
        LIMIT 1
    ");

        $stmtAnimal->execute([
            $idBovino,
            $usuarioId
        ]);

        $animal = $stmtAnimal->fetch(PDO::FETCH_ASSOC);

        // Impede consultar animais de outro usuário
        if (!$animal) {
            return null;
        }

        // Busca as ordenhas do animal no período selecionado
        $stmtOrdenhas = $this->conn->prepare("
        SELECT
            pl.id,
            pl.data_coleta,
            pl.periodo,
            pl.litros,
            pl.qualidade
        FROM producao_leite pl
        INNER JOIN bovinos b
            ON b.id = pl.id_bovino
        WHERE b.id = ?
          AND b.id_usuario = ?
          AND pl.data_coleta >= ?
          AND pl.data_coleta <= ?
        ORDER BY
            pl.data_coleta DESC,
            FIELD(
                pl.periodo,
                'manha',
                'tarde',
                'noite'
            ) DESC,
            pl.id DESC
    ");

        $stmtOrdenhas->execute([
            $idBovino,
            $usuarioId,
            $dataInicio,
            $dataFim
        ]);

        return [
            'animal' => $animal,
            'registros' => $stmtOrdenhas->fetchAll(PDO::FETCH_ASSOC)
        ];
    }





    public function listarProdutosLeite($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT
            p.id,
            p.nome
        FROM produtos p
        INNER JOIN categorias_estoque c
            ON c.id = p.id_categoria
        WHERE p.id_usuario = ?
          AND c.nome = 'Leite'
          AND p.unidade_medida = 'litros'
        ORDER BY p.nome ASC
    ");

        $stmt->execute([$usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }




    public function registrarOrdenha(
        $usuarioId,
        $dataColeta,
        $periodo,
        $idProduto,
        array $ordenhas
    ) {
        $usuarioId = (int) $usuarioId;
        $idProduto = (int) $idProduto;
        $dataColeta = trim((string) $dataColeta);
        $periodo = trim((string) $periodo);

        // Valida os dados básicos da sessão
        $periodosValidos = ['manha', 'tarde', 'noite'];

        $dataValida = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dataColeta
        );

        $errosData = DateTimeImmutable::getLastErrors();

        if (
            $usuarioId <= 0 ||
            $idProduto <= 0 ||
            !$dataValida ||
            $dataValida->format('Y-m-d') !== $dataColeta ||
            (
                $errosData !== false &&
                (
                    $errosData['warning_count'] > 0 ||
                    $errosData['error_count'] > 0
                )
            ) ||
            !in_array($periodo, $periodosValidos, true)
        ) {
            throw new InvalidArgumentException(
                'Os dados da sessão de ordenha são inválidos.'
            );
        }

        // Valida e organiza somente os animais selecionados
        $animaisSelecionados = [];

        foreach ($ordenhas as $idBovino => $dados) {
            if (
                !is_array($dados) ||
                (string) ($dados['selecionada'] ?? '') !== '1'
            ) {
                continue;
            }

            $idBovino = (int) $idBovino;

            $litrosTexto = trim(
                (string) ($dados['litros'] ?? '')
            );

            $qualidade = trim(
                (string) ($dados['qualidade'] ?? '')
            );

            if ($idBovino <= 0) {
                throw new InvalidArgumentException(
                    'Um dos animais selecionados é inválido.'
                );
            }

            if (
                !preg_match(
                    '/^\d{1,6}(?:[.,]\d{1,2})?$/',
                    $litrosTexto
                )
            ) {
                throw new InvalidArgumentException(
                    'Informe uma quantidade válida de litros para cada animal.'
                );
            }

            $litrosCentavos = (int) round(
                (float) str_replace(',', '.', $litrosTexto) * 100
            );

            if ($litrosCentavos <= 0) {
                throw new InvalidArgumentException(
                    'A quantidade de litros deve ser maior que zero.'
                );
            }

            $qualidadesValidas = [
                'normal',
                'mastite',
                'sangue',
                'aguado'
            ];

            if (!in_array($qualidade, $qualidadesValidas, true)) {
                throw new InvalidArgumentException(
                    'A classificação do leite é inválida.'
                );
            }

            $animaisSelecionados[] = [
                'id_bovino' => $idBovino,
                'litros' => number_format(
                    $litrosCentavos / 100,
                    2,
                    '.',
                    ''
                ),
                'litros_centavos' => $litrosCentavos,
                'qualidade' => $qualidade
            ];
        }

        if (empty($animaisSelecionados)) {
            throw new InvalidArgumentException(
                'Selecione pelo menos um animal para registrar a ordenha.'
            );
        }

        $totalOrdenhadoCentavos = 0;
        $totalAproveitavelCentavos = 0;

        foreach ($animaisSelecionados as $animal) {
            $totalOrdenhadoCentavos += $animal['litros_centavos'];

            if ($animal['qualidade'] === 'normal') {
                $totalAproveitavelCentavos += $animal['litros_centavos'];
            }
        }

        // Todas as gravações serão confirmadas ou desfeitas juntas
        $this->conn->beginTransaction();

        try {
            // Confirma que o produto pertence ao usuário
            // e é da categoria Leite, com unidade em litros
            $stmtProduto = $this->conn->prepare("
            SELECT p.id
            FROM produtos p
            INNER JOIN categorias_estoque c
                ON c.id = p.id_categoria
            WHERE p.id = ?
              AND p.id_usuario = ?
              AND c.nome = 'Leite'
              AND p.unidade_medida = 'litros'
            LIMIT 1
        ");

            $stmtProduto->execute([
                $idProduto,
                $usuarioId
            ]);

            if (!$stmtProduto->fetchColumn()) {
                throw new RuntimeException(
                    'O produto de destino selecionado é inválido.'
                );
            }

            $stmtAnimal = $this->conn->prepare("
    SELECT id
    FROM bovinos
    WHERE id = ?
      AND id_usuario = ?
      AND ativo = TRUE
      AND estado = 'vivo'
      AND status_lactacao = 'lactando'
    LIMIT 1
");
            $stmtDuplicidade = $this->conn->prepare("
            SELECT id
            FROM producao_leite
            WHERE id_bovino = ?
              AND data_coleta = ?
              AND periodo = ?
            LIMIT 1
        ");

            $stmtInserir = $this->conn->prepare("
            INSERT INTO producao_leite (
                id_bovino,
                id_usuario,
                data_coleta,
                litros,
                periodo,
                qualidade,
                observacoes
            ) VALUES (?, ?, ?, ?, ?, ?, NULL)
        ");

            foreach ($animaisSelecionados as $animal) {
                $stmtAnimal->execute([
                    $animal['id_bovino'],
                    $usuarioId
                ]);

                if (!$stmtAnimal->fetchColumn()) {
                    throw new RuntimeException(
                        'Um dos animais não está disponível para ordenha.'
                    );
                }

                if (
                    $this->estaNoPeriodoSeco(
                        $usuarioId,
                        $animal['id_bovino'],
                        $dataColeta
                    )
                ) {
                    throw new RuntimeException(
                        'Um dos animais selecionados já entrou no período seco e não pode receber registros de ordenha.'
                    );
                }

                $stmtDuplicidade->execute([
                    $animal['id_bovino'],
                    $dataColeta,
                    $periodo
                ]);

                if ($stmtDuplicidade->fetchColumn()) {
                    throw new RuntimeException(
                        'Um dos animais já possui ordenha registrada nessa data e período.'
                    );
                }

                $stmtInserir->execute([
                    $animal['id_bovino'],
                    $usuarioId,
                    $dataColeta,
                    $animal['litros'],
                    $periodo,
                    $animal['qualidade']
                ]);
            }

            // Só registra entrada no estoque quando existe
            // algum volume classificado como normal
            if ($totalAproveitavelCentavos > 0) {
                $quantidadeAproveitavel = number_format(
                    $totalAproveitavelCentavos / 100,
                    2,
                    '.',
                    ''
                );

                $observacoes = sprintf(
                    'Entrada gerada pelo registro de ordenha de %s, período %s. Considerado somente o volume de qualidade normal.',
                    $dataColeta,
                    $periodo
                );

                $stmtMovimentacao = $this->conn->prepare("
                INSERT INTO movimentacao_estoque (
                    id_produto,
                    id_usuario,
                    tipo_movimentacao,
                    quantidade,
                    observacoes
                ) VALUES (?, ?, 'entrada', ?, ?)
            ");

                $stmtMovimentacao->execute([
                    $idProduto,
                    $usuarioId,
                    $quantidadeAproveitavel,
                    $observacoes
                ]);


                $stmtAtualizarEstoque = $this->conn->prepare("
    UPDATE produtos
    SET estoque_atual = COALESCE(estoque_atual, 0) + ?
    WHERE id = ?
      AND id_usuario = ?
");

                $stmtAtualizarEstoque->execute([
                    $quantidadeAproveitavel,
                    $idProduto,
                    $usuarioId
                ]);

                if ($stmtAtualizarEstoque->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Não foi possível atualizar o estoque do produto de destino.'
                    );
                }
            }



            $this->conn->commit();

            return [
                'animais_registrados' => count($animaisSelecionados),
                'total_ordenhado' => $totalOrdenhadoCentavos / 100,
                'total_aproveitavel' => $totalAproveitavelCentavos / 100
            ];
        } catch (Throwable $erro) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $erro;
        }
    }







    public function cadastrarProduto(
        $usuarioId,
        $categoriaId,
        $nome,
        $unidadeMedida,
        $estoqueInicial,
        $estoqueMinimo = 0
    ) {
        $usuarioId = (int) $usuarioId;
        $categoriaId = (int) $categoriaId;
        $nome = trim((string) $nome);
        $unidadeMedida = trim((string) $unidadeMedida);

        // Unidades permitidas pela tabela produtos.
        $unidadesPermitidas = [
            'kg',
            'litros',
            'doses',
            'unidades',
            'frascos',
            'fardo'
        ];

        if (
            $usuarioId <= 0 ||
            $categoriaId <= 0 ||
            $nome === '' ||
            mb_strlen($nome, 'UTF-8') > 100 ||
            !in_array($unidadeMedida, $unidadesPermitidas, true)
        ) {
            throw new InvalidArgumentException(
                'Os dados do produto são inválidos.'
            );
        }

        // Normaliza e valida os valores decimais.
        $normalizarQuantidade = static function ($valor, $campo) {
            if (!is_scalar($valor)) {
                throw new InvalidArgumentException(
                    $campo . ' inválido.'
                );
            }

            $valor = str_replace(',', '.', trim((string) $valor));

            if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $valor)) {
                throw new InvalidArgumentException(
                    $campo . ' deve ser um número não negativo, com até duas casas decimais.'
                );
            }

            return number_format((float) $valor, 2, '.', '');
        };

        $estoqueInicial = $normalizarQuantidade(
            $estoqueInicial,
            'Estoque inicial'
        );

        $estoqueMinimo = $normalizarQuantidade(
            $estoqueMinimo,
            'Estoque mínimo'
        );

        // Confirma que a categoria existe.
        $stmtCategoria = $this->conn->prepare("
        SELECT id, nome
        FROM categorias_estoque
        WHERE id = ?
        LIMIT 1
    ");

        $stmtCategoria->execute([$categoriaId]);

        $categoria = $stmtCategoria->fetch(PDO::FETCH_ASSOC);

        if (!$categoria) {
            throw new InvalidArgumentException(
                'A categoria selecionada não existe.'
            );
        }

        // Leite não utiliza estoque mínimo e deve ser medido em litros.
        if (strcasecmp(trim($categoria['nome']), 'Leite') === 0) {
            if ($unidadeMedida !== 'litros') {
                throw new InvalidArgumentException(
                    'Produtos da categoria Leite devem utilizar litros.'
                );
            }

            $estoqueMinimo = '0.00';
        }

        $this->conn->beginTransaction();

        try {
            // Cadastra o produto com o estoque inicial informado.
            $stmtProduto = $this->conn->prepare("
            INSERT INTO produtos (
                id_usuario,
                id_categoria,
                nome,
                quantidade,
                unidade_medida,
                estoque_minimo,
                estoque_atual
            ) VALUES (?, ?, ?, 0, ?, ?, ?)
        ");

            $stmtProduto->execute([
                $usuarioId,
                $categoriaId,
                $nome,
                $unidadeMedida,
                $estoqueMinimo,
                $estoqueInicial
            ]);

            $idProduto = (int) $this->conn->lastInsertId();

            // Registra o saldo inicial no histórico, quando for maior que zero.
            if ((float) $estoqueInicial > 0) {
                $stmtMovimentacao = $this->conn->prepare("
                INSERT INTO movimentacao_estoque (
                    id_produto,
                    id_usuario,
                    tipo_movimentacao,
                    quantidade,
                    observacoes
                ) VALUES (?, ?, 'entrada', ?, ?)
            ");

                $stmtMovimentacao->execute([
                    $idProduto,
                    $usuarioId,
                    $estoqueInicial,
                    'Saldo inicial informado no cadastro do produto.'
                ]);
            }

            $this->conn->commit();

            return $idProduto;
        } catch (Throwable $erro) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $erro;
        }
    }



    /**
     * Verifica se a vaca já entrou no período seco.
     */
    private function estaNoPeriodoSeco(
        $usuarioId,
        $idBovino,
        $dataColeta
    ) {
        $stmt = $this->conn->prepare("
        SELECT r.id
        FROM reproducao r
        WHERE r.id_vaca = ?
          AND r.id_usuario = ?
          AND r.status_resultado = 'sucesso'
          AND r.data_parto IS NULL
          AND r.data_prevista_parto <= DATE_ADD(
              ?,
              INTERVAL 60 DAY
          )
        LIMIT 1
        FOR UPDATE
    ");

        $stmt->execute([
            $idBovino,
            $usuarioId,
            $dataColeta
        ]);

        return $stmt->fetchColumn() !== false;
    }
}
