<?php

require_once __DIR__ . '/../controller/config.php';
require_once __DIR__ . '/../model/Bovinos.php';
require_once __DIR__ . '/../model/Financeiro.php';
require_once __DIR__ . '/../model/Estoque.php';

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

$usuarioId = (int) get_current_user_id();

// Busca os dados do usuário.
$stmt = $conn->prepare("
     SELECT nome, email, cpf, telefone, foto
    FROM usuario
    WHERE id = ?
");

$stmt->execute([$usuarioId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: ' . BASE_URL . '/view/login.php');
    exit;
}

// Define a função do usuário.

// Reaproveita o Model de Bovinos.
$bovinos = new bovinos($conn);

// Lotes pertencentes ao usuário.
$lotesUsuario = $bovinos->lotesDoUsuario($usuarioId);

// Animais disponíveis para selecionar como pai ou mãe.
$bovinosDisponiveis = $bovinos->cadBovinos($usuarioId);

// Busca os produtos ativos cadastrados no Estoque.
$estoqueModel = new Estoque($conn);

$produtosDisponiveis = $estoqueModel->listarProdutos(
    $usuarioId,
    null,
    '',
    'todos'
);

// Escape de saída HTML.
$esc = static function ($valor) {
    return htmlspecialchars(
        (string) ($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};


// Filtros do histórico financeiro.
$tipoFiltro = $_GET['tipo'] ?? 'todos';

if (
    !is_string($tipoFiltro) ||
    !in_array($tipoFiltro, ['todos', 'compras', 'vendas', 'despesas'], true)
) {
    $tipoFiltro = 'todos';
}

$pesquisaFinanceiro = isset($_GET['pesquisa']) &&
    is_string($_GET['pesquisa'])
    ? trim($_GET['pesquisa'])
    : '';

$dataInicio = isset($_GET['data_inicio']) &&
    is_string($_GET['data_inicio'])
    ? $_GET['data_inicio']
    : '';

$dataFim = isset($_GET['data_fim']) &&
    is_string($_GET['data_fim'])
    ? $_GET['data_fim']
    : '';

$financeiro = new Financeiro($conn);

$lancamentosFinanceiros = $financeiro->listarLancamentos(
    $usuarioId,
    $tipoFiltro,
    $pesquisaFinanceiro,
    $dataInicio,
    $dataFim
);

$resumoFinanceiro = $financeiro->obterResumo(
    $usuarioId,
    $dataInicio,
    $dataFim
);

// Agrupa os lançamentos por data.
$lancamentosPorDia = [];

foreach ($lancamentosFinanceiros as $lancamento) {
    $dia = $lancamento['data'];

    $lancamentosPorDia[$dia][] = $lancamento;
}

$formatarMoeda = static function ($valor) {
    return number_format((float) $valor, 2, ',', '.');
};

?>






<?php
require_once __DIR__ . '/../controller/includes/perfil_foto.php';
$fotoPerfilUrl = minusFotoPerfilUrl($user['foto'] ?? null);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Minus - Financeiro</title>

    <link
        rel="stylesheet"
        href="<?php echo BASE_URL; ?>/public/css/cssPadrao.css">
    <script src="<?php echo BASE_URL; ?>/./public/js/scripts.js"></script>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/public/css/cssFinanceiro.css">

</head>



<div id="modalDetalhesFinanceiro" class="modal-overlay">

    <div class="modal-container modal-financeiro-detalhes">

        <div class="modal-header">

            <div>
                <h3 id="tituloDetalhesFinanceiro">
                    Detalhes do lançamento
                </h3>
            </div>

            <button
                type="button"
                class="modal-close"
                data-fechar-modal>
                &times;
            </button>

        </div>

        <div
            class="modal-body"
            id="conteudoDetalhesFinanceiro">
        </div>

    </div>

</div>




<div id="modalCompraBovinos" class="modal-overlay">

    <div class="modal-container modal-financeiro-formulario">

        <div class="modal-header">

            <div>
                <h3>Registrar compra de bovinos</h3>
            </div>

            <button
                type="button"
                class="modal-close"
                data-fechar-modal>
                &times;
            </button>

        </div>

        <div class="modal-body">

            <section class="financeiro-formulario">

                <div class="financeiro-formulario-cabecalho">

                    <div>
                        <h3>Compra de bovinos</h3>

                    </div>

                </div>

                <?php if (empty($lotesUsuario)): ?>

                    <div class="financeiro-aviso">
                        Você ainda não possui lotes cadastrados.
                        Cadastre um lote na página Rebanho antes de registrar a compra.
                    </div>

                <?php else: ?>

                    <form
                        id="formCompraBovinos"
                        action="<?php echo BASE_URL; ?>/controller/financeiro.php"
                        method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo $esc(generateCsrfToken()); ?>">

                        <input
                            type="hidden"
                            name="acao"
                            value="registrar_compra_bovinos">

                        <!-- DADOS GERAIS DA COMPRA -->

                        <div class="financeiro-grupo">

                            <h4>Dados gerais da compra</h4>

                            <div class="financeiro-grid">

                                <div class="financeiro-campo">

                                    <label for="dataCompra">
                                        Data da compra *
                                    </label>

                                    <input
                                        type="date"
                                        id="dataCompra"
                                        name="data_compra"
                                        value="<?php echo date('Y-m-d'); ?>"
                                        max="<?php echo date('Y-m-d'); ?>"
                                        required>

                                </div>

                                <div class="financeiro-campo">

                                    <label for="idLoteCompra">
                                        Lote de destino *
                                    </label>

                                    <select
                                        id="idLoteCompra"
                                        name="id_lote"
                                        required>

                                        <option value="">
                                            Selecione o lote
                                        </option>

                                        <?php foreach ($lotesUsuario as $lote): ?>

                                            <option value="<?php echo (int) $lote['id']; ?>">
                                                <?php echo $esc($lote['nome']); ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                </div>

                                <div class="financeiro-campo">

                                    <label for="fornecedorNome">
                                        Nome do fornecedor
                                    </label>

                                    <input
                                        type="text"
                                        id="fornecedorNome"
                                        name="fornecedor_nome"
                                        maxlength="100"
                                        placeholder="Nome do vendedor ou fornecedor">

                                </div>

                                <div class="financeiro-campo">

                                    <label for="fornecedorCpf">
                                        CPF/CNPJ do fornecedor
                                    </label>

                                    <input
                                        type="text"
                                        id="fornecedorCpf"
                                        name="fornecedor_cpf_cnpj"
                                        maxlength="18"
                                        placeholder="Documento do fornecedor">

                                </div>

                                <div class="financeiro-campo">

                                    <label for="notaFiscal">
                                        Nota fiscal
                                    </label>

                                    <input
                                        type="text"
                                        id="notaFiscal"
                                        name="nota_fiscal"
                                        maxlength="50"
                                        placeholder="Número da nota fiscal">

                                </div>

                                <div class="financeiro-campo">

                                    <label for="formaPagamento">
                                        Forma de pagamento
                                    </label>

                                    <select
                                        id="formaPagamento"
                                        name="forma_pagamento">

                                        <option value="">
                                            Não informado
                                        </option>

                                        <option value="dinheiro">
                                            Dinheiro
                                        </option>

                                        <option value="pix">
                                            Pix
                                        </option>

                                        <option value="boleto">
                                            Boleto
                                        </option>

                                        <option value="cheque">
                                            Cheque
                                        </option>

                                        <option value="transferencia">
                                            Transferência
                                        </option>

                                    </select>

                                </div>

                            </div>

                        </div>

                        <!-- ANIMAIS DA COMPRA -->

                        <div class="financeiro-grupo">

                            <div class="financeiro-itens-cabecalho">

                                <div>
                                    <h4>Animais adquiridos</h4>
                                </div>

                                <button
                                    type="button"
                                    id="adicionarAnimal"
                                    class="financeiro-botao-adicionar">

                                    + Adicionar animal

                                </button>

                            </div>

                            <div
                                id="listaAnimaisCompra"
                                class="financeiro-lista-animais">
                            </div>

                            <template id="modeloAnimalCompra">

                                <div class="financeiro-animal-card">

                                    <div class="financeiro-animal-cabecalho">

                                        <h5>
                                            Animal <span data-numero-animal></span>
                                        </h5>

                                        <button
                                            type="button"
                                            class="financeiro-remover-animal"
                                            data-remover-animal>

                                            Remover

                                        </button>

                                    </div>

                                    <div class="financeiro-grid">

                                        <div class="financeiro-campo">

                                            <label>
                                                Brinco *
                                            </label>

                                            <input
                                                type="text"
                                                name="animais[__INDEX__][brinco]"
                                                maxlength="100"
                                                required>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Nome
                                            </label>

                                            <input
                                                type="text"
                                                name="animais[__INDEX__][nome]"
                                                maxlength="100">

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Raça *
                                            </label>

                                            <input
                                                type="text"
                                                name="animais[__INDEX__][raca]"
                                                maxlength="100"
                                                required>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Sexo *
                                            </label>

                                            <select
                                                name="animais[__INDEX__][sexo]"
                                                data-sexo-animal
                                                required>

                                                <option value="">
                                                    Selecione
                                                </option>

                                                <option value="masculino">
                                                    Masculino
                                                </option>

                                                <option value="feminino">
                                                    Feminino
                                                </option>

                                            </select>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Fase *
                                            </label>

                                            <select
                                                name="animais[__INDEX__][fase]"
                                                required>

                                                <option value="">
                                                    Selecione
                                                </option>

                                                <option value="recem-nascido">
                                                    Recém-nascido
                                                </option>

                                                <option value="desmame">
                                                    Desmame
                                                </option>

                                                <option value="recria">
                                                    Recria
                                                </option>

                                                <option value="terminacao">
                                                    Terminação
                                                </option>

                                                <option value="adulto">
                                                    Adulto
                                                </option>

                                            </select>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Data de nascimento *
                                            </label>

                                            <input
                                                type="date"
                                                name="animais[__INDEX__][data_nasc]"
                                                max="<?php echo date('Y-m-d'); ?>"
                                                required>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Local de nascimento
                                            </label>

                                            <input
                                                type="text"
                                                name="animais[__INDEX__][local_nascimento]"
                                                maxlength="100">

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Pai
                                            </label>

                                            <select name="animais[__INDEX__][id_pai]">

                                                <option value="">
                                                    Não informado
                                                </option>

                                                <?php foreach ($bovinosDisponiveis as $animalExistente): ?>

                                                    <?php if (($animalExistente['sexo'] ?? '') === 'masculino'): ?>

                                                        <option value="<?php echo (int) $animalExistente['id']; ?>">

                                                            <?php
                                                            echo $esc(
                                                                $animalExistente['brinco'] .
                                                                    (!empty($animalExistente['nome'])
                                                                        ? ' - ' . $animalExistente['nome']
                                                                        : '')
                                                            );
                                                            ?>

                                                        </option>

                                                    <?php endif; ?>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Mãe
                                            </label>

                                            <select name="animais[__INDEX__][id_mae]">

                                                <option value="">
                                                    Não informado
                                                </option>

                                                <?php foreach ($bovinosDisponiveis as $animalExistente): ?>

                                                    <?php if (($animalExistente['sexo'] ?? '') === 'feminino'): ?>

                                                        <option value="<?php echo (int) $animalExistente['id']; ?>">

                                                            <?php
                                                            echo $esc(
                                                                $animalExistente['brinco'] .
                                                                    (!empty($animalExistente['nome'])
                                                                        ? ' - ' . $animalExistente['nome']
                                                                        : '')
                                                            );
                                                            ?>

                                                        </option>

                                                    <?php endif; ?>

                                                <?php endforeach; ?>

                                            </select>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Função
                                            </label>

                                            <select name="animais[__INDEX__][funcao]">

                                                <option value="">
                                                    Não definida
                                                </option>

                                                <option value="corte">
                                                    Corte
                                                </option>

                                                <option value="reprodutor">
                                                    Reprodutor
                                                </option>

                                                <option value="leiteira">
                                                    Leiteira
                                                </option>

                                            </select>

                                        </div>

                                        <div
                                            class="financeiro-campo financeiro-campo-femea"
                                            data-campo-femea
                                            hidden>

                                            <label>
                                                Situação reprodutiva
                                            </label>

                                            <select name="animais[__INDEX__][status_reprodutivo]">

                                                <option value="vazia">
                                                    Vazia
                                                </option>

                                                <option value="prenha">
                                                    Prenha
                                                </option>

                                            </select>

                                        </div>

                                        <div
                                            class="financeiro-campo financeiro-campo-femea"
                                            data-campo-femea
                                            hidden>

                                            <label>
                                                Situação de ordenha
                                            </label>

                                            <select name="animais[__INDEX__][status_lactacao]">

                                                <option value="nao_lactante">
                                                    Não lactante
                                                </option>

                                                <option value="lactando">
                                                    Em lactação
                                                </option>

                                                <option value="seca">
                                                    Seca
                                                </option>

                                            </select>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Fertilidade (%)
                                            </label>

                                            <input
                                                type="number"
                                                name="animais[__INDEX__][fertilidade]"
                                                min="0"
                                                max="100"
                                                step="0.01"
                                                value="0">

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                Valor de compra (R$) *
                                            </label>

                                            <input
                                                type="number"
                                                name="animais[__INDEX__][valor_compra]"
                                                min="0.01"
                                                step="0.01"
                                                placeholder="0,00"
                                                required>

                                        </div>

                                    </div>

                                </div>

                            </template>

                            <div class="financeiro-total">

                                <span>Quantidade de animais:</span>

                                <strong id="quantidadeAnimais">
                                    0
                                </strong>

                                <span>Valor total da compra:</span>

                                <strong id="valorTotalCompra">
                                    R$ 0,00
                                </strong>

                            </div>

                        </div>

                        <!-- BOTÕES -->

                        <div class="financeiro-acoes">

                            <button
                                type="reset"
                                class="financeiro-botao-cancelar">

                                Limpar formulário

                            </button>

                            <button
                                type="submit"
                                class="financeiro-botao-salvar">

                                Registrar compra

                            </button>

                        </div>

                    </form>

                <?php endif; ?>

            </section>

        </div>

    </div>

</div>



<body>

    <aside class="NavBarLateral">

        <div>

            <div class="logo">
                <img
                    src="/MinusTCC/public/img/MinusHorizontal.png"
                    alt="Minus - Agronegócio e Pecuária">
            </div>


            <ul class="NavBarLateral-menu">
                <li><a href="<?php echo BASE_URL; ?>/index.php">Início</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/reproducao.php">Reprodução</a></li>
                <li class="active"><a href="<?php echo BASE_URL; ?>/view/financeiro.php">Financeiro</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/relatorios.php">Relatórios</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/vacinacao.php">Vacinação</a></li>
                <li><a href="<?php echo BASE_URL; ?>/./controller/logout.php" style="color: #ffcccc;">Sair</a></li>
            </ul>

        </div>

    </aside>

    <div class="main-content">

        <header class="header">
            <div
                class="user-profile"
                onclick="abrirModalPerfil()"
                style="cursor: pointer;">
                <div class="user-avatar">
                    <?php if ($fotoPerfilUrl !== ''): ?>
                        <img class="foto-perfil-navbar"
                            src="<?php echo htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8'); ?>"
                            alt="Foto de perfil">
                    <?php else: ?>
                        <span class="avatar-sem-foto"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                </div>
                <div class="user-info">
                    <div class="user-name">
                        <?php echo $esc($user['nome']); ?>
                    </div>

                </div>
            </div>
        </header>

        <main class="financeiro-conteudo">

            <?php echo get_flash_message(); ?>

            <!-- INDICADORES -->

            <section class="financeiro-resumo">

                <div class="financeiro-indicador">
                    <span>Receitas</span>

                    <strong class="financeiro-receita">
                        R$ <?php echo $formatarMoeda($resumoFinanceiro['receitas']); ?>
                    </strong>
                </div>

                <div class="financeiro-indicador">
                    <span>Despesas</span>

                    <strong class="financeiro-despesa">
                        R$ <?php echo $formatarMoeda($resumoFinanceiro['despesas']); ?>
                    </strong>
                </div>

                <div class="financeiro-indicador">
                    <span>Saldo</span>

                    <strong>
                        R$ <?php echo $formatarMoeda($resumoFinanceiro['saldo']); ?>
                    </strong>
                </div>

            </section>

            <!-- HISTÓRICO -->

            <section class="financeiro-painel">

                <div class="financeiro-painel-cabecalho">

                    <div>
                        <h2>Financeiro</h2>

                        <p>
                            Consulte suas compras, vendas e despesas.
                        </p>
                    </div>

                    <div>
                        <button
                            type="button"
                            class="financeiro-botao-adicionar"
                            data-abrir-modal="modalTipoCompra">

                            + Nova compra

                        </button>

                        <button
                            type="button"
                            class="financeiro-botao-adicionar"
                            data-abrir-modal="modalTipoVenda">

                            + Adicionar venda

                        </button>
                    </div>

                </div>

                <!-- FILTROS -->

                <form method="GET" class="financeiro-filtros  ">

                    <input
                        type="search"
                        name="pesquisa"
                        placeholder="Pesquisar lançamento..."
                        value="<?php echo $esc($pesquisaFinanceiro); ?>">

                    <select name="tipo">

                        <option value="todos"
                            <?php echo $tipoFiltro === 'todos' ? 'selected' : ''; ?>>
                            Todos os lançamentos
                        </option>

                        <option value="compras"
                            <?php echo $tipoFiltro === 'compras' ? 'selected' : ''; ?>>
                            Compras
                        </option>

                        <option value="vendas"
                            <?php echo $tipoFiltro === 'vendas' ? 'selected' : ''; ?>>
                            Vendas
                        </option>

                        <option value="despesas"
                            <?php echo $tipoFiltro === 'despesas' ? 'selected' : ''; ?>>
                            Despesas
                        </option>

                    </select>

                    <input
                        type="date"
                        name="data_inicio"
                        value="<?php echo $esc($dataInicio); ?>">

                    <input
                        type="date"
                        name="data_fim"
                        value="<?php echo $esc($dataFim); ?>">

                    <button type="submit" class="financeiro-botao-filtrar">
                        Filtrar
                    </button>

                    <a
                        href="<?php echo BASE_URL; ?>/view/financeiro.php"
                        class="financeiro-limpar-filtros">
                        Limpar
                    </a>

                </form>

                <div class="financeiro-listagem-cabecalho">

                    <div>
                        <h3>Histórico de lançamentos</h3>

                        <p>
                            <?php echo count($lancamentosFinanceiros); ?>
                            lançamento(s) encontrado(s)
                        </p>
                    </div>

                </div>

                <!-- LANÇAMENTOS AGRUPADOS POR DIA -->

                <div class="financeiro-historico-dias" style="max-height: 5 50px; overflow-y: auto; overflow-x: hidden;">

                    <?php if (empty($lancamentosPorDia)): ?>

                        <div class="financeiro-sem-resultados">
                            Nenhum lançamento encontrado para os filtros selecionados.
                        </div>

                    <?php else: ?>

                        <?php foreach ($lancamentosPorDia as $dia => $lancamentosDoDia): ?>

                            <section class="financeiro-dia">

                                <header class="financeiro-dia-cabecalho">

                                    <h4>
                                        <?php echo date('d/m/Y', strtotime($dia)); ?>
                                    </h4>

                                    <span>
                                        <?php echo count($lancamentosDoDia); ?>
                                        lançamento(s)
                                    </span>

                                </header>

                                <div class="financeiro-dia-lista">

                                    <?php foreach ($lancamentosDoDia as $lancamento): ?>

                                        <?php
                                        $rotulos = [
                                            'compra_bovino' => 'Compra de bovinos',
                                            'compra_produto' => 'Compra de produtos',
                                            'venda_bovino' => 'Venda de bovino',
                                            'venda_leite' => 'Venda de leite',
                                            'despesa' => 'Despesa'
                                        ];

                                        $tipoLancamento = $lancamento['tipo'];

                                        $rotulo = $rotulos[$tipoLancamento] ?? 'Lançamento';

                                        $classeLancamento = $lancamento['natureza'] === 'entrada'
                                            ? 'financeiro-item-entrada'
                                            : 'financeiro-item-saida';

                                        $sinal = $lancamento['natureza'] === 'entrada'
                                            ? '+'
                                            : '−';

                                        if ($tipoLancamento === 'compra_bovino') {
                                            $complemento = $lancamento['quantidade_itens'] .
                                                ' bovino(s)';

                                            if (!empty($lancamento['fornecedor'])) {
                                                $complemento .= ' · ' . $lancamento['fornecedor'];
                                            }
                                        } elseif ($tipoLancamento === 'compra_produto') {
                                            $complemento = $lancamento['quantidade_itens'] .
                                                ' unidade(s) adquirida(s)';
                                        } elseif ($tipoLancamento === 'venda_leite') {
                                            $complemento = ($lancamento['detalhes']['quant_leite'] ?? 0) .
                                                ' litros vendidos';
                                        } elseif ($tipoLancamento === 'venda_bovino') {
                                            $complemento = $lancamento['detalhes']['comprador_nome']
                                                ?? 'Venda de animal';
                                        } else {
                                            $complemento = $lancamento['detalhes']['categoria']
                                                ?? 'Despesa registrada';
                                        }

                                        $jsonDetalhes = json_encode(
                                            $lancamento,
                                            JSON_UNESCAPED_UNICODE |
                                                JSON_HEX_TAG |
                                                JSON_HEX_APOS |
                                                JSON_HEX_QUOT |
                                                JSON_HEX_AMP
                                        );
                                        ?>

                                        <button
                                            type="button"
                                            class="financeiro-lancamento-item"
                                            data-detalhes-financeiro="<?php echo $esc($jsonDetalhes); ?>">

                                            <div class="financeiro-lancamento-informacoes">

                                                <span class="financeiro-lancamento-tipo">
                                                    <?php echo $esc($rotulo); ?>
                                                </span>

                                                <strong>
                                                    <?php echo $esc($lancamento['descricao']); ?>
                                                </strong>

                                                <span class="financeiro-lancamento-complemento">
                                                    <?php echo $esc($complemento); ?>
                                                </span>

                                            </div>

                                            <strong class="financeiro-lancamento-valor <?php echo $classeLancamento; ?>">
                                                <?php echo $sinal; ?>
                                                R$ <?php echo $formatarMoeda($lancamento['valor']); ?>
                                            </strong>

                                            <span class="financeiro-lancamento-seta">
                                                &#8250;
                                            </span>

                                        </button>

                                    <?php endforeach; ?>

                                </div>

                            </section>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

            </section>

        </main>

    </div>

    <script src="<?php echo BASE_URL; ?>/public/js/financeiro.js?v=4"></script>






    <div id="modalVendaLeite" class="modal-overlay">
        <div class="modal-container modal-financeiro-formulario">

            <div class="modal-header">
                <h3>Registrar venda de leite</h3>

                <button type="button"
                    class="modal-close"
                    data-fechar-modal>&times;</button>
            </div>

            <div class="modal-body">

                <form action="<?php echo BASE_URL; ?>/controller/financeiro.php"
                    method="POST">

                    <input type="hidden"
                        name="csrf_token"
                        value="<?php echo $esc(generateCsrfToken()); ?>">

                    <input type="hidden" name="acao" value="registrar_venda">
                    <input type="hidden" name="tipo_venda" value="leite">

                    <div class="financeiro-grupo">
                        <h4>Dados da venda</h4>

                        <div class="financeiro-grid">

                            <div class="financeiro-campo">
                                <label>Data da venda *</label>
                                <input type="date"
                                    name="data_venda"
                                    value="<?php echo date('Y-m-d'); ?>"
                                    max="<?php echo date('Y-m-d'); ?>"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>Quantidade de leite (L) *</label>
                                <input type="number"
                                    name="quant_leite"
                                    min="1"
                                    step="1"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>Preço por litro (R$) *</label>
                                <input type="number"
                                    name="valor_unitario"
                                    min="0.01"
                                    step="0.01"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>Nome do comprador *</label>
                                <input type="text"
                                    name="comprador_nome"
                                    maxlength="100"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>CPF/CNPJ do comprador</label>
                                <input type="text"
                                    name="comprador_cpf_cnpj"
                                    maxlength="18">
                            </div>

                            <div class="financeiro-campo">
                                <label>Forma de pagamento *</label>
                                <select name="forma_pagamento" required>
                                    <option value="">Selecione</option>
                                    <option value="dinheiro">Dinheiro</option>
                                    <option value="pix">Pix</option>
                                    <option value="boleto">Boleto</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="transferencia">Transferência</option>
                                </select>
                            </div>

                        </div>
                    </div>

                    <div class="financeiro-acoes">
                        <button type="button"
                            class="financeiro-botao-cancelar"
                            data-fechar-modal>
                            Cancelar
                        </button>

                        <button type="submit"
                            class="financeiro-botao-salvar">
                            Registrar venda
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>



    <div id="modalTipoCompra" class="modal-overlay">

        <div class="modal-container modal-financeiro-escolha">

            <div class="modal-header">
                <div>
                    <h3>Nova compra</h3>
                    <p>O que você está comprando?</p>
                </div>

                <button type="button" class="modal-close" data-fechar-modal>
                    &times;
                </button>
            </div>

            <div class="modal-body">

                <button
                    type="button"
                    class="financeiro-opcao-compra"
                    data-abrir-modal="modalCompraBovinos">

                    <span class="financeiro-opcao-icone">
                        <i class="fa-solid fa-cow"></i>
                    </span>

                    <strong>Comprar bovinos</strong>

                    <span>
                        Cadastre um ou vários animais na mesma compra.
                    </span>

                </button>

                <button
                    type="button"
                    class="financeiro-opcao-compra"
                    data-abrir-modal="modalCompraProdutos">

                    <span class="financeiro-opcao-icone">
                        <i class="fa-solid fa-box-open"></i>
                    </span>

                    <strong>Comprar produtos</strong>

                    <span>
                        Adquira ração, sal mineral, medicamentos e outros produtos.
                    </span>

                </button>

            </div>

        </div>

    </div>




    <div id="modalTipoVenda" class="modal-overlay">

        <div class="modal-container modal-financeiro-escolha">

            <div class="modal-header">

                <div>
                    <h3>Adicionar venda</h3>
                    <p>O que você deseja vender?</p>
                </div>

                <button
                    type="button"
                    class="modal-close"
                    data-fechar-modal>
                    &times;
                </button>

            </div>

            <div class="modal-body">

                <button
                    type="button"
                    class="financeiro-opcao-compra"
                    data-abrir-modal="modalVendaBovinos">

                    <span class="financeiro-opcao-icone">
                        <i class="fa-solid fa-cow"></i>
                    </span>

                    <strong>Vender bovinos</strong>

                    <span>
                        Selecione um ou vários animais
                        para registrar uma venda coletiva.
                    </span>

                </button>

                <button
                    type="button"
                    class="financeiro-opcao-compra"
                    data-abrir-modal="modalVendaLeiteColetiva">

                    <span class="financeiro-opcao-icone">
                        <i class="fa-solid fa-glass-water"></i>
                    </span>

                    <strong>Vender leite</strong>

                    <span>
                        Selecione um ou vários tonéis
                        e informe as quantidades vendidas.
                    </span>

                </button>

            </div>

        </div>

    </div>




    <div id="modalVendaBovino" class="modal-overlay">
        <div class="modal-container modal-financeiro-formulario">

            <div class="modal-header">
                <h3>Registrar venda de bovino</h3>

                <button type="button"
                    class="modal-close"
                    data-fechar-modal>&times;</button>
            </div>

            <div class="modal-body">

                <form action="<?php echo BASE_URL; ?>/controller/financeiro.php"
                    method="POST">

                    <input type="hidden"
                        name="csrf_token"
                        value="<?php echo $esc(generateCsrfToken()); ?>">

                    <input type="hidden" name="acao" value="registrar_venda">
                    <input type="hidden" name="tipo_venda" value="bovino">

                    <div class="financeiro-grupo">
                        <h4>Dados da venda</h4>

                        <div class="financeiro-grid">

                            <div class="financeiro-campo">
                                <label>Animal *</label>

                                <select name="id_bovino" required>
                                    <option value="">Selecione o bovino</option>

                                    <?php foreach ($bovinosDisponiveis as $animal): ?>
                                        <option value="<?php echo (int) $animal['id']; ?>">
                                            <?php echo $esc($animal['brinco']); ?>
                                            -
                                            <?php echo $esc($animal['nome'] ?? 'Sem nome'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="financeiro-campo">
                                <label>Data da venda *</label>
                                <input type="date"
                                    name="data_venda"
                                    value="<?php echo date('Y-m-d'); ?>"
                                    max="<?php echo date('Y-m-d'); ?>"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>Valor da venda (R$) *</label>
                                <input type="number"
                                    name="valor_venda"
                                    min="0.01"
                                    step="0.01"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>Nome do comprador *</label>
                                <input type="text"
                                    name="comprador_nome"
                                    maxlength="100"
                                    required>
                            </div>

                            <div class="financeiro-campo">
                                <label>CPF/CNPJ do comprador</label>
                                <input type="text"
                                    name="comprador_cpf_cnpj"
                                    maxlength="18">
                            </div>

                            <div class="financeiro-campo">
                                <label>Forma de pagamento *</label>
                                <select name="forma_pagamento" required>
                                    <option value="">Selecione</option>
                                    <option value="dinheiro">Dinheiro</option>
                                    <option value="pix">Pix</option>
                                    <option value="boleto">Boleto</option>
                                    <option value="cheque">Cheque</option>
                                    <option value="transferencia">Transferência</option>
                                </select>
                            </div>

                        </div>
                    </div>

                    <div class="financeiro-acoes">
                        <button type="button"
                            class="financeiro-botao-cancelar"
                            data-fechar-modal>
                            Cancelar
                        </button>

                        <button type="submit"
                            class="financeiro-botao-salvar">
                            Registrar venda
                        </button>
                    </div>

                </form>
            </div>
        </div>
    </div>






    <div id="modalVendaBovinos" class="modal-overlay">
        <div class="modal-container modal-financeiro-formulario">

            <div class="modal-header">
                <h3>Registrar venda de bovinos</h3>

                <button type="button"
                    class="modal-close"
                    data-fechar-modal>&times;</button>
            </div>

            <div class="modal-body">

                <?php if (empty($bovinosDisponiveis)): ?>

                    <div class="financeiro-aviso">
                        Nenhum bovino disponível para venda.
                    </div>

                <?php else: ?>

                    <!-- ETAPA 1: FORMULÁRIO -->

                    <section id="etapaFormularioVendaBovinos">

                        <form
                            id="formVendaBovinos"
                            action="<?php echo BASE_URL; ?>/controller/financeiro.php"
                            method="POST"
                            autocomplete="off">

                            <input type="hidden"
                                name="csrf_token"
                                value="<?php echo $esc(generateCsrfToken()); ?>">

                            <input type="hidden"
                                name="acao"
                                value="registrar_venda_coletiva">

                            <input type="hidden"
                                name="tipo_venda"
                                value="bovino">

                            <div class="financeiro-grupo">
                                <h4>Dados gerais da venda</h4>

                                <div class="financeiro-grid">

                                    <div class="financeiro-campo">
                                        <label for="dataVendaBovinos">Data da venda *</label>
                                        <input type="date"
                                            id="dataVendaBovinos"
                                            name="data_venda"
                                            value="<?php echo date('Y-m-d'); ?>"
                                            max="<?php echo date('Y-m-d'); ?>"
                                            required>
                                    </div>

                                    <div class="financeiro-campo">
                                        <label for="compradorVendaBovinos">Comprador *</label>
                                        <input type="text"
                                            id="compradorVendaBovinos"
                                            name="comprador_nome"
                                            maxlength="100"
                                            required>
                                    </div>

                                    <div class="financeiro-campo">
                                        <label for="documentoVendaBovinos">CPF/CNPJ</label>
                                        <input type="text"
                                            id="documentoVendaBovinos"
                                            name="comprador_cpf_cnpj"
                                            maxlength="18">
                                    </div>

                                    <div class="financeiro-campo">
                                        <label for="pagamentoVendaBovinos">Forma de pagamento *</label>
                                        <select id="pagamentoVendaBovinos"
                                            name="forma_pagamento"
                                            required>
                                            <option value="">Selecione</option>
                                            <option value="dinheiro">Dinheiro</option>
                                            <option value="pix">Pix</option>
                                            <option value="boleto">Boleto</option>
                                            <option value="cheque">Cheque</option>
                                            <option value="transferencia">Transferência</option>
                                        </select>

                                    </div>

                                </div>
                            </div>



                            <div class="financeiro-grupo">

                                <div class="financeiro-itens-cabecalho">

                                    <div>
                                        <h4>Animais da venda</h4>
                                        <p>Selecione os bovinos que deseja vender.</p>
                                    </div>

                                    <label for="selecionarTodosVendaBovinos">
                                        <input
                                            type="checkbox"
                                            id="selecionarTodosVendaBovinos">
                                        Selecionar todos
                                    </label>

                                </div>

                                <div class="financeiro-campo">
                                    <label for="pesquisarBovinoVenda">
                                        Pesquisar animal
                                    </label>

                                    <input
                                        type="search"
                                        id="pesquisarBovinoVenda"
                                        placeholder="Buscar pelo nome ou brinco..."
                                        autocomplete="off">
                                </div>

                                <p id="contadorResultadosVendaBovinos"></p>

                                <div
                                    id="listaAnimaisVenda"
                                    style="max-height: 390px; overflow: auto;">

                                    <table class="financeiro-detalhe-tabela">

                                        <thead>
                                            <tr>
                                                <th>Selecionar</th>
                                                <th>Animal</th>
                                                <th>Valor individual (R$)</th>
                                            </tr>
                                        </thead>

                                        <tbody>

                                            <?php foreach ($bovinosDisponiveis as $animal): ?>

                                                <?php $idBovino = (int) $animal['id']; ?>

                                                <tr
                                                    data-animal-venda
                                                    data-pesquisa="<?php echo $esc(
                                                                        ($animal['nome'] ?? '') . ' ' .
                                                                            ($animal['brinco'] ?? '')
                                                                    ); ?>">

                                                    <td>
                                                        <input
                                                            type="checkbox"
                                                            data-id-bovino-venda
                                                            name="animais[<?php echo $idBovino; ?>][id_bovino]"
                                                            value="<?php echo $idBovino; ?>"
                                                            aria-label="Selecionar bovino">
                                                    </td>

                                                    <td>
                                                        <strong data-nome-bovino-venda>
                                                            <?php echo $esc(
                                                                $animal['nome'] ?? 'Sem nome'
                                                            ); ?>
                                                        </strong>

                                                        <div>
                                                            <small>
                                                                Brinco:
                                                                <?php echo $esc(
                                                                    $animal['brinco']
                                                                ); ?>
                                                            </small>
                                                        </div>
                                                    </td>

                                                    <td>
                                                        <div class="financeiro-campo">

                                                            <label for="valorVendaBovino<?php echo $idBovino; ?>">
                                                                Valor (R$)
                                                            </label>

                                                            <input
                                                                type="number"
                                                                id="valorVendaBovino<?php echo $idBovino; ?>"
                                                                name="animais[<?php echo $idBovino; ?>][valor_venda]"
                                                                min="0.01"
                                                                max="99999999.99"
                                                                step="0.01"
                                                                placeholder="0,00"
                                                                data-valor-bovino-venda
                                                                disabled>
                                                        </div>
                                                    </td>

                                                </tr>

                                            <?php endforeach; ?>

                                        </tbody>

                                    </table>

                                </div>

                            </div>




                            <div class="financeiro-total">
                                <span>Quantidade de animais:</span>
                                <strong id="quantidadeAnimaisVenda">0</strong>

                                <span>Valor total da venda:</span>
                                <strong id="valorTotalVendaBovinos">R$ 0,00</strong>
                            </div>

                            <div class="financeiro-acoes">
                                <button
                                    type="button"
                                    class="financeiro-botao-cancelar"
                                    data-fechar-modal>
                                    Cancelar
                                </button>

                                <button
                                    type="button"
                                    id="conferirVendaBovinos"
                                    class="financeiro-botao-salvar">
                                    Conferir valores
                                </button>
                            </div>

                        </form>
                    </section>

                    <!-- CONFIRMAÇÃO DA VENDA DE BOVINOS -->

                    <section id="etapaConfirmacaoVendaBovinos" hidden>

                        <div class="financeiro-grupo">
                            <h4>Confira os dados da venda</h4>

                            <div class="financeiro-detalhe-grade">

                                <div class="financeiro-detalhe-campo">
                                    <span>Data</span>
                                    <strong id="confirmacaoDataVendaBovinos"></strong>
                                </div>

                                <div class="financeiro-detalhe-campo">
                                    <span>Comprador</span>
                                    <strong id="confirmacaoCompradorBovinos"></strong>
                                </div>

                                <div class="financeiro-detalhe-campo">
                                    <span>CPF/CNPJ</span>
                                    <strong id="confirmacaoDocumentoBovinos"></strong>
                                </div>

                                <div class="financeiro-detalhe-campo">
                                    <span>Pagamento</span>
                                    <strong id="confirmacaoPagamentoBovinos"></strong>
                                </div>

                            </div>
                        </div>

                        <div class="financeiro-grupo">
                            <h4>Animais selecionados</h4>

                            <div
                                id="resumoAnimaisVendaBovinos"
                                class="financeiro-lista-animais">
                            </div>
                        </div>

                        <div class="financeiro-total">
                            <span>Quantidade:</span>
                            <strong id="confirmacaoQuantidadeBovinos"></strong>

                            <span>Total:</span>
                            <strong id="confirmacaoTotalBovinos"></strong>
                        </div>

                        <div class="financeiro-acoes">
                            <button
                                type="button"
                                id="voltarVendaBovinos"
                                class="financeiro-botao-cancelar">
                                Voltar e editar
                            </button>

                            <button
                                type="submit"
                                form="formVendaBovinos"
                                id="confirmarVendaBovinos"
                                class="financeiro-botao-salvar">
                                Confirmar venda
                            </button>
                        </div>

                    </section>

                <?php endif; ?>

            </div>
        </div>
    </div>





    <?php
    $toneisVenda = array_values(array_filter(
        $produtosDisponiveis,
        static function ($produto) {
            return strcasecmp(
                trim((string) ($produto['categoria'] ?? '')),
                'leite'
            ) === 0
                && ($produto['unidade_medida'] ?? '') === 'litros'
                && ($produto['status_estoque'] ?? '') === 'para_venda'
                && (float) ($produto['saldo_atual'] ?? 0) > 0;
        }
    ));
    ?>

    <div id="modalVendaLeiteColetiva" class="modal-overlay">
        <div class="modal-container modal-financeiro-formulario">

            <div class="modal-header">
                <h3>Registrar venda coletiva de leite</h3>

                <button type="button"
                    class="modal-close"
                    data-fechar-modal>&times;</button>
            </div>

            <div class="modal-body">

                <?php if (empty($toneisVenda)): ?>

                    <div class="financeiro-aviso">
                        Nenhum tonel de leite com saldo disponível no Estoque.
                    </div>

                <?php else: ?>

                    <section id="etapaFormularioVendaLeite">

                        <form
                            id="formVendaLeiteColetiva"
                            action="<?php echo BASE_URL; ?>/controller/financeiro.php"
                            method="POST"
                            autocomplete="off">

                            <input type="hidden"
                                name="csrf_token"
                                value="<?php echo $esc(generateCsrfToken()); ?>">

                            <input type="hidden"
                                name="acao"
                                value="registrar_venda_coletiva">

                            <input type="hidden"
                                name="tipo_venda"
                                value="leite">

                            <div class="financeiro-grupo">
                                <h4>Dados gerais da venda</h4>

                                <div class="financeiro-grid">

                                    <div class="financeiro-campo">
                                        <label for="dataVendaLeiteColetiva">Data *</label>
                                        <input id="dataVendaLeiteColetiva"
                                            name="data_venda"
                                            type="date"
                                            value="<?php echo date('Y-m-d'); ?>"
                                            max="<?php echo date('Y-m-d'); ?>"
                                            required>
                                    </div>

                                    <div class="financeiro-campo">
                                        <label for="compradorVendaLeiteColetiva">Comprador *</label>
                                        <input id="compradorVendaLeiteColetiva"
                                            name="comprador_nome"
                                            type="text"
                                            maxlength="100"
                                            required>
                                    </div>

                                    <div class="financeiro-campo">
                                        <label for="documentoVendaLeiteColetiva">CPF/CNPJ</label>
                                        <input id="documentoVendaLeiteColetiva"
                                            name="comprador_cpf_cnpj"
                                            type="text"
                                            maxlength="18">
                                    </div>

                                    <div class="financeiro-campo">
                                        <label for="pagamentoVendaLeiteColetiva">Pagamento *</label>

                                        <select id="pagamentoVendaLeiteColetiva"
                                            name="forma_pagamento"
                                            required>
                                            <option value="">Selecione</option>
                                            <option value="dinheiro">Dinheiro</option>
                                            <option value="pix">Pix</option>
                                            <option value="boleto">Boleto</option>
                                            <option value="cheque">Cheque</option>
                                            <option value="transferencia">Transferência</option>
                                        </select>
                                    </div>

                                </div>
                            </div>

                            <div class="financeiro-grupo">

                                <div class="financeiro-itens-cabecalho">
                                    <h4>Tonéis de origem</h4>

                                    <button type="button"
                                        id="adicionarOrigemVendaLeite"
                                        class="financeiro-botao-adicionar">
                                        + Adicionar tonel
                                    </button>
                                </div>

                                <div id="listaOrigensVendaLeite"
                                    class="financeiro-lista-animais"></div>

                                <template id="modeloOrigemVendaLeite">

                                    <div class="financeiro-animal-card"
                                        data-origem-venda-leite>

                                        <div class="financeiro-animal-cabecalho">
                                            <h5>
                                                Origem <span data-numero-origem></span>
                                            </h5>

                                            <button type="button"
                                                class="financeiro-remover-animal"
                                                data-remover-origem>
                                                Remover
                                            </button>
                                        </div>

                                        <div class="financeiro-grid">

                                            <div class="financeiro-campo">
                                                <label>Tonel / tanque *</label>

                                                <select data-produto-leite required>
                                                    <option value="">Selecione</option>

                                                    <?php foreach ($toneisVenda as $produto): ?>
                                                        <option
                                                            value="<?php echo (int) $produto['id']; ?>"
                                                            data-saldo="<?php echo number_format((float) $produto['saldo_atual'], 2, '.', ''); ?>">

                                                            <?php echo $esc($produto['nome']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="financeiro-campo">
                                                <label>Litros vendidos *</label>
                                                <input type="number"
                                                    min="1"
                                                    step="1"
                                                    data-litros-leite
                                                    required>
                                            </div>

                                            <div class="financeiro-campo">
                                                <label>Preço por litro (R$) *</label>
                                                <input type="number"
                                                    min="0.01"
                                                    step="0.01"
                                                    data-preco-leite
                                                    required>
                                            </div>

                                        </div>

                                        <p data-saldo-leite>Disponível: 0 L</p>

                                    </div>

                                </template>

                            </div>

                            <div class="financeiro-total">
                                <span>
                                    Litros: <strong id="totalLitrosLeite">0 L</strong>
                                </span>

                                <span>
                                    Total: <strong id="totalValorLeite">R$ 0,00</strong>
                                </span>
                            </div>

                            <div class="financeiro-acoes">
                                <button type="button"
                                    class="financeiro-botao-cancelar"
                                    data-fechar-modal>
                                    Cancelar
                                </button>

                                <button type="button"
                                    class="financeiro-botao-salvar"
                                    id="conferirVendaLeite">
                                    Conferir valores
                                </button>
                            </div>

                        </form>
                    </section>

                    <section id="etapaConfirmacaoVendaLeite" hidden>

                        <div class="financeiro-grupo">
                            <h4>Confira os dados antes de confirmar</h4>

                            <div class="financeiro-detalhe-grade">

                                <div class="financeiro-detalhe-campo">
                                    <span>Data</span>
                                    <strong id="resumoDataLeite"></strong>
                                </div>

                                <div class="financeiro-detalhe-campo">
                                    <span>Comprador</span>
                                    <strong id="resumoCompradorLeite"></strong>
                                </div>

                                <div class="financeiro-detalhe-campo">
                                    <span>CPF/CNPJ</span>
                                    <strong id="resumoDocumentoLeite"></strong>
                                </div>

                                <div class="financeiro-detalhe-campo">
                                    <span>Pagamento</span>
                                    <strong id="resumoPagamentoLeite"></strong>
                                </div>

                            </div>
                        </div>

                        <div class="financeiro-grupo">
                            <h4>Tonéis selecionados</h4>

                            <div id="resumoOrigensVendaLeite"
                                class="financeiro-lista-animais"></div>
                        </div>

                        <div class="financeiro-total">
                            <span>
                                Litros: <strong id="resumoLitrosLeite"></strong>
                            </span>

                            <span>
                                Total: <strong id="resumoTotalVendaLeite"></strong>
                            </span>
                        </div>

                        <div class="financeiro-acoes">

                            <button type="button"
                                id="voltarVendaLeite"
                                class="financeiro-botao-cancelar">
                                Voltar e editar
                            </button>

                            <button
                                type="submit"
                                form="formVendaLeiteColetiva"
                                id="confirmarVendaLeite"
                                class="financeiro-botao-salvar">
                                Confirmar venda
                            </button>

                        </div>
                    </section>

                <?php endif; ?>

            </div>
        </div>
    </div>







    <div id="modalCompraProdutos" class="modal-overlay">

        <div class="modal-container modal-financeiro-formulario">

            <div class="modal-header">

                <div>
                    <h3>Compra de produtos</h3>

                </div>

                <button
                    type="button"
                    class="modal-close"
                    data-fechar-modal>
                    &times;
                </button>

            </div>

            <div class="modal-body">

                <?php if (empty($produtosDisponiveis)): ?>

                    <div class="financeiro-aviso">
                        Não existem produtos ativos cadastrados no Estoque.
                        Cadastre os produtos antes de registrar uma compra.

                        <a href="<?php echo BASE_URL; ?>/view/estoque.php">
                            Acessar Estoque
                        </a>
                    </div>

                <?php else: ?>

                    <form
                        id="formCompraProdutos"
                        action="<?php echo BASE_URL; ?>/controller/financeiro.php"
                        method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo $esc(generateCsrfToken()); ?>">

                        <input
                            type="hidden"
                            name="acao"
                            value="registrar_compra_produtos">

                        <!-- DADOS GERAIS -->

                        <div class="financeiro-grupo">

                            <h4>Dados gerais da compra</h4>

                            <div class="financeiro-grid">

                                <div class="financeiro-campo">
                                    <label for="dataCompraProdutos">
                                        Data da compra *
                                    </label>

                                    <input
                                        type="date"
                                        id="dataCompraProdutos"
                                        name="data_compra"
                                        value="<?php echo date('Y-m-d'); ?>"
                                        max="<?php echo date('Y-m-d'); ?>"
                                        required>
                                </div>

                                <div class="financeiro-campo">
                                    <label for="fornecedorProdutos">
                                        Fornecedor
                                    </label>

                                    <input
                                        type="text"
                                        id="fornecedorProdutos"
                                        name="fornecedor_nome"
                                        maxlength="100">
                                </div>

                                <div class="financeiro-campo">
                                    <label for="documentoFornecedorProdutos">
                                        CPF/CNPJ
                                    </label>

                                    <input
                                        type="text"
                                        id="documentoFornecedorProdutos"
                                        name="fornecedor_cpf_cnpj"
                                        maxlength="18">
                                </div>

                                <div class="financeiro-campo">
                                    <label for="notaFiscalProdutos">
                                        Nota fiscal
                                    </label>

                                    <input
                                        type="text"
                                        id="notaFiscalProdutos"
                                        name="nota_fiscal"
                                        maxlength="50">
                                </div>

                                <div class="financeiro-campo">
                                    <label for="pagamentoProdutos">
                                        Forma de pagamento
                                    </label>

                                    <select
                                        id="pagamentoProdutos"
                                        name="forma_pagamento">

                                        <option value="">Não informado</option>
                                        <option value="dinheiro">Dinheiro</option>
                                        <option value="pix">Pix</option>
                                        <option value="boleto">Boleto</option>
                                        <option value="cheque">Cheque</option>
                                        <option value="transferencia">Transferência</option>

                                    </select>
                                </div>

                            </div>

                        </div>

                        <!-- ITENS DA COMPRA -->

                        <div class="financeiro-grupo">

                            <div class="financeiro-itens-cabecalho">

                                <div>
                                    <h4>Produtos adquiridos</h4>

                                </div>

                                <button
                                    type="button"
                                    id="adicionarProdutoCompra"
                                    class="financeiro-botao-adicionar">

                                    + Adicionar produto

                                </button>

                            </div>

                            <div
                                id="listaProdutosCompra"
                                class="financeiro-lista-animais">
                            </div>

                            <template id="modeloProdutoCompra">

                                <div class="financeiro-animal-card financeiro-produto-card">

                                    <div class="financeiro-animal-cabecalho">

                                        <h5>
                                            Produto <span data-numero-produto></span>
                                        </h5>

                                        <button
                                            type="button"
                                            class="financeiro-remover-animal"
                                            data-remover-produto>

                                            Remover

                                        </button>

                                    </div>

                                    <div class="financeiro-grid">

                                        <div class="financeiro-campo">

                                            <label>Produto *</label>

                                            <select
                                                name="produtos[__INDEX__][id_produto]"
                                                data-selecao-produto
                                                required>

                                                <option value="">
                                                    Selecione um produto
                                                </option>

                                                <?php foreach ($produtosDisponiveis as $produto): ?>

                                                    <option
                                                        value="<?php echo (int) $produto['id']; ?>"
                                                        data-unidade="<?php echo $esc($produto['unidade_medida']); ?>"
                                                        data-saldo="<?php echo $esc($produto['saldo_atual']); ?>"
                                                        data-categoria="<?php echo $esc($produto['categoria']); ?>">

                                                        <?php
                                                        echo $esc(
                                                            $produto['nome'] .
                                                                ' - ' .
                                                                $produto['categoria']
                                                        );
                                                        ?>

                                                    </option>

                                                <?php endforeach; ?>

                                            </select>

                                            <small
                                                class="financeiro-info-produto"
                                                data-info-produto>
                                                Selecione um produto para consultar o saldo atual.
                                            </small>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>Quantidade adquirida *</label>

                                            <input
                                                type="number"
                                                name="produtos[__INDEX__][quantidade]"
                                                min="0.01"
                                                step="0.01"
                                                placeholder="Ex.: 200"
                                                required>

                                        </div>

                                        <div class="financeiro-campo">

                                            <label>
                                                <span data-label-valor-unitario>
                                                    Valor unitário (R$) *
                                                </span>
                                            </label>

                                            <input
                                                type="number"
                                                name="produtos[__INDEX__][valor_unitario]"
                                                min="0.01"
                                                step="0.01"
                                                placeholder="Ex.: 2,50"
                                                required>

                                        </div>

                                    </div>

                                </div>

                            </template>

                            <div class="financeiro-total">

                                <span>Itens:</span>

                                <strong id="quantidadeProdutosCompra">0</strong>

                                <span>Valor total:</span>

                                <strong id="valorTotalProdutosCompra">
                                    R$ 0,00
                                </strong>

                            </div>

                        </div>

                        <div class="financeiro-acoes">

                            <button
                                type="reset"
                                class="financeiro-botao-cancelar">

                                Limpar formulário

                            </button>

                            <button
                                type="submit"
                                class="financeiro-botao-salvar">

                                Registrar compra

                            </button>

                        </div>

                    </form>

                <?php endif; ?>

            </div>

        </div>

    </div>










    <!-- Modal Perfil -->
    <div id="modalPerfil" class="modal-overlay">

        <div class="modal-container modal-perfil">
            <div class="modal-header">
                <div>
                    <h3>Informações pessoais</h3>
                    <p class="modal-subtitle">Atualize seus dados cadastrados no sistema.</p>
                </div>
                <button type="button" class="modal-close" onclick="fecharModalPerfil()">&times;</button>
            </div>

            <form action="<?php echo BASE_URL; ?>/controller/atualizar_perfil.php" method="POST" enctype="multipart/form-data">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="modal-body modal-perfil-body">

                    <!-- Coluna Esquerda: Foto de Perfil -->
                    <div class="profile-avatar-section">
                        <div class="profile-avatar-wrapper">
                            <span id="avatarIcon" class="avatar-sem-foto" <?php echo $fotoPerfilUrl !== '' ? 'style="display:none"' : ''; ?>>
                                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($user['nome'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <img id="previewAvatar" class="foto-perfil-modal"
                                src="<?php echo htmlspecialchars($fotoPerfilUrl, ENT_QUOTES, 'UTF-8'); ?>"
                                alt="Foto de perfil"
                                style="display:<?php echo $fotoPerfilUrl !== '' ? 'block' : 'none'; ?>;">
                        </div>
                        <label for="fotoInput" class="btn-mudar-foto">Mudar foto</label>
                        <input type="file" id="fotoInput" name="foto" accept="image/*" style="display: none;" onchange="previewFoto(event)">
                    </div>

                    <!-- Linha Divisória -->
                    <div class="divisoria"></div>

                    <!-- Coluna Direita: Formulário de Dados -->
                    <div class="profile-form-grid">
                        <div class="form-group">
                            <label for="nome">Nome completo</label>
                            <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($user['nome']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">E-mail</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="cpf">CPF</label>
                            <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" value="<?php echo htmlspecialchars($user['cpf'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="text" id="telefone" name="telefone" placeholder="(00) 00000-0000" value="<?php echo htmlspecialchars($user['telefone'] ?? ''); ?>">
                        </div>

                        <!-- SENHA ATUAL -->
                        <div class="form-group">
                            <label for="senha_atual">Senha atual</label>

                            <div class="input-with-button campo-senha-perfil">
                                <input
                                    type="password"
                                    id="senha_atual"
                                    name="senha_atual"
                                    placeholder="Digite sua senha atual"
                                    autocomplete="current-password">

                                <button
                                    type="button"
                                    class="btn-mostrar-senha"
                                    onclick="alternarSenhaPerfil('senha_atual', this)"
                                    aria-label="Mostrar senha"
                                    aria-pressed="false">

                                    <svg xmlns="http://www.w3.org/2000/svg"
                                        width="20" height="20"
                                        viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>
                            </div>
                        </div>


                        <div class="form-group">
                            <label for="senha">Nova senha</label>

                            <div class="input-with-button campo-senha-perfil">
                                <input
                                    type="password"
                                    id="senha"
                                    name="senha"
                                    value=""
                                    placeholder="Senha não alterada"
                                    autocomplete="new-password"
                                    readonly>

                                <button
                                    type="button"
                                    class="btn-mostrar-senha"
                                    onclick="alternarSenhaPerfil('senha', this)"
                                    aria-label="Mostrar senha"
                                    aria-pressed="false">

                                    <svg xmlns="http://www.w3.org/2000/svg"
                                        width="20" height="20"
                                        viewBox="0 0 24 24"
                                        fill="none" stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" />
                                        <circle cx="12" cy="12" r="3" />
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    class="btn-inline-alterar"
                                    onclick="habilitarTrocaSenha()">
                                    Alterar
                                </button>
                            </div>
                        </div>


                    </div>

                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn-salvar">Salvar alterações</button>
                    <button type="button" class="btn-finaliza-session" onclick="location.href='/MinusTCC/controller/logout.php'">Finalizar Sessão</button>

                    <button type="button" class="btn-cancelar" onclick="fecharModalPerfil()">Voltar</button>

                </div>
            </form>




        </div>
    </div>

</body>

</html>