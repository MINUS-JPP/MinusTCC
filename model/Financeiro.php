<?php

require_once __DIR__ . '/Bovinos.php';

class Financeiro
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }


    public function registrarCompraBovinos($usuarioId, array $dados)
{
    $usuarioId = filter_var(
        $usuarioId,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $idLote = filter_var(
        $dados['id_lote'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($usuarioId === false || $idLote === false) {
        return [
            'sucesso' => false,
            'mensagem' => 'Usuário ou lote inválido.'
        ];
    }

    $dataCompra = trim((string) ($dados['data_compra'] ?? ''));

    $data = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dataCompra
    );

    if (
        !$data ||
        $data->format('Y-m-d') !== $dataCompra ||
        $data > new DateTimeImmutable('today')
    ) {
        return [
            'sucesso' => false,
            'mensagem' => 'Informe uma data de compra válida.'
        ];
    }

    $animais = $dados['animais'] ?? null;

    if (!is_array($animais) || count($animais) === 0) {
        return [
            'sucesso' => false,
            'mensagem' => 'Adicione pelo menos um bovino à compra.'
        ];
    }

    $fornecedorNome = trim(
        (string) ($dados['fornecedor_nome'] ?? '')
    );

    $fornecedorCpfCnpj = trim(
        (string) ($dados['fornecedor_cpf_cnpj'] ?? '')
    );

    $notaFiscal = trim(
        (string) ($dados['nota_fiscal'] ?? '')
    );

    $formaPagamento = $dados['forma_pagamento'] ?? '';

    $formasPermitidas = [
        '',
        'dinheiro',
        'pix',
        'boleto',
        'cheque',
        'transferencia'
    ];

    if (!in_array($formaPagamento, $formasPermitidas, true)) {
        return [
            'sucesso' => false,
            'mensagem' => 'Forma de pagamento inválida.'
        ];
    }

    if (
        mb_strlen($fornecedorNome, 'UTF-8') > 100 ||
        mb_strlen($fornecedorCpfCnpj, 'UTF-8') > 18 ||
        mb_strlen($notaFiscal, 'UTF-8') > 50
    ) {
        return [
            'sucesso' => false,
            'mensagem' => 'Confira os dados do fornecedor e da nota fiscal.'
        ];
    }

    if (
    $fornecedorCpfCnpj !== '' &&
    !\Src\Validator::validate($fornecedorCpfCnpj)
) {
    return [
        'sucesso' => false,
        'mensagem' => 'CPF ou CNPJ do fornecedor inválido.'
    ];
}

    $formasFase = [
        'recem-nascido',
        'desmame',
        'recria',
        'terminacao',
        'adulto'
    ];

    $funcoesPermitidas = [
        '',
        'corte',
        'reprodutor',
        'leiteira'
    ];

    $statusReprodutivos = [
        'vazia',
        'prenha'
    ];

    $statusLactacaoPermitidos = [
        'nao_lactante',
        'lactando',
        'seca'
    ];

    $animaisValidados = [];
    $brincosInformados = [];

    foreach (array_values($animais) as $indice => $animal) {

        if (!is_array($animal)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Dados inválidos para um dos animais.'
            ];
        }

        $brinco = trim((string) ($animal['brinco'] ?? ''));
        $nome = trim((string) ($animal['nome'] ?? ''));
        $raca = trim((string) ($animal['raca'] ?? ''));

        $sexo = $animal['sexo'] ?? '';
        $fase = $animal['fase'] ?? '';
        $dataNascimento = $animal['data_nasc'] ?? '';

        $funcao = $animal['funcao'] ?? '';

        $statusReprodutivo = $animal['status_reprodutivo'] ?? 'vazia';

        $statusLactacao = $animal['status_lactacao'] ?? 'nao_lactante';

        $fertilidade = $animal['fertilidade'] ?? 0;

        $valorTexto = trim(
            (string) ($animal['valor_compra'] ?? '')
        );

        // Aceita valores no formato 2500.50 ou 2.500,50.
        $valorTexto = str_replace(['R$', ' '], '', $valorTexto);

        if (strpos($valorTexto, ',') !== false) {
            $valorTexto = str_replace('.', '', $valorTexto);
            $valorTexto = str_replace(',', '.', $valorTexto);
        }

        if (
            $brinco === '' ||
            $raca === '' ||
            $dataNascimento === '' ||
            mb_strlen($brinco, 'UTF-8') > 100 ||
            mb_strlen($nome, 'UTF-8') > 100 ||
            mb_strlen($raca, 'UTF-8') > 100
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Confira o brinco, nome, raça e nascimento do bovino ' . ($indice + 1) . '.'
            ];
        }

        if (isset($brincosInformados[mb_strtolower($brinco, 'UTF-8')])) {
            return [
                'sucesso' => false,
                'mensagem' => 'Existem brincos repetidos nesta compra.'
            ];
        }

        $brincosInformados[
            mb_strtolower($brinco, 'UTF-8')
        ] = true;

        if (!in_array($sexo, ['masculino', 'feminino'], true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Sexo inválido no bovino ' . ($indice + 1) . '.'
            ];
        }

        if (!in_array($fase, $formasFase, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Fase inválida no bovino ' . ($indice + 1) . '.'
            ];
        }

        if (!in_array($funcao, $funcoesPermitidas, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Função inválida no bovino ' . ($indice + 1) . '.'
            ];
        }

        if (!in_array($statusReprodutivo, $statusReprodutivos, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Situação reprodutiva inválida.'
            ];
        }

        if (!in_array($statusLactacao, $statusLactacaoPermitidos, true)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Situação de ordenha inválida.'
            ];
        }

        $nascimento = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dataNascimento
        );

        if (
            !$nascimento ||
            $nascimento->format('Y-m-d') !== $dataNascimento ||
            $nascimento > new DateTimeImmutable('today')
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Data de nascimento inválida no bovino ' . ($indice + 1) . '.'
            ];
        }

        if (
            !is_numeric($fertilidade) ||
            $fertilidade < 0 ||
            $fertilidade > 100
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Fertilidade inválida.'
            ];
        }

        if (
            !is_numeric($valorTexto) ||
            !is_finite((float) $valorTexto) ||
            (float) $valorTexto <= 0
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe um valor de compra válido para o bovino ' . ($indice + 1) . '.'
            ];
        }

        $idPai = ($animal['id_pai'] ?? '') === ''
            ? null
            : filter_var($animal['id_pai'], FILTER_VALIDATE_INT);

        $idMae = ($animal['id_mae'] ?? '') === ''
            ? null
            : filter_var($animal['id_mae'], FILTER_VALIDATE_INT);

        if (
            ($idPai !== null && (!$idPai || $idPai < 1)) ||
            ($idMae !== null && (!$idMae || $idMae < 1))
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Referência de pai ou mãe inválida.'
            ];
        }

        $animaisValidados[] = [
            'brinco' => $brinco,
            'nome' => $nome !== '' ? $nome : null,
            'raca' => $raca,
            'sexo' => $sexo,
            'fase' => $fase,
            'data_nasc' => $dataNascimento,
            'local_nascimento' => trim((string) ($animal['local_nascimento'] ?? '')) ?: null,
            'id_pai' => $idPai,
            'id_mae' => $idMae,
            'funcao' => $funcao !== '' ? $funcao : null,
            'status_reprodutivo' => $sexo === 'feminino'
                ? $statusReprodutivo
                : 'vazia',
            'status_lactacao' => $sexo === 'feminino'
                ? $statusLactacao
                : 'nao_lactante',
            'fertilidade' => (float) $fertilidade,
            'valor_compra' => round((float) $valorTexto, 2)
        ];
    }

    $codigoCompra = bin2hex(random_bytes(16));

    $valorTotal = 0;

    try {
        $this->conn->beginTransaction();

        $modeloBovinos = new bovinos($this->conn);

        $stmtDuplicidade = $this->conn->prepare("
            SELECT id
            FROM bovinos
            WHERE brinco = ?
              AND id_usuario = ?
            LIMIT 1
            FOR UPDATE
        ");

        $stmtLactacao = $this->conn->prepare("
            UPDATE bovinos
            SET status_lactacao = ?
            WHERE id = ?
              AND id_usuario = ?
        ");

        $stmtCusto = $this->conn->prepare("
            INSERT INTO custos (
                id_bovino,
                id_usuario,
                data_custo,
                tipo_custo,
                descricao,
                valor,
                nota_fiscal,
                tipo_registro,
                codigo_compra,
                quantidade,
                valor_unitario,
                fornecedor_nome,
                fornecedor_cpf_cnpj,
                forma_pagamento
            ) VALUES (
                ?, ?, ?, 'outro', ?, ?, ?, 'compra_bovino',
                ?, 1, ?, ?, ?, ?
            )
        ");

        foreach ($animaisValidados as $animal) {

            // Impede a utilização de um brinco já cadastrado.
            $stmtDuplicidade->execute([
                $animal['brinco'],
                $usuarioId
            ]);

            if ($stmtDuplicidade->fetchColumn()) {
                throw new RuntimeException(
                    'O brinco ' . $animal['brinco'] . ' já está cadastrado.'
                );
            }

            // Reaproveita o cadastro existente de bovinos.
            $dadosBovino = [
                'brinco' => $animal['brinco'],
                'nome' => $animal['nome'],
                'raca' => $animal['raca'],
                'sexo' => $animal['sexo'],
                'fase' => $animal['fase'],
                'data_nasc' => $animal['data_nasc'],
                'local_nascimento' => $animal['local_nascimento'],
                'id_pai' => $animal['id_pai'],
                'id_mae' => $animal['id_mae'],
                'funcao' => $animal['funcao'],
                'status_reprodutivo' => $animal['status_reprodutivo'],
                'fertilidade' => $animal['fertilidade'],
                'metodo_nascimento' => null,
                'origem' => 'comprado',
                'id_lote' => $idLote
            ];

            if (!$modeloBovinos->criarBovino($usuarioId, $dadosBovino)) {
                throw new RuntimeException(
                    'Não foi possível cadastrar o bovino ' . $animal['brinco'] . '. Verifique o lote e os dados dos pais.'
                );
            }

            $idBovino = (int) $this->conn->lastInsertId();

            if ($idBovino <= 0) {
                throw new RuntimeException(
                    'Não foi possível identificar o bovino cadastrado.'
                );
            }

            // Atualiza a situação de ordenha do animal comprado.
            $stmtLactacao->execute([
                $animal['status_lactacao'],
                $idBovino,
                $usuarioId
            ]);

            // Registra o custo individual vinculado ao bovino.
            $descricao = 'Compra de bovino - Brinco: ' . $animal['brinco'];

            $stmtCusto->execute([
                $idBovino,
                $usuarioId,
                $dataCompra,
                $descricao,
                $animal['valor_compra'],
                $notaFiscal !== '' ? $notaFiscal : null,
                $codigoCompra,
                $animal['valor_compra'],
                $fornecedorNome !== '' ? $fornecedorNome : null,
                $fornecedorCpfCnpj !== '' ? $fornecedorCpfCnpj : null,
                $formaPagamento !== '' ? $formaPagamento : null
            ]);

            $valorTotal += $animal['valor_compra'];
        }

        $this->conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => count($animaisValidados) . ' bovino(s) comprado(s) e cadastrado(s) com sucesso.',
            'codigo_compra' => $codigoCompra,
            'quantidade' => count($animaisValidados),
            'valor_total' => round($valorTotal, 2)
        ];

    } catch (Throwable $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        return [
            'sucesso' => false,
            'mensagem' => $e instanceof PDOException && $e->getCode() === '23000'
                ? 'Não foi possível concluir a compra. Verifique os brincos, o lote e as referências dos animais.'
                : $e->getMessage()
        ];
    }
}


public function listarLancamentos(
    $usuarioId,
    $tipo = 'todos',
    $pesquisa = '',
    $dataInicio = '',
    $dataFim = ''
) {
    $tiposPermitidos = [
        'todos',
        'compras',
        'vendas',
        'despesas'
    ];

    if (!in_array($tipo, $tiposPermitidos, true)) {
        $tipo = 'todos';
    }

    $validarData = static function ($valor) {
        if (!is_string($valor) || $valor === '') {
            return '';
        }

        $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
        $erros = DateTimeImmutable::getLastErrors();

        if (
            !$data ||
            $data->format('Y-m-d') !== $valor ||
            (
                $erros !== false &&
                ($erros['warning_count'] > 0 || $erros['error_count'] > 0)
            )
        ) {
            return '';
        }

        return $valor;
    };

    $dataInicio = $validarData($dataInicio);
    $dataFim = $validarData($dataFim);
    $pesquisa = trim((string) $pesquisa);
    $pesquisa = mb_substr($pesquisa, 0, 100, 'UTF-8');

    if (
        $dataInicio !== '' &&
        $dataFim !== '' &&
        $dataInicio > $dataFim
    ) {
        return [];
    }

    $lancamentos = [];

    /*
     * BUSCA CUSTOS E COMPRAS
     */
    if ($tipo !== 'vendas') {

        $stmt = $this->conn->prepare("
            SELECT
                c.id,
                c.id_bovino,
                c.id_produto,
                c.data_custo,
                c.tipo_custo,
                c.descricao,
                c.valor,
                c.nota_fiscal,
                c.tipo_registro,
                c.codigo_compra,
                c.quantidade,
                c.valor_unitario,
                c.fornecedor_nome,
                c.fornecedor_cpf_cnpj,
                c.forma_pagamento,

                b.brinco,
                b.nome AS nome_bovino,
                b.raca,
                b.sexo,
                b.id_lote,
                l.nome AS nome_lote,

                p.nome AS nome_produto,
                p.unidade_medida

            FROM custos c

            LEFT JOIN bovinos b
                ON b.id = c.id_bovino
                AND b.id_usuario = c.id_usuario

            LEFT JOIN lote l
                ON l.id = b.id_lote
                AND l.usuario_id = b.id_usuario

            LEFT JOIN produtos p
                ON p.id = c.id_produto
                AND p.id_usuario = c.id_usuario

            WHERE c.id_usuario = ?

            ORDER BY c.data_custo DESC, c.id DESC
        ");

        $stmt->execute([(int) $usuarioId]);

        $custos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $comprasAgrupadas = [];

        foreach ($custos as $custo) {

            $data = $custo['data_custo'];

            if ($dataInicio !== '' && $data < $dataInicio) {
                continue;
            }

            if ($dataFim !== '' && $data > $dataFim) {
                continue;
            }

            $tipoRegistro = $custo['tipo_registro'] ?? 'despesa';

            /*
             * COMPRAS: agrupa todos os registros
             * que compartilham o mesmo codigo_compra.
             */
            if (
                in_array(
                    $tipoRegistro,
                    ['compra_bovino', 'compra_produto'],
                    true
                )
            ) {

                if ($tipo === 'despesas') {
                    continue;
                }

                $codigo = $custo['codigo_compra']
                    ?: 'registro-' . $custo['id'];

                $chave = $tipoRegistro . ':' . $codigo;

                if (!isset($comprasAgrupadas[$chave])) {

                    $comprasAgrupadas[$chave] = [
                        'id' => $codigo,
                        'tipo' => $tipoRegistro,
                        'natureza' => 'saida',
                        'data' => $data,
                        'descricao' => $tipoRegistro === 'compra_bovino'
                            ? 'Compra de bovinos'
                            : 'Compra de produtos',
                        'valor' => 0,
                        'quantidade_itens' => 0,
                        'fornecedor' => $custo['fornecedor_nome'],
                        'nota_fiscal' => $custo['nota_fiscal'],
                        'forma_pagamento' => $custo['forma_pagamento'],
                        'detalhes' => [
                            'codigo_compra' => $codigo,
                            'fornecedor_nome' => $custo['fornecedor_nome'],
                            'fornecedor_cpf_cnpj' => $custo['fornecedor_cpf_cnpj'],
                            'nota_fiscal' => $custo['nota_fiscal'],
                            'forma_pagamento' => $custo['forma_pagamento'],
                            'itens' => []
                        ]
                    ];
                }

                $quantidade = (float) ($custo['quantidade'] ?? 1);

                if ($quantidade <= 0) {
                    $quantidade = 1;
                }

                $comprasAgrupadas[$chave]['valor'] +=
                    (float) $custo['valor'];

                $comprasAgrupadas[$chave]['quantidade_itens'] +=
                    $tipoRegistro === 'compra_bovino'
                        ? 1
                        : $quantidade;

                if ($tipoRegistro === 'compra_bovino') {

                    $comprasAgrupadas[$chave]['detalhes']['itens'][] = [
                        'tipo_item' => 'bovino',
                        'id' => $custo['id_bovino'],
                        'brinco' => $custo['brinco'],
                        'nome' => $custo['nome_bovino'],
                        'raca' => $custo['raca'],
                        'sexo' => $custo['sexo'],
                        'lote' => $custo['nome_lote'],
                        'valor' => (float) $custo['valor']
                    ];

                } else {

                    $comprasAgrupadas[$chave]['detalhes']['itens'][] = [
                        'tipo_item' => 'produto',
                        'id' => $custo['id_produto'],
                        'nome' => $custo['nome_produto'] ?? $custo['descricao'],
                        'unidade' => $custo['unidade_medida'],
                        'quantidade' => $quantidade,
                        'valor_unitario' => (float) ($custo['valor_unitario'] ?? 0),
                        'valor' => (float) $custo['valor']
                    ];
                }

                if ($data < $comprasAgrupadas[$chave]['data']) {
                    $comprasAgrupadas[$chave]['data'] = $data;
                }

            } else {

                if ($tipo === 'compras') {
                    continue;
                }

                $lancamentos[] = [
                    'id' => (int) $custo['id'],
                    'tipo' => 'despesa',
                    'natureza' => 'saida',
                    'data' => $data,
                    'descricao' => $custo['descricao'],
                    'valor' => (float) $custo['valor'],
                    'quantidade_itens' => 1,
                    'fornecedor' => null,
                    'nota_fiscal' => $custo['nota_fiscal'],
                    'forma_pagamento' => null,

                    'detalhes' => [
                        'categoria' => $custo['tipo_custo'],
                        'descricao' => $custo['descricao'],
                        'id_bovino' => $custo['id_bovino'],
                        'brinco' => $custo['brinco'],
                        'nome_bovino' => $custo['nome_bovino'],
                        'nota_fiscal' => $custo['nota_fiscal'],
                        'valor' => (float) $custo['valor']
                    ]
                ];
            }
        }

        foreach ($comprasAgrupadas as $compra) {
            $lancamentos[] = $compra;
        }
    }

    /*
     * BUSCA VENDAS
     */
    if ($tipo !== 'compras' && $tipo !== 'despesas') {

        $stmt = $this->conn->prepare("
            SELECT
                v.*,
                b.brinco,
                b.nome AS nome_bovino,
                b.raca,
                b.sexo,
                l.nome AS nome_lote

            FROM vendas v

            LEFT JOIN bovinos b
                ON b.id = v.id_bovino
                AND b.id_usuario = v.id_usuario

            LEFT JOIN lote l
                ON l.id = b.id_lote
                AND l.usuario_id = b.id_usuario

            WHERE v.id_usuario = ?

            ORDER BY v.data_venda DESC, v.id DESC
        ");

        $stmt->execute([(int) $usuarioId]);

        $vendas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($vendas as $venda) {

            $data = $venda['data_venda'];

            if ($dataInicio !== '' && $data < $dataInicio) {
                continue;
            }

            if ($dataFim !== '' && $data > $dataFim) {
                continue;
            }

            $tipoVenda = $venda['tipo_venda'] === 'bovino'
                ? 'venda_bovino'
                : 'venda_leite';

            $descricao = $tipoVenda === 'venda_bovino'
                ? 'Venda de bovino - ' . ($venda['brinco'] ?? 'Animal')
                : 'Venda de leite';

            $lancamentos[] = [
                'id' => (int) $venda['id'],
                'tipo' => $tipoVenda,
                'natureza' => 'entrada',
                'data' => $data,
                'descricao' => $descricao,
                'valor' => (float) $venda['valor_venda'],
                'quantidade_itens' => 1,
                'fornecedor' => null,
                'nota_fiscal' => $venda['nota_fiscal'],
                'forma_pagamento' => $venda['forma_pagamento'],

                'detalhes' => [
                    'tipo_venda' => $venda['tipo_venda'],
                    'data_venda' => $data,
                    'comprador_nome' => $venda['comprador_nome'],
                    'comprador_cpf_cnpj' => $venda['comprador_cpf_cnpj'],
                    'nota_fiscal' => $venda['nota_fiscal'],
                    'forma_pagamento' => $venda['forma_pagamento'],
                    'observacoes' => $venda['observacoes'],
                    'valor' => (float) $venda['valor_venda'],

                    'brinco' => $venda['brinco'],
                    'nome_bovino' => $venda['nome_bovino'],
                    'raca' => $venda['raca'],
                    'sexo' => $venda['sexo'],
                    'lote' => $venda['nome_lote'],

                    'quant_boi' => $venda['quant_boi'],
                    'peso_final' => $venda['peso_final'],
                    'destino' => $venda['destino'],

                    'quant_leite' => $venda['quant_leite']
                ]
            ];
        }
    }

    /*
     * APLICA PESQUISA SOBRE OS DADOS DO LANÇAMENTO
     */
    if ($pesquisa !== '') {

        $lancamentos = array_filter(
            $lancamentos,
            static function ($lancamento) use ($pesquisa) {

                $conteudo = json_encode(
                    $lancamento,
                    JSON_UNESCAPED_UNICODE
                );

                return stripos($conteudo, $pesquisa) !== false;
            }
        );
    }

    // Mais recentes primeiro.
    usort(
        $lancamentos,
        static function ($a, $b) {
            return strcmp($b['data'], $a['data']);
        }
    );

    return array_values($lancamentos);
}



public function obterResumo(
    $usuarioId,
    $dataInicio = '',
    $dataFim = ''
) {
    $lancamentos = $this->listarLancamentos(
        $usuarioId,
        'todos',
        '',
        $dataInicio,
        $dataFim
    );

    $receitas = 0;
    $despesas = 0;

    foreach ($lancamentos as $lancamento) {

        if ($lancamento['natureza'] === 'entrada') {
            $receitas += $lancamento['valor'];
        } else {
            $despesas += $lancamento['valor'];
        }
    }

    return [
        'receitas' => round($receitas, 2),
        'despesas' => round($despesas, 2),
        'saldo' => round($receitas - $despesas, 2),
        'total_lancamentos' => count($lancamentos)
    ];
}



public function registrarCompraProdutos($usuarioId, array $dados)
{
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

    // Normaliza valores monetários e quantidades.
    $normalizarDecimal = static function ($valor) {

        if (!is_scalar($valor)) {
            return null;
        }

        $valor = trim((string) $valor);
        $valor = str_replace(['R$', ' '], '', $valor);

        if (strpos($valor, ',') !== false) {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }

        if (
            $valor === '' ||
            !is_numeric($valor) ||
            !is_finite((float) $valor)
        ) {
            return null;
        }

        return round((float) $valor, 2);
    };

    // Validação da data.
    $dataCompra = trim((string) ($dados['data_compra'] ?? ''));

    $data = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $dataCompra
    );

    if (
        !$data ||
        $data->format('Y-m-d') !== $dataCompra ||
        $data > new DateTimeImmutable('today')
    ) {
        return [
            'sucesso' => false,
            'mensagem' => 'Informe uma data de compra válida.'
        ];
    }

    // Dados gerais do fornecedor.
    $fornecedorNome = trim(
        (string) ($dados['fornecedor_nome'] ?? '')
    );

    $fornecedorCpfCnpj = trim(
        (string) ($dados['fornecedor_cpf_cnpj'] ?? '')
    );

    $notaFiscal = trim(
        (string) ($dados['nota_fiscal'] ?? '')
    );

    $formaPagamento = $dados['forma_pagamento'] ?? '';

    $formasPermitidas = [
        '',
        'dinheiro',
        'pix',
        'boleto',
        'cheque',
        'transferencia'
    ];

    if (!in_array($formaPagamento, $formasPermitidas, true)) {
        return [
            'sucesso' => false,
            'mensagem' => 'Forma de pagamento inválida.'
        ];
    }

    if (
    $fornecedorCpfCnpj !== '' &&
    !\Src\Validator::validate($fornecedorCpfCnpj)
) {
    return [
        'sucesso' => false,
        'mensagem' => 'CPF ou CNPJ do fornecedor inválido.'
    ];
}

    if (
        mb_strlen($fornecedorNome, 'UTF-8') > 100 ||
        mb_strlen($fornecedorCpfCnpj, 'UTF-8') > 18 ||
        mb_strlen($notaFiscal, 'UTF-8') > 50
    ) {
        return [
            'sucesso' => false,
            'mensagem' => 'Confira os dados do fornecedor e da nota fiscal.'
        ];
    }

    // Verifica os produtos recebidos.
    $produtos = $dados['produtos'] ?? null;

    if (!is_array($produtos) || count($produtos) === 0) {
        return [
            'sucesso' => false,
            'mensagem' => 'Adicione pelo menos um produto à compra.'
        ];
    }

    $itensValidados = [];

    foreach (array_values($produtos) as $indice => $item) {

        if (!is_array($item)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Dados inválidos em um dos produtos.'
            ];
        }

        $produtoId = filter_var(
            $item['id_produto'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $quantidade = $normalizarDecimal(
            $item['quantidade'] ?? null
        );

        $valorUnitario = $normalizarDecimal(
            $item['valor_unitario'] ?? null
        );

        if ($produtoId === false) {
            return [
                'sucesso' => false,
                'mensagem' => 'Selecione um produto válido no item ' . ($indice + 1) . '.'
            ];
        }

        if ($quantidade === null || $quantidade <= 0) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe uma quantidade válida no item ' . ($indice + 1) . '.'
            ];
        }

        if (
            $valorUnitario === null ||
            $valorUnitario <= 0 ||
            $valorUnitario > 99999999.99
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'Informe um valor unitário válido no item ' . ($indice + 1) . '.'
            ];
        }

        $valorTotal = round(
            $quantidade * $valorUnitario,
            2
        );

        if (
            !is_finite($valorTotal) ||
            $valorTotal <= 0 ||
            $valorTotal > 99999999.99
        ) {
            return [
                'sucesso' => false,
                'mensagem' => 'O valor total do item ' . ($indice + 1) . ' ultrapassa o limite permitido.'
            ];
        }

        $itensValidados[] = [
            'id_produto' => (int) $produtoId,
            'quantidade' => $quantidade,
            'valor_unitario' => $valorUnitario,
            'valor_total' => $valorTotal
        ];
    }

    // Identificador compartilhado por todos os itens da compra.
    $codigoCompra = bin2hex(random_bytes(16));

    $valorTotalCompra = 0;

    try {

        // Uma única transação para toda a aquisição.
        $this->conn->beginTransaction();

        // Consulta e bloqueia cada produto durante a operação.
        $stmtProduto = $this->conn->prepare("
            SELECT
                p.id,
                p.nome,
                p.estoque_atual,
                p.unidade_medida,
                c.nome AS categoria

            FROM produtos p

            LEFT JOIN categorias_estoque c
                ON c.id = p.id_categoria

            WHERE p.id = ?
              AND p.id_usuario = ?
              AND p.ativo = 1

            FOR UPDATE
        ");

        // Atualização do saldo.
        $stmtAtualizarEstoque = $this->conn->prepare("
            UPDATE produtos
            SET estoque_atual = ?
            WHERE id = ?
              AND id_usuario = ?
              AND ativo = 1
        ");

        // Registro da entrada no estoque.
        $stmtMovimentacao = $this->conn->prepare("
            INSERT INTO movimentacao_estoque (
                id_produto,
                id_usuario,
                tipo_movimentacao,
                quantidade,
                valor_unitario,
                observacoes
            ) VALUES (?, ?, 'entrada', ?, ?, ?)
        ");

        // Registro financeiro da compra.
        $stmtCusto = $this->conn->prepare("
            INSERT INTO custos (
                id_bovino,
                id_usuario,
                data_custo,
                tipo_custo,
                descricao,
                valor,
                nota_fiscal,
                tipo_registro,
                codigo_compra,
                id_produto,
                quantidade,
                valor_unitario,
                fornecedor_nome,
                fornecedor_cpf_cnpj,
                forma_pagamento
            ) VALUES (
                NULL, ?, ?, ?, ?, ?, ?, 'compra_produto',
                ?, ?, ?, ?, ?, ?, ?
            )
        ");

        foreach ($itensValidados as $item) {

            // Busca o produto e verifica se pertence ao usuário.
            $stmtProduto->execute([
                $item['id_produto'],
                $usuarioId
            ]);

            $produto = $stmtProduto->fetch(PDO::FETCH_ASSOC);

            if (!$produto) {
                throw new RuntimeException(
                    'Um dos produtos não existe, está inativo ou não pertence à sua conta.'
                );
            }

            $saldoAtual = (float) $produto['estoque_atual'];

            $novoSaldo = round(
                $saldoAtual + $item['quantidade'],
                2
            );

            if (
                !is_finite($novoSaldo) ||
                $novoSaldo > 99999999.99
            ) {
                throw new RuntimeException(
                    'O saldo do produto ' . $produto['nome'] . ' ultrapassaria o limite permitido.'
                );
            }

            // Atualiza o estoque.
            $stmtAtualizarEstoque->execute([
                $novoSaldo,
                $item['id_produto'],
                $usuarioId
            ]);

            if ($stmtAtualizarEstoque->rowCount() !== 1) {
                throw new RuntimeException(
                    'Não foi possível atualizar o estoque de ' . $produto['nome'] . '.'
                );
            }

            // Classifica o custo conforme a categoria do produto.
            $categoria = mb_strtolower(
                (string) ($produto['categoria'] ?? ''),
                'UTF-8'
            );

            if (
                strpos($categoria, 'alimenta') !== false ||
                strpos($categoria, 'raç') !== false ||
                strpos($categoria, 'raç') !== false ||
                strpos($categoria, 'sal mineral') !== false
            ) {
                $tipoCusto = 'alimentacao';

            } elseif (strpos($categoria, 'medic') !== false) {
                $tipoCusto = 'medicamento';

            } elseif (strpos($categoria, 'vacina') !== false) {
                $tipoCusto = 'vacina';

            } else {
                $tipoCusto = 'outro';
            }

            $descricao = 'Compra de produto: ' . $produto['nome'];

            // Registra o custo do produto.
            $stmtCusto->execute([
                $usuarioId,
                $dataCompra,
                $tipoCusto,
                $descricao,
                $item['valor_total'],
                $notaFiscal !== '' ? $notaFiscal : null,
                $codigoCompra,
                $item['id_produto'],
                $item['quantidade'],
                $item['valor_unitario'],
                $fornecedorNome !== '' ? $fornecedorNome : null,
                $fornecedorCpfCnpj !== '' ? $fornecedorCpfCnpj : null,
                $formaPagamento !== '' ? $formaPagamento : null
            ]);

            // Mantém o código da compra na observação da movimentação.
            $observacoes = 'Compra: ' . $codigoCompra;

            if ($fornecedorNome !== '') {
                $observacoes .= ' | Fornecedor: ' . $fornecedorNome;
            }

            if ($notaFiscal !== '') {
                $observacoes .= ' | Nota fiscal: ' . $notaFiscal;
            }

            // Registra a entrada no histórico do estoque.
            $stmtMovimentacao->execute([
                $item['id_produto'],
                $usuarioId,
                $item['quantidade'],
                $item['valor_unitario'],
                $observacoes
            ]);

            $valorTotalCompra += $item['valor_total'];
        }

        // Confirma todas as alterações juntas.
        $this->conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => count($itensValidados) .
                ' item(ns) comprado(s) e adicionado(s) ao estoque com sucesso.',
            'codigo_compra' => $codigoCompra,
            'quantidade_itens' => count($itensValidados),
            'valor_total' => round($valorTotalCompra, 2)
        ];

    } catch (Throwable $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        error_log(
            'Erro ao registrar compra de produtos: ' . $e->getMessage()
        );

        return [
            'sucesso' => false,
            'mensagem' => $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Não foi possível concluir a compra dos produtos. Nenhuma alteração foi mantida.'
        ];
    }
}





public function registrarVenda($usuarioId, array $dados)
{
    $tipo = (string) ($dados['tipo_venda'] ?? '');
    $dataVenda = (string) ($dados['data_venda'] ?? '');
    $comprador = trim((string) ($dados['comprador_nome'] ?? ''));
    $documento = trim((string) ($dados['comprador_cpf_cnpj'] ?? ''));
    $pagamento = (string) ($dados['forma_pagamento'] ?? '');
    $observacoes = trim((string) ($dados['observacoes'] ?? ''));

    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $dataVenda);

    if (!in_array($tipo, ['bovino', 'leite'], true) ||
        !$data ||
        $data->format('Y-m-d') !== $dataVenda ||
        $data > new DateTimeImmutable('today')) {

        return [
            'sucesso' => false,
            'mensagem' => 'Tipo ou data de venda inválidos.'
        ];
    }

    if ($comprador === '' ||
        mb_strlen($comprador) > 100 ||
        mb_strlen($documento) > 18 ||
        mb_strlen($observacoes) > 1000 ||
        ($documento !== '' && !\Src\Validator::validate($documento)) ||
        !in_array($pagamento, [
            'dinheiro', 'pix', 'boleto', 'cheque', 'transferencia'
        ], true)) {

        return [
            'sucesso' => false,
            'mensagem' => 'Confira o comprador, CPF/CNPJ e pagamento.'
        ];
    }

    $idBovino = null;
    $quantBoi = null;
    $quantLeite = null;
    $valorUnitario = null;
    $valorVenda = null;

    if ($tipo === 'bovino') {

        $idBovino = filter_var(
            $dados['id_bovino'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $valorVenda = filter_var(
            $dados['valor_venda'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (!$idBovino ||
            $valorVenda === false ||
            !is_finite((float) $valorVenda) ||
            $valorVenda <= 0 ||
            $valorVenda > 99999999.99) {

            return [
                'sucesso' => false,
                'mensagem' => 'Selecione o bovino e informe um valor válido.'
            ];
        }

        $valorUnitario = $valorVenda;
        $quantBoi = 1;

    } else {

        $quantLeite = filter_var(
            $dados['quant_leite'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $valorUnitario = filter_var(
            $dados['valor_unitario'] ?? null,
            FILTER_VALIDATE_FLOAT
        );

        if (!$quantLeite ||
            $valorUnitario === false ||
            !is_finite((float) $valorUnitario) ||
            $valorUnitario <= 0) {

            return [
                'sucesso' => false,
                'mensagem' => 'Informe litros inteiros e preço por litro válidos.'
            ];
        }

        $valorVenda = round($quantLeite * $valorUnitario, 2);

        if ($valorVenda <= 0 ||
            $valorVenda > 99999999.99 ||
            !is_finite($valorVenda)) {

            return [
                'sucesso' => false,
                'mensagem' => 'Valor total da venda inválido.'
            ];
        }
    }

    try {

        $this->conn->beginTransaction();

        // Impede processamento simultâneo de vendas do mesmo usuário.
        $trava = $this->conn->prepare(
            'SELECT id FROM usuario WHERE id = ? FOR UPDATE'
        );

        $trava->execute([(int) $usuarioId]);

        if (!$trava->fetchColumn()) {
            throw new DomainException('Usuário não encontrado.');
        }

        if ($tipo === 'bovino') {

            $stmt = $this->conn->prepare("
                SELECT id
                FROM bovinos
                WHERE id = ?
                  AND id_usuario = ?
                  AND estado = 'vivo'
                  AND ativo = 1
                FOR UPDATE
            ");

            $stmt->execute([$idBovino, (int) $usuarioId]);

            if (!$stmt->fetchColumn()) {
                throw new DomainException(
                    'Este bovino não está disponível para venda.'
                );
            }

            $stmt = $this->conn->prepare("
                UPDATE bovinos
                SET estado = 'vendido',
                    ativo = 0
                WHERE id = ?
                  AND id_usuario = ?
                  AND estado = 'vivo'
                  AND ativo = 1
            ");

            $stmt->execute([$idBovino, (int) $usuarioId]);

            if ($stmt->rowCount() !== 1) {
                throw new DomainException(
                    'Não foi possível atualizar o estado do bovino.'
                );
            }

        } else {

            // Disponibilidade estimada pelas ordenhas e vendas registradas.
            $stmt = $this->conn->prepare("
                SELECT
                    (
                        SELECT COALESCE(SUM(p.litros), 0)
                        FROM producao_leite p
                        INNER JOIN bovinos b ON b.id = p.id_bovino
                        WHERE b.id_usuario = ?
                          AND p.qualidade = 'normal'
                          AND p.data_coleta <= ?
                    )
                    -
                    (
                        SELECT COALESCE(SUM(v.quant_leite), 0)
                        FROM vendas v
                        WHERE v.id_usuario = ?
                          AND v.tipo_venda = 'leite'
                    )
            ");

            $stmt->execute([
                (int) $usuarioId,
                $dataVenda,
                (int) $usuarioId
            ]);

            $disponivel = (float) $stmt->fetchColumn();

            if ($quantLeite > $disponivel) {
                throw new DomainException(
                    'Leite disponível insuficiente para esta venda.'
                );
            }
        }

        $stmt = $this->conn->prepare("
            INSERT INTO vendas (
                tipo_venda,
                id_usuario,
                data_venda,
                id_bovino,
                quant_boi,
                quant_leite,
                valor_venda,
                valor_unitario,
                comprador_nome,
                comprador_cpf_cnpj,
                forma_pagamento,
                observacoes
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $tipo,
            (int) $usuarioId,
            $dataVenda,
            $tipo === 'bovino' ? (int) $idBovino : null,
            $quantBoi,
            $quantLeite,
            $valorVenda,
            $valorUnitario,
            $comprador,
            $documento !== '' ? $documento : null,
            $pagamento,
            $observacoes !== '' ? $observacoes : null
        ]);

        $this->conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => 'Venda registrada com sucesso.'
        ];

    } catch (Throwable $e) {

        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        if ($e instanceof DomainException) {
            return [
                'sucesso' => false,
                'mensagem' => $e->getMessage()
            ];
        }

        error_log('Erro ao registrar venda: ' . $e->getMessage());

        return [
            'sucesso' => false,
            'mensagem' => 'Não foi possível concluir a venda.'
        ];
    }
}





public function registrarVendaColetiva($usuarioId, array $dados)
{
    $tipo = (string) ($dados['tipo_venda'] ?? '');
    $data = (string) ($dados['data_venda'] ?? '');
    $comprador = trim((string) ($dados['comprador_nome'] ?? ''));
    $documento = trim((string) ($dados['comprador_cpf_cnpj'] ?? ''));
    $pagamento = (string) ($dados['forma_pagamento'] ?? '');

    $dataObjeto = DateTimeImmutable::createFromFormat('!Y-m-d', $data);

    if (
        !in_array($tipo, ['bovino', 'leite'], true) ||
        !$dataObjeto ||
        $dataObjeto->format('Y-m-d') !== $data ||
        $dataObjeto > new DateTimeImmutable('today')
    ) {
        return ['sucesso' => false, 'mensagem' => 'Tipo ou data inválidos.'];
    }

    if (
        $comprador === '' ||
        mb_strlen($comprador) > 100 ||
        mb_strlen($documento) > 18 ||
        ($documento !== '' && !\Src\Validator::validate($documento)) ||
        !in_array($pagamento, [
            'dinheiro', 'pix', 'boleto', 'cheque', 'transferencia'
        ], true)
    ) {
        return [
            'sucesso' => false,
            'mensagem' => 'Confira comprador, documento e pagamento.'
        ];
    }

    $itens = $tipo === 'bovino'
        ? ($dados['animais'] ?? null)
        : ($dados['origens'] ?? null);

    if (!is_array($itens) || !$itens || count($itens) > 1000) {
        return [
            'sucesso' => false,
            'mensagem' => 'Selecione entre 1 e 1000 itens.'
        ];
    }

    // Converte valores monetários em centavos.
    $centavos = static function ($valor) {
        if (!is_scalar($valor)) {
            return null;
        }

        $texto = str_replace(',', '.', trim((string) $valor));

        if (!preg_match(
            '/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D',
            $texto
        )) {
            return null;
        }

        [$inteiro, $decimal] = array_pad(explode('.', $texto, 2), 2, '');

        $resultado = ((int) $inteiro * 100) +
            (int) str_pad($decimal, 2, '0');

        return $resultado > 0 ? $resultado : null;
    };

    $validados = [];

    foreach ($itens as $item) {
        if (!is_array($item)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Item de venda inválido.'
            ];
        }

        $campoId = $tipo === 'bovino' ? 'id_bovino' : 'id_produto';
        $campoPreco = $tipo === 'bovino' ? 'valor_venda' : 'valor_unitario';

        $id = filter_var(
            $item[$campoId] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $preco = $centavos($item[$campoPreco] ?? null);

        $litros = $tipo === 'leite'
            ? filter_var(
                $item['litros'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            )
            : 1;

        if (!$id || $preco === null || !$litros || isset($validados[$id])) {
            return [
                'sucesso' => false,
                'mensagem' => 'Há itens repetidos ou valores inválidos.'
            ];
        }

        $subtotal = $litros * $preco;

        if ($subtotal > 9999999999) {
            return [
                'sucesso' => false,
                'mensagem' => 'O valor de um item excede o limite permitido.'
            ];
        }

        $validados[$id] = [
            'id' => (int) $id,
            'litros' => (int) $litros,
            'preco' => $preco,
            'subtotal' => $subtotal
        ];
    }

    ksort($validados, SORT_NUMERIC);

    $moeda = static fn(int $v): string =>
        sprintf('%d.%02d', intdiv($v, 100), $v % 100);

    // Mesmo código para todos os itens da operação.
    $codigoVenda = bin2hex(random_bytes(16));

    try {
        $this->conn->beginTransaction();

        $bloquearUsuario = $this->conn->prepare(
            'SELECT id FROM usuario WHERE id = ? FOR UPDATE'
        );

        $bloquearUsuario->execute([(int) $usuarioId]);

        if (!$bloquearUsuario->fetchColumn()) {
            throw new DomainException('Usuário inválido.');
        }

        $buscarBovino = $this->conn->prepare("
            SELECT id FROM bovinos
            WHERE id = ? AND id_usuario = ?
              AND estado = 'vivo' AND ativo = 1
            FOR UPDATE
        ");

        $venderBovino = $this->conn->prepare("
            UPDATE bovinos
            SET estado = 'vendido', ativo = 0
            WHERE id = ? AND id_usuario = ?
              AND estado = 'vivo' AND ativo = 1
        ");

        $buscarLeite = $this->conn->prepare("
            SELECT p.estoque_atual
            FROM produtos p
            JOIN categorias_estoque c ON c.id = p.id_categoria
            WHERE p.id = ?
              AND p.id_usuario = ?
              AND p.ativo = 1
              AND p.unidade_medida = 'litros'
              AND LOWER(c.nome) = 'leite'
            FOR UPDATE
        ");

        $retirarLeite = $this->conn->prepare("
            UPDATE produtos
            SET estoque_atual = estoque_atual - ?
            WHERE id = ? AND id_usuario = ?
              AND ativo = 1 AND estoque_atual >= ?
        ");

        $movimentar = $this->conn->prepare("
            INSERT INTO movimentacao_estoque (
                id_produto, id_usuario, tipo_movimentacao,
                quantidade, valor_unitario, observacoes
            )
            VALUES (?, ?, 'saida', ?, ?, ?)
        ");

        $registrar = $this->conn->prepare("
            INSERT INTO vendas (
                tipo_venda, id_usuario, data_venda,
                id_bovino, quant_boi, id_produto,
                quant_leite, quantidade_produto,
                valor_venda, valor_unitario,
                comprador_nome, comprador_cpf_cnpj,
                forma_pagamento, codigo_venda
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        foreach ($validados as $item) {
            $id = $item['id'];

            if ($tipo === 'bovino') {
                $buscarBovino->execute([$id, $usuarioId]);

                if (!$buscarBovino->fetchColumn()) {
                    throw new DomainException(
                        "Bovino {$id} indisponível."
                    );
                }

                $venderBovino->execute([$id, $usuarioId]);

                if ($venderBovino->rowCount() !== 1) {
                    throw new DomainException(
                        'Não foi possível atualizar um bovino.'
                    );
                }
            } else {
                $buscarLeite->execute([$id, $usuarioId]);
                $saldo = $buscarLeite->fetchColumn();

                if ($saldo === false || (float) $saldo < $item['litros']) {
                    throw new DomainException(
                        "Saldo insuficiente no produto {$id}."
                    );
                }

                $retirarLeite->execute([
                    $item['litros'],
                    $id,
                    $usuarioId,
                    $item['litros']
                ]);

                if ($retirarLeite->rowCount() !== 1) {
                    throw new DomainException(
                        'Não foi possível retirar leite do estoque.'
                    );
                }

                $movimentar->execute([
                    $id,
                    $usuarioId,
                    $item['litros'],
                    $moeda($item['preco']),
                    'Venda: ' . $codigoVenda
                ]);
            }

            $registrar->execute([
                $tipo,
                $usuarioId,
                $data,
                $tipo === 'bovino' ? $id : null,
                $tipo === 'bovino' ? 1 : null,
                $tipo === 'leite' ? $id : null,
                $tipo === 'leite' ? $item['litros'] : null,
                $tipo === 'leite' ? $item['litros'] : null,
                $moeda($item['subtotal']),
                $moeda($item['preco']),
                $comprador,
                $documento !== '' ? $documento : null,
                $pagamento,
                $codigoVenda
            ]);
        }

        $this->conn->commit();

        return [
            'sucesso' => true,
            'mensagem' => count($validados) .
                ' itens vendidos com sucesso.'
        ];

    } catch (Throwable $e) {
        if ($this->conn->inTransaction()) {
            $this->conn->rollBack();
        }

        if ($e instanceof DomainException) {
            return [
                'sucesso' => false,
                'mensagem' => $e->getMessage()
            ];
        }

        error_log('Erro na venda coletiva: ' . $e->getMessage());

        return [
            'sucesso' => false,
            'mensagem' => 'Falha ao registrar venda coletiva.'
        ];
    }
}

    
}