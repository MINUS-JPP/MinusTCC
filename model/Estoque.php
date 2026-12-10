<?php

class Estoque
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /**
     * Lista as categorias e a quantidade de produtos
     * cadastrados pelo usuário em cada categoria.
     */
    public function listarCategorias($usuarioId)
    {
        $stmt = $this->conn->prepare("
            SELECT
                c.id,
                c.nome,
                COUNT(p.id) AS total_produtos
            FROM categorias_estoque c
            LEFT JOIN produtos p
                ON p.id_categoria = c.id
                AND p.id_usuario = ?
            GROUP BY c.id, c.nome
            ORDER BY c.id ASC
        ");

        $stmt->execute([(int) $usuarioId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retorna os indicadores gerais do estoque.
     */
    public function obterResumo($usuarioId)
    {
        $stmt = $this->conn->prepare("
        SELECT
            COUNT(p.id) AS total_produtos,

            COALESCE(
                SUM(
                    CASE
                        WHEN LOWER(c.nome) <> 'leite'
                             AND p.estoque_atual <= p.estoque_minimo
                        THEN 1
                        ELSE 0
                    END
                ),
                0
            ) AS produtos_baixo

        FROM produtos p

        INNER JOIN categorias_estoque c
            ON c.id = p.id_categoria

        WHERE p.id_usuario = ?
    ");

        $stmt->execute([(int) $usuarioId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    /**
     * Pesquisa e filtra os produtos do usuário.
     */
    public function listarProdutos(
        $usuarioId,
        $categoriaId = null,
        $pesquisa = '',
        $status = 'todos'
    ) {
       $statusPermitidos = [
    'todos',
    'baixo',
    'em_estoque',
    'esgotado',
    'desativados'
];

if (!in_array($status, $statusPermitidos, true)) {
    $status = 'todos';
}

        $sql = "
        SELECT
            p.id,
            p.nome,
            p.id_categoria,
            c.nome AS categoria,
            p.quantidade,
            p.unidade_medida,
            p.estoque_minimo,
            p.estoque_atual AS saldo_atual,

            CASE
    WHEN p.ativo = 0
        THEN 'desativado'
    WHEN COALESCE(p.estoque_atual, 0) <= 0
        THEN 'esgotado'
    WHEN LOWER(c.nome) = 'leite'
        THEN 'para_venda'
    WHEN p.estoque_atual <= p.estoque_minimo
        THEN 'baixo'
    ELSE 'em_estoque'
END AS status_estoque

        FROM produtos p

        INNER JOIN categorias_estoque c
            ON c.id = p.id_categoria

        WHERE p.id_usuario = ?

    ";

        $parametros = [(int) $usuarioId];

        // Categoria selecionada na ficha.
        if (
            $categoriaId !== null &&
            $categoriaId !== '' &&
            $categoriaId !== 'todos'
        ) {
            $categoriaValidada = filter_var(
                $categoriaId,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($categoriaValidada === false) {
                return [];
            }

            $sql .= " AND p.id_categoria = ?";
            $parametros[] = (int) $categoriaValidada;
        }

        // Pesquisa pelo nome do produto.
        $pesquisa = trim((string) $pesquisa);

        if ($pesquisa !== '') {
            $sql .= " AND p.nome LIKE ?";
            $parametros[] = '%' . $pesquisa . '%';
        }

        // Filtro de estoque baixo: nunca inclui a categoria Leite.
        if ($status === 'baixo') {
            $sql .= "
            AND LOWER(c.nome) <> 'leite'
            AND p.estoque_atual <= p.estoque_minimo
        ";
        }

        // Produtos disponíveis, incluindo leite com saldo positivo.
        elseif ($status === 'em_estoque') {
            $sql .= "
            AND (
                (
                    LOWER(c.nome) = 'leite'
                    AND p.estoque_atual > 0
                )
                OR
                (
                    LOWER(c.nome) <> 'leite'
                    AND p.estoque_atual > p.estoque_minimo
                )
            )
        ";
        } 
        
        elseif ($status === 'esgotado') {
            $sql .= " AND COALESCE(p.estoque_atual, 0) <= 0";
        }

        if ($status === 'desativados') {
    $sql .= " AND p.ativo = 0";
} else {
    $sql .= " AND p.ativo = 1";
}

        $sql .= " ORDER BY p.nome ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarMovimentacoes(
        $usuarioId,
        $pesquisa = '',
        $tipo = 'todos',
        $dataInicio = '',
        $dataFim = '',
        $idProduto = null
    ) {
        $tiposPermitidos = [
            'todos',
            'entrada',
            'saida',
            'descarte'
        ];

        if (!in_array($tipo, $tiposPermitidos, true)) {
            $tipo = 'todos';
        }

        // Valida o ID do produto selecionado.
        if ($idProduto !== null && $idProduto !== '') {
            $idProdutoValidado = filter_var(
                $idProduto,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($idProdutoValidado === false) {
                return [];
            }

            $idProduto = (int) $idProdutoValidado;
        } else {
            $idProduto = null;
        }

        // Valida as datas recebidas pelo formulário.
        $validarData = static function ($data) {
            if ($data === '' || $data === null) {
                return '';
            }

            if (!is_string($data)) {
                return '';
            }

            $dataObjeto = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $data
            );

            $erros = DateTimeImmutable::getLastErrors();

            if (
                !$dataObjeto ||
                $dataObjeto->format('Y-m-d') !== $data ||
                (
                    $erros !== false &&
                    (
                        $erros['warning_count'] > 0 ||
                        $erros['error_count'] > 0
                    )
                )
            ) {
                return '';
            }

            return $data;
        };

        $dataInicio = $validarData($dataInicio);
        $dataFim = $validarData($dataFim);

        $sql = "
        SELECT
            m.id,
            m.id_produto,
            p.nome AS produto,
            p.unidade_medida,
            m.tipo_movimentacao,
            m.quantidade,
            m.data_movimentacao,
            m.observacoes
        FROM movimentacao_estoque m
        INNER JOIN produtos p
            ON p.id = m.id_produto
            AND p.id_usuario = m.id_usuario
        WHERE m.id_usuario = ?
    ";

        $parametros = [(int) $usuarioId];

        // Pesquisa pelo nome do produto ou pelas observações.
        $pesquisa = trim((string) $pesquisa);
        $pesquisa = mb_substr($pesquisa, 0, 100, 'UTF-8');

        if ($pesquisa !== '') {
            $sql .= "
            AND (
                p.nome LIKE ?
                OR m.observacoes LIKE ?
            )
        ";

            $parametros[] = '%' . $pesquisa . '%';
            $parametros[] = '%' . $pesquisa . '%';
        }

        // Filtra um produto específico, quando selecionado.
        if ($idProduto !== null) {
            $sql .= " AND m.id_produto = ?";
            $parametros[] = $idProduto;
        }

        // Filtra pelo tipo de movimentação.
        if ($tipo !== 'todos') {
            $sql .= " AND m.tipo_movimentacao = ?";
            $parametros[] = $tipo;
        }

        // Considera todo o dia inicial.
        if ($dataInicio !== '') {
            $sql .= " AND m.data_movimentacao >= ?";
            $parametros[] = $dataInicio . ' 00:00:00';
        }

        // Inclui o dia final inteiro.
        if ($dataFim !== '') {
            $sql .= "
            AND m.data_movimentacao < DATE_ADD(?, INTERVAL 1 DAY)
        ";

            $parametros[] = $dataFim;
        }

        // Primeiro as movimentações mais recentes.
        $sql .= "
        ORDER BY m.data_movimentacao DESC, m.id DESC
    ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cadastrarProduto($usuarioId, array $dados)
    {
        // Valida o usuário responsável pelo cadastro.
        $usuarioId = filter_var(
            $usuarioId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($usuarioId === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Usuário inválido.'
            ];
        }

        // Valida a categoria escolhida.
        $idCategoria = filter_var(
            $dados['id_categoria'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($idCategoria === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Selecione uma categoria válida.'
            ];
        }

        // Valida o nome do produto.
        $nome = trim((string) ($dados['nome'] ?? ''));

        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 100) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe um nome com até 100 caracteres.'
            ];
        }

        // Aceita somente as unidades existentes no banco.
        $unidade = trim(
            (string) ($dados['unidade_medida'] ?? '')
        );

        $unidadesPermitidas = [
            'kg',
            'litros',
            'doses',
            'unidades',
            'frascos',
            'fardo'
        ];

        if (!in_array($unidade, $unidadesPermitidas, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Selecione uma unidade de medida válida.'
            ];
        }

        // Valida quantidades e impede valores negativos.
        $validarQuantidade = static function ($valor) {
            if (!is_scalar($valor) || trim((string) $valor) === '') {
                return false;
            }

            if (!is_numeric($valor)) {
                return false;
            }

            $numero = (float) $valor;

            if (!is_finite($numero) || $numero < 0) {
                return false;
            }

            return round($numero, 2);
        };

        $estoqueInicial = $validarQuantidade(
            $dados['estoque_inicial'] ?? '0'
        );

        $estoqueMinimo = $validarQuantidade(
            $dados['estoque_minimo'] ?? '0'
        );

        if ($estoqueInicial === false || $estoqueMinimo === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe quantidades válidas e não negativas.'
            ];
        }

        // Confere se a categoria existe.
        $stmtCategoria = $this->conn->prepare("
        SELECT nome
        FROM categorias_estoque
        WHERE id = ?
        LIMIT 1
    ");

        $stmtCategoria->execute([$idCategoria]);

        $nomeCategoria = $stmtCategoria->fetchColumn();

        if ($nomeCategoria === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'A categoria selecionada não existe.'
            ];
        }

        // O leite produzido é controlado em litros.
        if (mb_strtolower(trim($nomeCategoria), 'UTF-8') === 'leite') {
            if ($unidade !== 'litros') {
                return [
                    'sucesso' => false,
                    'mensagem' => 'Produtos da categoria Leite devem usar litros.'
                ];
            }

            // A categoria Leite não utiliza estoque mínimo.
            $estoqueMinimo = 0;
        }

        try {
            // Produto e movimentação inicial são gravados juntos.
            $this->conn->beginTransaction();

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
                $idCategoria,
                $nome,
                $unidade,
                $estoqueMinimo,
                $estoqueInicial
            ]);

            $produtoId = (int) $this->conn->lastInsertId();

            // Se houver saldo inicial, registra a entrada no histórico.
            if ($estoqueInicial > 0) {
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
                    $produtoId,
                    $usuarioId,
                    $estoqueInicial,
                    'Estoque inicial informado no cadastro do produto.'
                ]);
            }

            $this->conn->commit();

            return [
                'sucesso' => true,
                'id' => $produtoId,
                'mensagem' => 'Produto cadastrado com sucesso.'
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }




    public function atualizarProduto($usuarioId, $produtoId, array $dados)
    {
        $usuarioId = filter_var(
            $usuarioId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $produtoId = filter_var(
            $produtoId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($usuarioId === false || $produtoId === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Usuário ou produto inválido.'
            ];
        }

        $nome = trim((string) ($dados['nome'] ?? ''));

        if ($nome === '' || mb_strlen($nome, 'UTF-8') > 100) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe um nome com até 100 caracteres.'
            ];
        }

        $idCategoria = filter_var(
            $dados['id_categoria'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($idCategoria === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Selecione uma categoria válida.'
            ];
        }

        $unidade = $dados['unidade_medida'] ?? '';

        $unidadesPermitidas = [
            'kg',
            'litros',
            'doses',
            'unidades',
            'frascos',
            'fardo'
        ];

        if (!in_array($unidade, $unidadesPermitidas, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Selecione uma unidade de medida válida.'
            ];
        }

        $valorMinimo = $dados['estoque_minimo'] ?? '';

        if (
            !is_scalar($valorMinimo) ||
            trim((string) $valorMinimo) === '' ||
            !is_numeric($valorMinimo) ||
            !is_finite((float) $valorMinimo) ||
            (float) $valorMinimo < 0
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe um estoque mínimo válido.'
            ];
        }

        $estoqueMinimo = round((float) $valorMinimo, 2);

        try {
            $this->conn->beginTransaction();

            // Busca somente o produto pertencente ao usuário.
            $stmtProduto = $this->conn->prepare("
            SELECT
                id_categoria,
                unidade_medida,
                estoque_atual,
                ativo
            FROM produtos
            WHERE id = ?
              AND id_usuario = ?
            FOR UPDATE
        ");

            $stmtProduto->execute([$produtoId, $usuarioId]);
            $produto = $stmtProduto->fetch(PDO::FETCH_ASSOC);

            if (!$produto || (int) $produto['ativo'] !== 1) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'Produto não encontrado ou inativo.'
                ];
            }

            // Confirma que a nova categoria existe.
            $stmtCategoria = $this->conn->prepare("
            SELECT nome
            FROM categorias_estoque
            WHERE id = ?
        ");

            $stmtCategoria->execute([$idCategoria]);
            $nomeCategoria = $stmtCategoria->fetchColumn();

            if ($nomeCategoria === false) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'A categoria selecionada não existe.'
                ];
            }

            // A categoria Leite utiliza litros e não tem estoque mínimo.
            if (strtolower(trim($nomeCategoria)) === 'leite') {
                if ($unidade !== 'litros') {
                    $this->conn->rollBack();

                    return [
                        'sucesso' => false,
                        'mensagem' => 'Produtos da categoria Leite devem usar litros.'
                    ];
                }

                $estoqueMinimo = 0;
            }

            $categoriaAlterada =
                (int) $produto['id_categoria'] !== (int) $idCategoria;

            $unidadeAlterada =
                $produto['unidade_medida'] !== $unidade;

            // Não permite mudar a categoria ou a unidade de um produto
            // que possua saldo ou histórico de movimentações.
            if ($categoriaAlterada || $unidadeAlterada) {
                if (abs((float) $produto['estoque_atual']) > 0.0001) {
                    $this->conn->rollBack();

                    return [
                        'sucesso' => false,
                        'mensagem' => 'Para mudar a categoria ou unidade, o produto precisa estar com saldo zero.'
                    ];
                }

                $stmtHistorico = $this->conn->prepare("
                SELECT COUNT(*)
                FROM movimentacao_estoque
                WHERE id_produto = ?
                  AND id_usuario = ?
            ");

                $stmtHistorico->execute([$produtoId, $usuarioId]);

                if ((int) $stmtHistorico->fetchColumn() > 0) {
                    $this->conn->rollBack();

                    return [
                        'sucesso' => false,
                        'mensagem' => 'Não é possível mudar a categoria ou unidade de um produto com histórico de movimentações.'
                    ];
                }
            }

            // O saldo atual não é alterado por esta edição.
            $stmtAtualizar = $this->conn->prepare("
            UPDATE produtos
            SET
                id_categoria = ?,
                nome = ?,
                unidade_medida = ?,
                estoque_minimo = ?
            WHERE id = ?
              AND id_usuario = ?
              AND ativo = 1
        ");

            $stmtAtualizar->execute([
                $idCategoria,
                $nome,
                $unidade,
                $estoqueMinimo,
                $produtoId,
                $usuarioId
            ]);

            $this->conn->commit();

            return [
                'sucesso' => true,
                'mensagem' => 'Produto atualizado com sucesso.'
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }


    public function desativarProduto($usuarioId, $produtoId)
    {
        $usuarioId = filter_var(
            $usuarioId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $produtoId = filter_var(
            $produtoId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($usuarioId === false || $produtoId === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Usuário ou produto inválido.'
            ];
        }

        try {
            $this->conn->beginTransaction();

            // Bloqueia a linha durante a verificação do saldo.
            $stmtProduto = $this->conn->prepare("
            SELECT estoque_atual, ativo
            FROM produtos
            WHERE id = ?
              AND id_usuario = ?
            FOR UPDATE
        ");

            $stmtProduto->execute([$produtoId, $usuarioId]);
            $produto = $stmtProduto->fetch(PDO::FETCH_ASSOC);

            if (!$produto || (int) $produto['ativo'] !== 1) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'Produto não encontrado ou já inativo.'
                ];
            }

            // Não deixa um produto com saldo desaparecer da listagem.
            if (abs((float) $produto['estoque_atual']) > 0.0001) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'O produto precisa estar com saldo zero para ser desativado.'
                ];
            }

            $stmtDesativar = $this->conn->prepare("
            UPDATE produtos
            SET ativo = 0
            WHERE id = ?
              AND id_usuario = ?
              AND ativo = 1
        ");

            $stmtDesativar->execute([$produtoId, $usuarioId]);

            $this->conn->commit();

            return [
                'sucesso' => true,
                'mensagem' => 'Produto desativado com sucesso.'
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }



    public function registrarMovimentacao($usuarioId, array $dados)
    {
        $usuarioId = filter_var(
            $usuarioId,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $produtoId = filter_var(
            $dados['id_produto'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($usuarioId === false || $produtoId === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Usuário ou produto inválido.'
            ];
        }

        $tipo = $dados['tipo_movimentacao'] ?? '';

        $tiposPermitidos = ['entrada', 'saida', 'descarte'];

        if (!in_array($tipo, $tiposPermitidos, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Selecione um tipo de movimentação válido.'
            ];
        }

        $valorQuantidade = $dados['quantidade'] ?? null;

        if (
            !is_scalar($valorQuantidade) ||
            trim((string) $valorQuantidade) === '' ||
            !is_numeric($valorQuantidade) ||
            !is_finite((float) $valorQuantidade)
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe uma quantidade válida.'
            ];
        }

        $quantidade = round((float) $valorQuantidade, 2);

        if ($quantidade <= 0) {
            return [
                'sucesso' => false,
                'mensagem' => 'A quantidade deve ser maior que zero.'
            ];
        }

        $observacoes = $dados['observacoes'] ?? '';

        if (!is_scalar($observacoes)) {
            return [
                'sucesso' => false,
                'mensagem' => 'As observações informadas são inválidas.'
            ];
        }

        $observacoes = trim((string) $observacoes);

        try {
            $this->conn->beginTransaction();

            // Bloqueia o produto durante a atualização do saldo.
            $stmtProduto = $this->conn->prepare("
            SELECT estoque_atual
            FROM produtos
            WHERE id = ?
              AND id_usuario = ?
              AND ativo = 1
            FOR UPDATE
        ");

            $stmtProduto->execute([$produtoId, $usuarioId]);

            $produto = $stmtProduto->fetch(PDO::FETCH_ASSOC);

            if (!$produto) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'Produto não encontrado ou inativo.'
                ];
            }

            $saldoAtual = (float) $produto['estoque_atual'];

            // Entradas somam; saídas e descartes subtraem.
            $novoSaldo = $tipo === 'entrada'
                ? $saldoAtual + $quantidade
                : $saldoAtual - $quantidade;

            if ($novoSaldo < -0.0001) {
                $this->conn->rollBack();

                return [
                    'sucesso' => false,
                    'mensagem' => 'A quantidade informada é maior que o saldo disponível.'
                ];
            }

            $novoSaldo = max(0, round($novoSaldo, 2));

            // Atualiza o saldo atual do produto.
            $stmtAtualizar = $this->conn->prepare("
            UPDATE produtos
            SET estoque_atual = ?
            WHERE id = ?
              AND id_usuario = ?
              AND ativo = 1
        ");

            $stmtAtualizar->execute([
                $novoSaldo,
                $produtoId,
                $usuarioId
            ]);

            // Registra o movimento no histórico.
            $stmtMovimentacao = $this->conn->prepare("
            INSERT INTO movimentacao_estoque (
                id_produto,
                id_usuario,
                tipo_movimentacao,
                quantidade,
                observacoes
            ) VALUES (?, ?, ?, ?, ?)
        ");

            $stmtMovimentacao->execute([
                $produtoId,
                $usuarioId,
                $tipo,
                $quantidade,
                $observacoes !== '' ? $observacoes : null
            ]);

            $this->conn->commit();

            return [
                'sucesso' => true,
                'mensagem' => 'Movimentação registrada com sucesso.',
                'saldo_atual' => $novoSaldo
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            throw $e;
        }
    }


    public function reativarProduto($usuarioId, $produtoId)
{
    $usuarioId = filter_var(
        $usuarioId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $produtoId = filter_var(
        $produtoId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($usuarioId === false || $produtoId === false) {
        return [
            'sucesso' => false,
            'mensagem' => 'Usuário ou produto inválido.'
        ];
    }

    try {
        $this->conn->beginTransaction();

        // Confirma que o produto pertence ao usuário.
        $stmtProduto = $this->conn->prepare("
            SELECT ativo
            FROM produtos
            WHERE id = ?
              AND id_usuario = ?
            FOR UPDATE
        ");

        $stmtProduto->execute([$produtoId, $usuarioId]);

        $produto = $stmtProduto->fetch(PDO::FETCH_ASSOC);

        if (!$produto) {
            $this->conn->rollBack();

            return [
                'sucesso' => false,
                'mensagem' => 'Produto não encontrado.'
            ];
        }

        if ((int) $produto['ativo'] === 1) {
            $this->conn->rollBack();

            return [
                'sucesso' => false,
                'mensagem' => 'Este produto já está ativo.'
            ];
        }

        // Reativa sem apagar ou alterar o histórico.
        $stmtReativar = $this->conn->prepare("
            UPDATE produtos
            SET ativo = 1
            WHERE id = ?
              AND id_usuario = ?
              AND ativo = 0
        ");

        $stmtReativar->execute([$produtoId, $usuarioId]);

        $this->conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => 'Produto reativado com sucesso.'
        ];

    } catch (Throwable $e) {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        throw $e;
    }
}
}
