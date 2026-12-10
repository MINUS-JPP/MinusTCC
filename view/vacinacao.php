<?php
require_once __DIR__ . '/../controller/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/view/login.php');
    exit;
}

$conn = get_db_connection();
$usuarioId = (int) get_current_user_id();

$stmtUser = $conn->prepare("
    SELECT nome, email, cpf, telefone, foto
    FROM usuario
    WHERE id = ?
    LIMIT 1
");

$stmtUser->execute([$usuarioId]);

$user = $stmtUser->fetch(PDO::FETCH_ASSOC);


$csrfToken = function_exists('generateCsrfToken') ? generateCsrfToken() : '';
$mensagem = trim((string) ($_GET['msg'] ?? ''));
$tipoMensagem = (string) ($_GET['tipo'] ?? 'sucesso');
$vacinas = $animais = $agendamentos = $alertasAtrasadas = $alertasProximas = $historicoAplicacoes = $animaisNaoVacinados = []; //inicializa o sistema como um array vazio, para que nao aja problema de variavel indefinida
$totalVacinas = $estoqueBaixo = $totalAtrasadas = $totalProximas = 0;
$erroCarregamento = '';

try {
    // O catálogo de vacinas usa diretamente os produtos da categoria existente.
    $sqlFiltroVacinas = "FROM produtos p
        INNER JOIN categorias_estoque ce ON ce.id = p.id_categoria
        WHERE p.id_usuario = ? AND p.ativo = 1 AND ce.nome = 'Medicamentos e Vacinas'";

    $stmt = $conn->prepare("SELECT COUNT(*) " . $sqlFiltroVacinas);
    $stmt->execute([$usuarioId]);
    $totalVacinas = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) " . $sqlFiltroVacinas . " AND p.estoque_atual <= p.estoque_minimo");
    $stmt->execute([$usuarioId]);
    $estoqueBaixo = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM agenda
        WHERE id_usuario = ? AND tipo_agenda = 'vacinacao'
          AND id_produto_vacina IS NOT NULL AND status_vacinacao = 'pendente'
          AND data_agenda < CURDATE()");
    $stmt->execute([$usuarioId]);
    $totalAtrasadas = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT COUNT(*) FROM agenda
        WHERE id_usuario = ? AND tipo_agenda = 'vacinacao'
          AND id_produto_vacina IS NOT NULL AND status_vacinacao = 'pendente'
          AND data_agenda BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)");
    $stmt->execute([$usuarioId]);
    $totalProximas = (int) $stmt->fetchColumn();

    $stmt = $conn->prepare("SELECT p.id, p.nome, p.estoque_atual, p.estoque_minimo, p.unidade_medida
        " . $sqlFiltroVacinas . " ORDER BY p.nome ASC");
    $stmt->execute([$usuarioId]);
    $vacinas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conn->prepare("SELECT id, brinco, nome, raca
        FROM bovinos
        WHERE id_usuario = ? AND ativo = 1 AND estado = 'vivo'
        ORDER BY COALESCE(NULLIF(nome, ''), brinco), brinco");
    $stmt->execute([$usuarioId]);
    $animais = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlAgendamentos = "SELECT a.id, a.id_bovino, a.id_produto_vacina AS id_vacina,
            a.data_agenda AS data_agendada, a.horario, a.via_aplicacao,
            a.status_vacinacao AS status, a.descricao AS observacoes,
            p.nome AS nome_vacina, b.brinco, b.nome AS nome_animal
        FROM agenda a
        INNER JOIN produtos p ON p.id = a.id_produto_vacina
        INNER JOIN bovinos b ON b.id = a.id_bovino
        WHERE a.id_usuario = ? AND a.tipo_agenda = 'vacinacao'
          AND p.id_usuario = ? AND a.id_produto_vacina IS NOT NULL
        ORDER BY CASE
            WHEN a.status_vacinacao = 'pendente' AND a.data_agenda < CURDATE() THEN 0
            WHEN a.status_vacinacao = 'pendente' THEN 1
            WHEN a.status_vacinacao = 'aplicada' THEN 2 ELSE 3 END,
            a.data_agenda ASC, a.horario ASC
        LIMIT 100";
    $stmt = $conn->prepare($sqlAgendamentos);
    $stmt->execute([$usuarioId, $usuarioId]);
    $agendamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlAlertas = "SELECT a.id, a.data_agenda AS data_agendada, a.horario,
        p.nome AS nome_vacina, b.brinco, b.nome AS nome_animal
    FROM agenda a
    INNER JOIN produtos p ON p.id = a.id_produto_vacina
    INNER JOIN bovinos b ON b.id = a.id_bovino
    WHERE a.id_usuario = ? AND a.tipo_agenda = 'vacinacao'
      AND p.id_usuario = ? AND a.id_produto_vacina IS NOT NULL
      AND a.status_vacinacao = 'pendente' AND a.data_agenda < CURDATE()
    ORDER BY a.data_agenda ASC, a.horario ASC";
    $stmt = $conn->prepare($sqlAlertas);
    $stmt->execute([$usuarioId, $usuarioId]);
    $alertasAtrasadas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sqlAlertas = "SELECT a.id, a.data_agenda AS data_agendada, a.horario,
            p.nome AS nome_vacina, b.brinco, b.nome AS nome_animal
        FROM agenda a
        INNER JOIN produtos p ON p.id = a.id_produto_vacina
        INNER JOIN bovinos b ON b.id = a.id_bovino
        WHERE a.id_usuario = ? AND a.tipo_agenda = 'vacinacao'
          AND p.id_usuario = ? AND a.id_produto_vacina IS NOT NULL
          AND a.status_vacinacao = 'pendente'
          AND a.data_agenda BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY a.data_agenda ASC, a.horario ASC ";
    $stmt = $conn->prepare($sqlAlertas);
    $stmt->execute([$usuarioId, $usuarioId]);
    $alertasProximas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Histórico consultado diretamente da tabela vacinacao já existente no banco.
    $stmt = $conn->prepare("SELECT v.id, v.nome_vacina, v.data_aplicacao, v.proxima_dose,
            v.lote, v.via_aplicacao, v.local_aplicacao, v.quant_aplicada,
            v.unidade_medida, b.brinco, b.nome AS nome_animal
        FROM vacinacao v
        INNER JOIN bovinos b ON b.id = v.id_bovino
        WHERE b.id_usuario = ?
        ORDER BY v.data_aplicacao DESC, v.id DESC
        LIMIT 100");
    $stmt->execute([$usuarioId]);
    $historicoAplicacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // Busca animais que ainda não possuem aplicações registradas.
    $stmt = $conn->prepare(" SELECT b.id, b.brinco, b.nome, b.raca, b.sexo, b.fase
    FROM bovinos b
    WHERE b.id_usuario = ?
      AND b.ativo = 1
      AND b.estado = 'vivo'
      AND NOT EXISTS (
          SELECT 1
          FROM vacinacao v
          WHERE v.id_bovino = b.id
      )
    ORDER BY COALESCE(NULLIF(b.nome, ''), b.brinco), b.brinco
");

    $stmt->execute([$usuarioId]);
    $animaisNaoVacinados = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $erroCarregamento = 'Não foi possível carregar a área de vacinação. Confira se executou a migração sql/vacinacao_migracao.sql no banco minus e se as tabelas existentes estão disponíveis.';
}

function vacinaDataBR(?string $data): string
{
    if (!$data) return '—';
    $timestamp = strtotime($data);
    return $timestamp ? date('d/m/Y', $timestamp) : '—';
}

function vacinaHoraBR(?string $hora): string
{
    return $hora ? substr($hora, 0, 5) : '—';
}

function vacinaNomeAnimal(array $linha): string
{
    return trim((string) ($linha['nome_animal'] ?? '')) !== ''
        ? (string) $linha['nome_animal']
        : 'Animal sem nome';
}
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
    <title>Minus - Vacinação</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssPadrao.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/./public/css/cssVacinacao.css">
    <script src="<?php echo BASE_URL; ?>/./public/js/scripts.js"></script>
    <script src="<?php echo BASE_URL; ?>/public/js/vacinacao.js" defer></script>
</head>

<body>
    <aside class="NavBarLateral">
        <div>
            <div class="logo">
                <img src="<?php echo BASE_URL; ?>/public/img/MinusHorizontal.png" alt="Minus Agronegócio e Pecuária">
            </div>

            <ul class="NavBarLateral-menu">
                <li><a href="<?php echo BASE_URL; ?>/index.php">Início</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/bovinos.php"> Rebanho</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/ordenha.php">Ordenha</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/estoque.php">Estoque</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/reproducao.php">Reprodução</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/financeiro.php">Financeiro</a></li>
                <li><a href="<?php echo BASE_URL; ?>/view/relatorios.php">Relatórios</a></li>
                <li class="active"><a href="<?php echo BASE_URL; ?>/view/vacinacao.php">Vacinação</a></li>
                <li><a href="<?php echo BASE_URL; ?>/./controller/logout.php" style="color: #ffcccc;">Sair</a></li>
            </ul>
        </div>
    </aside>
    <div class="main-content">
        <header class="header">
            <div class="user-profile" onclick="abrirModalPerfil()" style="cursor: pointer;">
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
                        <?php echo htmlspecialchars($user['nome']); ?>
                    </div>
                </div>
            </div>
        </header>

        <section class="vacinacao-conteudo">
            <div class="vacinacao-cabecalho-pagina">

                <div class="vacinacao-acoes-topo">
                    <button type="button" class="vac-botao vac-botao-secundario" data-abrir-modal="modalAgendamento">+ Agendar vacinação</button>
                    <button type="button" class="vac-botao vac-botao-principal" data-abrir-modal="modalCadastrarVacina">+ Cadastrar vacina</button>
                </div>
            </div>

            <?php if ($mensagem !== ''): ?>
                <div class="vac-mensagem <?php echo $tipoMensagem === 'erro' ? 'vac-mensagem-erro' : 'vac-mensagem-sucesso'; ?>" role="status">
                    <?php echo htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <?php if ($erroCarregamento !== ''): ?>
                <div class="vac-mensagem vac-mensagem-erro"><?php echo htmlspecialchars($erroCarregamento, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="vac-resumo" aria-label="Resumo da vacinação">

                <article class="vac-indicador">
                    <span class="vac-indicador-label">Vacinas cadastradas</span>
                    <strong><?php echo number_format($totalVacinas, 0, ',', '.'); ?></strong>
                    <span class="vac-indicador-apoio">No catálogo da propriedade</span>
                </article>

                <article class="vac-indicador">
                    <span class="vac-indicador-label">Estoque baixo</span>
                    <strong><?php echo number_format($estoqueBaixo, 0, ',', '.'); ?></strong>
                    <span class="vac-indicador-apoio">No mínimo ou abaixo dele</span>
                </article>

                <article class="vac-indicador vac-indicador-alerta">
                    <span class="vac-indicador-label">Vacinas atrasadas</span>
                    <strong><?php echo number_format($totalAtrasadas, 0, ',', '.'); ?></strong>
                    <span class="vac-indicador-apoio">Agendamentos pendentes anteriores a hoje</span>
                </article>

                <article class="vac-indicador vac-indicador-proxima">
                    <span class="vac-indicador-label">Próximos 7 dias</span>
                    <strong><?php echo number_format($totalProximas, 0, ',', '.'); ?></strong>
                    <span class="vac-indicador-apoio">Doses agendadas para breve</span>
                </article>

            </section>

            <section class="vac-alertas-grid" aria-label="Alertas de vacinação">
                <article class="vac-alerta-card ">
                    <div class="vac-alerta-titulo">
                        <div></span>
                            <h2>Vacinas atrasadas</h2>
                        </div>
                    </div>
                    <?php if (!$alertasAtrasadas): ?>
                        <div class="vac-alerta-vazio">Nenhuma vacina atrasada.</div>
                    <?php else: ?>
                        <div class="vac-alerta-lista">
                            <?php foreach ($alertasAtrasadas as $alerta): ?>
                                <div class="vac-alerta-item">
                                    <div><strong><?php echo htmlspecialchars($alerta['nome_vacina'], ENT_QUOTES, 'UTF-8'); ?>
                                        </strong><span><?php echo htmlspecialchars(vacinaNomeAnimal($alerta), ENT_QUOTES, 'UTF-8'); ?> ·
                                            Brinco <?php echo htmlspecialchars($alerta['brinco'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                    <time><?php echo vacinaDataBR($alerta['data_agendada']); ?> às <?php echo vacinaHoraBR($alerta['horario']); ?></time>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>

                <article class="vac-alerta-card ">
                    <div class="vac-alerta-titulo">
                        <div></span>
                            <h2>Vacinas Próximas</h2>
                        </div>
                    </div>

                    <?php if (!$alertasProximas): ?>
                        <div class="vac-alerta-vazio">Nenhuma vacina agendada para os próximos sete dias.</div>
                    <?php else: ?>
                        <div class="vac-alerta-lista">
                            <?php foreach ($alertasProximas as $alerta): ?>
                                <div class="vac-alerta-item">
                                    <div><strong><?php echo htmlspecialchars($alerta['nome_vacina'], ENT_QUOTES, 'UTF-8'); ?></strong><span><?php echo htmlspecialchars(vacinaNomeAnimal($alerta), ENT_QUOTES, 'UTF-8'); ?> · Brinco <?php echo htmlspecialchars($alerta['brinco'], ENT_QUOTES, 'UTF-8'); ?></span></div>
                                    <time><?php echo vacinaDataBR($alerta['data_agendada']); ?> às <?php echo vacinaHoraBR($alerta['horario']); ?></time>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </article>
            </section>


            <section class="vac-painel">
                <div class="vac-painel-cabecalho">
                    <div>
                        <h2>Animais sem vacinação</h2>
                        <p>Animais ativos e vivos que ainda não possuem aplicações registradas.</p>
                    </div>

                    <span class="vac-indicador-label">
                        <?php echo count($animaisNaoVacinados); ?> animais
                    </span>
                </div>

                <div class="vac-tabela-container">
                    <table class="vac-tabela">
                        <thead>
                            <tr>
                                <th>Animal</th>
                                <th>Brinco</th>
                                <th>Raça</th>
                                <th>Sexo</th>
                                <th>Fase</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($animaisNaoVacinados as $animal): ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?php echo htmlspecialchars(
                                                trim((string) $animal['nome']) !== ''
                                                    ? $animal['nome']
                                                    : 'Animal sem nome',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ); ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($animal['brinco'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($animal['raca'], ENT_QUOTES, 'UTF-8'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(ucfirst($animal['sexo']), ENT_QUOTES, 'UTF-8'); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(ucfirst($animal['fase']), ENT_QUOTES, 'UTF-8'); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (!$animaisNaoVacinados): ?>
                                <tr>
                                    <td colspan="5" class="vac-vazio">
                                        Todos os animais possuem pelo menos uma aplicação registrada.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>



            <section class="vac-painel">
                <div class="vac-painel-cabecalho">
                    <div>
                        <h2>Vacinas disponíveis</h2>
                    </div>
                    <label class="vac-pesquisa"><span class="vac-texto-acessivel">Pesquisar vacina</span><input type="search" id="pesquisaVacinas" placeholder="Pesquisar vacina..."></label>
                </div>
                <div class="vac-tabela-container">
                    <table class="vac-tabela" id="tabelaVacinas">
                        <thead>
                            <tr>
                                <th>Vacina</th>
                                <th>Estoque atual</th>
                                <th>Estoque mínimo</th>
                                <th>Situação</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vacinas as $vacina): ?>
                                <?php
                                $saldo = (float) $vacina['estoque_atual'];
                                $minimo = (float) $vacina['estoque_minimo'];
                                $semEstoque = $saldo <= 0;
                                $baixo = !$semEstoque && $saldo <= $minimo;
                                ?>
                                <tr class="vac-linha-vacina">
                                    <td><strong><?php echo htmlspecialchars($vacina['nome'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td class="vac-numero-estoque"><?php echo number_format($saldo, 2, ',', '.'); ?> <span><?php echo htmlspecialchars($vacina['unidade_medida'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><?php echo number_format($minimo, 2, ',', '.'); ?> <span><?php echo htmlspecialchars($vacina['unidade_medida'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><?php if ($semEstoque): ?><span class="vac-status vac-status-esgotado">Esgotado</span><?php elseif ($baixo): ?><span class="vac-status vac-status-baixo">Estoque baixo</span><?php else: ?><span class="vac-status vac-status-normal">Disponível</span><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$vacinas): ?><tr>
                                    <td colspan="4" class="vac-vazio">Nenhuma vacina cadastrada. Use “Cadastrar vacina” para começar.</td>
                                </tr><?php endif; ?>
                            <tr id="semVacinaPesquisa" hidden>
                                <td colspan="4" class="vac-vazio">Nenhuma vacina corresponde à pesquisa.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="vac-painel">
                <div class="vac-painel-cabecalho">
                    <div>
                        <h2>Calendário de vacinação</h2>
                    </div>
                    <label class="vac-pesquisa"><span class="vac-texto-acessivel">Pesquisar agendamento</span><input type="search" id="pesquisaAgendamentos" placeholder="Animal ou vacina..."></label>
                </div>
                <div class="vac-tabela-container">
                    <table class="vac-tabela vac-tabela-agenda" id="tabelaAgendamentos">
                        <thead>
                            <tr>
                                <th>Dia e horário</th>
                                <th>Animal</th>
                                <th>Vacina</th>
                                <th>Via</th>
                                <th>Situação</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendamentos as $agendamento): ?>
                                <?php
                                $atrasada = $agendamento['status'] === 'pendente' && $agendamento['data_agendada'] < date('Y-m-d');
                                $statusClasse = $agendamento['status'] === 'aplicada' ? 'vac-status-normal' : ($agendamento['status'] === 'cancelada' ? 'vac-status-cancelada' : ($atrasada ? 'vac-status-atrasada' : 'vac-status-pendente'));
                                $statusTexto = $agendamento['status'] === 'aplicada' ? 'Aplicada' : ($agendamento['status'] === 'cancelada' ? 'Cancelada' : ($atrasada ? 'Atrasada' : 'Pendente'));
                                ?>
                                <tr class="vac-linha-agendamento">
                                    <td><strong><?php echo vacinaDataBR($agendamento['data_agendada']); ?></strong><small><?php echo vacinaHoraBR($agendamento['horario']); ?></small></td>
                                    <td><strong><?php echo htmlspecialchars(vacinaNomeAnimal($agendamento), ENT_QUOTES, 'UTF-8'); ?></strong><small>Brinco: <?php echo htmlspecialchars($agendamento['brinco'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                    <td><?php echo htmlspecialchars($agendamento['nome_vacina'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php
                                        $viasAplicacao = [
                                            'IM' => 'Intramuscular',
                                            'SC' => 'Subcutânea',
                                            'IV' => 'Intravenosa',
                                            'ID' => 'Intradérmica'
                                        ];

                                        echo $viasAplicacao[$agendamento['via_aplicacao']] ?? 'Não informado';
                                        ?>
                                    </td>
                                    <td><span class="vac-status <?php echo $statusClasse; ?>"><?php echo $statusTexto; ?></span></td>
                                    <td>
                                        <?php if ($agendamento['status'] === 'pendente'): ?>
                                            <div class="vac-acoes-linha">
                                                <form action="<?php echo BASE_URL; ?>/controller/vacinacao.php" method="post" onsubmit="return confirm('Confirmar a aplicação desta vacina? O estoque será baixado.');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="acao" value="aplicar">
                                                    <input type="hidden" name="id_agendamento" value="<?php echo (int) $agendamento['id']; ?>">
                                                    <button type="submit" class="vac-botao-mini vac-botao-aplicar">Marcar aplicada</button>
                                                </form>
                                                <form action="<?php echo BASE_URL; ?>/controller/vacinacao.php" method="post" onsubmit="return confirm('Cancelar este agendamento?');">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="acao" value="cancelar">
                                                    <input type="hidden" name="id_agendamento" value="<?php echo (int) $agendamento['id']; ?>">
                                                    <button type="submit" class="vac-botao-mini vac-botao-cancelar">Cancelar</button>
                                                </form>
                                            </div>
                                        <?php else: ?><span class="vac-acao-finalizada">—</span><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$agendamentos): ?><tr>
                                    <td colspan="6" class="vac-vazio">Nenhum agendamento cadastrado. Use “Agendar vacinação” para incluir o primeiro.</td>
                                </tr><?php endif; ?>
                            <tr id="semAgendamentoPesquisa" hidden>
                                <td colspan="6" class="vac-vazio">Nenhum agendamento corresponde à pesquisa.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php if (count($agendamentos) >= 100): ?><p class="vac-nota-listagem">Exibindo os 100 agendamentos mais relevantes.</p><?php endif; ?>
            </section>

            <section class="vac-painel">
                <div class="vac-painel-cabecalho">
                    <div>
                        <h2>Histórico de aplicações</h2>
                    </div>
                </div>
                <div class="vac-tabela-container">
                    <table class="vac-tabela">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Animal</th>
                                <th>Vacina</th>
                                <th>Quantidade</th>
                                <th>Via</th>
                                <th>Próxima dose</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historicoAplicacoes as $aplicacao): ?>
                                <tr>
                                    <td><?php echo vacinaDataBR($aplicacao['data_aplicacao']); ?></td>
                                    <td><strong><?php echo htmlspecialchars(trim((string) ($aplicacao['nome_animal'] ?? '')) !== '' ? $aplicacao['nome_animal'] : 'Animal sem nome', ENT_QUOTES, 'UTF-8'); ?></strong><small>Brinco: <?php echo htmlspecialchars($aplicacao['brinco'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                    <td><?php echo htmlspecialchars($aplicacao['nome_vacina'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo number_format((float) ($aplicacao['quant_aplicada'] ?? 0), 2, ',', '.'); ?> <?php echo htmlspecialchars((string) ($aplicacao['unidade_medida'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <?php
                                        $viasAplicacao = [
                                            'IM' => 'Intramuscular',
                                            'SC' => 'Subcutânea',
                                            'IV' => 'Intravenosa',
                                            'ID' => 'Intradérmica'
                                        ];

                                        echo $viasAplicacao[$aplicacao['via_aplicacao']] ?? 'Não informado';
                                        ?>
                                    </td>
                                    <td><?php echo vacinaDataBR($aplicacao['proxima_dose'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$historicoAplicacoes): ?><tr>
                                    <td colspan="6" class="vac-vazio">Nenhuma aplicação registrada na tabela vacinacao.</td>
                                </tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>
        </main>

        <div class="vac-modal-overlay" id="modalCadastrarVacina" aria-hidden="true">
            <section class="vac-modal" role="dialog" aria-modal="true" aria-labelledby="tituloModalVacina">
                <div class="vac-modal-cabecalho">
                    <div>
                        <h2 id="tituloModalVacina">Cadastrar vacina</h2>

                    </div><button type="button" class="vac-modal-fechar" data-fechar-modal aria-label="Fechar">&times;</button>
                </div>
                <form action="<?php echo BASE_URL; ?>/controller/vacinacao.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="acao" value="cadastrar_vacina">
                    <div class="vac-modal-corpo">
                        <div class="vac-campo"><label for="vacinaNome">Nome da vacina *</label><input type="text" id="vacinaNome" name="nome" maxlength="100" required placeholder="Ex.: Clostridioses"></div>
                        <div class="vac-form-grid">
                            <div class="vac-campo"><label for="vacinaEstoque">Estoque inicial *</label><input type="number" id="vacinaEstoque" name="estoque_atual" min="0" step="0.01" value="0" required></div>
                            <div class="vac-campo"><label for="vacinaUnidade">Unidade de estoque *</label><select id="vacinaUnidade" name="unidade_medida" required>
                                    <option value="doses">Doses</option>
                                    <option value="frascos">Frascos</option>
                                </select></div>
                            <div class="vac-campo"><label for="vacinaMinimo">Estoque mínimo *</label><input type="number" id="vacinaMinimo" name="estoque_minimo" min="0" step="0.01" value="5" required></div>
                        </div>

                    </div>
                    <div class="vac-modal-rodape"><button type="button" class="vac-botao vac-botao-secundario" data-fechar-modal>Cancelar</button><button type="submit" class="vac-botao vac-botao-principal">Salvar vacina</button></div>
                </form>
            </section>
        </div>

        <div class="vac-modal-overlay" id="modalAgendamento" aria-hidden="true">
            <section class="vac-modal" role="dialog" aria-modal="true" aria-labelledby="tituloModalAgendamento">
                <div class="vac-modal-cabecalho">
                    <div>
                        <h2 id="tituloModalAgendamento">Agendar vacinação</h2>

                    </div><button type="button" class="vac-modal-fechar" data-fechar-modal aria-label="Fechar">&times;</button>
                </div>
                <form action="<?php echo BASE_URL; ?>/controller/vacinacao.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="acao" value="agendar">
                    <div class="vac-modal-corpo">
                        <?php if (!$animais): ?><p class="vac-aviso-form">Não há bovinos ativos e vivos cadastrados para agendar. Cadastre ou ative um animal primeiro.</p><?php endif; ?>
                        <?php if (!$vacinas): ?><p class="vac-aviso-form">Não há vacinas no catálogo. Cadastre uma vacina primeiro.</p><?php endif; ?>
                        <div class="vac-campo"><label for="agendaAnimal">Animal *</label><select id="agendaAnimal" name="id_bovino" required <?php echo !$animais ? 'disabled' : ''; ?>>
                                <option value="">Selecione o animal</option><?php foreach ($animais as $animal): ?><option value="<?php echo (int) $animal['id']; ?>"><?php echo htmlspecialchars(trim((string) ($animal['nome'] ?? '')) !== '' ? $animal['nome'] : 'Animal sem nome', ENT_QUOTES, 'UTF-8'); ?> — <?php echo htmlspecialchars($animal['brinco'], ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="vac-campo"><label for="agendaVacina">Vacina *</label><select id="agendaVacina" name="id_vacina" required <?php echo !$vacinas ? 'disabled' : ''; ?>>
                                <option value="">Selecione a vacina</option><?php foreach ($vacinas as $vacina): ?><option value="<?php echo (int) $vacina['id']; ?>"><?php echo htmlspecialchars($vacina['nome'], ENT_QUOTES, 'UTF-8'); ?> — saldo: <?php echo number_format((float) $vacina['estoque_atual'], 2, ',', '.'); ?> <?php echo htmlspecialchars($vacina['unidade_medida'], ENT_QUOTES, 'UTF-8'); ?></option><?php endforeach; ?>
                            </select></div>
                        <div class="vac-form-grid">
                            <div class="vac-campo"><label for="agendaData">Dia *</label><input type="date" id="agendaData" name="data_agendada" min="<?php echo date('Y-m-d'); ?>" value="<?php echo date('Y-m-d'); ?>" required></div>
                            <div class="vac-campo"><label for="agendaHora">Horário *</label><input type="time" id="agendaHora" name="horario" value="08:00" required></div>
                            <div class="vac-campo"><label for="agendaVia">Via de aplicação *</label><select id="agendaVia" name="via_aplicacao" required>
                                    <option value="SC">Subcutânea (SC)</option>
                                    <option value="IM">Intramuscular (IM)</option>
                                    <option value="IV">Intravenosa (IV)</option>
                                    <option value="ID">Intradérmica (ID)</option>
                                </select></div>
                            <div class="vac-campo"><label for="agendaLocal">Local de aplicação *</label><select id="agendaLocal" name="local_aplicacao" required>
                                    <option value="pescoco">Pescoço</option>
                                    <option value="garupa">Garupa</option>
                                    <option value="axilar">Axilar</option>
                                    <option value="outro">Outro</option>
                                </select></div>
                            <div class="vac-campo"><label for="agendaLote">Lote da vacina</label><input type="text" id="agendaLote" name="lote_vacina" maxlength="100" placeholder="Identificação do lote"></div>
                            <div class="vac-campo"><label for="agendaConsumoEstoque">Quantidade retirada do estoque *</label><input type="number" id="agendaConsumoEstoque" name="quantidade_estoque" min="0.01" step="0.01" value="1" required><small>Na unidade cadastrada no estoque: doses ou frascos.</small></div>
                            <div class="vac-campo"><label for="agendaQuantidadeAplicada">Quantidade aplicada *</label><input type="number" id="agendaQuantidadeAplicada" name="quant_aplicada" min="0.01" step="0.01" value="1" required></div>
                            <div class="vac-campo"><label for="agendaUnidadeAplicada">Unidade aplicada *</label><select id="agendaUnidadeAplicada" name="unidade_medida_aplicada" required>
                                    <option value="dose">Dose</option>
                                    <option value="ml">ml</option>
                                </select></div>
                            <div class="vac-campo"><label for="agendaProximaDose">Próxima dose</label><input type="date" id="agendaProximaDose" name="proxima_dose" min="<?php echo date('Y-m-d'); ?>"></div>
                        </div>
                        <div class="vac-campo"><label for="agendaObservacoes">Observações</label><textarea id="agendaObservacoes" name="observacoes" rows="3" maxlength="2000" placeholder="Ex.: reforço, orientação do veterinário..."></textarea></div>
                    </div>
                    <div class="vac-modal-rodape"><button type="button" class="vac-botao vac-botao-secundario" data-fechar-modal>Cancelar</button><button type="submit" class="vac-botao vac-botao-principal" <?php echo (!$animais || !$vacinas) ? 'disabled' : ''; ?>>Salvar agendamento</button></div>
                </form>
            </section>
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