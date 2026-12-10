<?php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/view/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/view/vacinacao.php');
    exit;
}

$tokenRecebido = (string) ($_POST['csrf_token'] ?? '');
$tokenAtual = function_exists('generateCsrfToken') ? (string) generateCsrfToken() : '';
if ($tokenAtual === '' || $tokenRecebido === '' || !hash_equals($tokenAtual, $tokenRecebido)) {
    header('Location: ' . BASE_URL . '/view/vacinacao.php?msg=' . urlencode('Sessão expirada. Atualize a página e tente novamente.') . '&tipo=erro');
    exit;
}

$conn = get_db_connection();
$usuarioId = (int) get_current_user_id();
$acao = (string) ($_POST['acao'] ?? '');
$mensagem = 'Não foi possível concluir a operação.';
$tipoMensagem = 'erro';

try {
    if ($acao === 'cadastrar_vacina') {
        $nome = trim((string) ($_POST['nome'] ?? ''));
        $unidade = (string) ($_POST['unidade_medida'] ?? 'doses');
        $estoqueInicial = filter_var($_POST['estoque_atual'] ?? null, FILTER_VALIDATE_FLOAT);
        $estoqueMinimo = filter_var($_POST['estoque_minimo'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($nome === '' || mb_strlen($nome) > 100) {
            throw new RuntimeException('Informe um nome de vacina com até 100 caracteres.');
        }
        if (!in_array($unidade, ['doses', 'frascos'], true)) {
            throw new RuntimeException('Selecione doses ou frascos como unidade do estoque.');
        }
        if ($estoqueInicial === false || $estoqueInicial < 0 || $estoqueMinimo === false || $estoqueMinimo < 0) {
            throw new RuntimeException('Informe valores de estoque válidos.');
        }

        $stmtCategoria = $conn->prepare("SELECT id FROM categorias_estoque WHERE nome = ? LIMIT 1");
        $stmtCategoria->execute(['Medicamentos e Vacinas']);
        $categoriaId = $stmtCategoria->fetchColumn();
        if (!$categoriaId) {
            throw new RuntimeException('A categoria “Medicamentos e Vacinas” não foi encontrada em categorias_estoque.');
        }

        $conn->beginTransaction();
        $stmtProduto = $conn->prepare("INSERT INTO produtos
            (id_usuario, id_categoria, nome, quantidade, unidade_medida, estoque_minimo, estoque_atual)
            VALUES (?, ?, ?, 0, ?, ?, ?)");
        $stmtProduto->execute([$usuarioId, (int) $categoriaId, $nome, $unidade, $estoqueMinimo, $estoqueInicial]);
        $produtoId = (int) $conn->lastInsertId();

        if ($estoqueInicial > 0) {
            $stmtMov = $conn->prepare("INSERT INTO movimentacao_estoque
                (id_produto, id_usuario, tipo_movimentacao, quantidade, observacoes)
                VALUES (?, ?, 'entrada', ?, ?)");
            $stmtMov->execute([$produtoId, $usuarioId, $estoqueInicial, 'Estoque inicial cadastrado junto com a vacina.']);
        }

        $conn->commit();
        $mensagem = 'Vacina cadastrada no catálogo de produtos e no estoque.';
        $tipoMensagem = 'sucesso';

    } elseif ($acao === 'agendar') {
        $animalId = filter_var($_POST['id_bovino'] ?? null, FILTER_VALIDATE_INT);
        $produtoId = filter_var($_POST['id_vacina'] ?? null, FILTER_VALIDATE_INT);
        $data = (string) ($_POST['data_agendada'] ?? '');
        $horario = (string) ($_POST['horario'] ?? '');
        $via = (string) ($_POST['via_aplicacao'] ?? 'SC');
        $localAplicacao = (string) ($_POST['local_aplicacao'] ?? 'outro');
        $loteVacina = trim((string) ($_POST['lote_vacina'] ?? ''));
        $quantidadeEstoque = filter_var($_POST['quantidade_estoque'] ?? null, FILTER_VALIDATE_FLOAT);
        $quantidadeAplicada = filter_var($_POST['quant_aplicada'] ?? null, FILTER_VALIDATE_FLOAT);
        $unidadeAplicada = (string) ($_POST['unidade_medida_aplicada'] ?? 'dose');
        $proximaDose = trim((string) ($_POST['proxima_dose'] ?? ''));
        $observacoes = trim((string) ($_POST['observacoes'] ?? ''));

        $dataObj = DateTime::createFromFormat('!Y-m-d', $data);
        $dataValida = $dataObj && $dataObj->format('Y-m-d') === $data;
        if (!$animalId || !$produtoId || !$dataValida || $data < date('Y-m-d')) {
            throw new RuntimeException('Selecione um animal, uma vacina e uma data de hoje ou futura.');
        }
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horario)) {
            throw new RuntimeException('Informe um horário válido.');
        }
        if (!in_array($via, ['IM', 'SC', 'IV', 'ID'], true)) {
            throw new RuntimeException('Selecione uma via de aplicação válida.');
        }
        if (!in_array($localAplicacao, ['pescoco', 'garupa', 'axilar', 'outro'], true)) {
            throw new RuntimeException('Selecione um local de aplicação válido.');
        }
        if (!in_array($unidadeAplicada, ['ml', 'dose'], true)) {
            throw new RuntimeException('Selecione ml ou dose para a quantidade aplicada.');
        }
        if ($quantidadeEstoque === false || $quantidadeEstoque <= 0 || $quantidadeAplicada === false || $quantidadeAplicada <= 0) {
            throw new RuntimeException('As quantidades de estoque e aplicação devem ser maiores que zero.');
        }
        if ($proximaDose !== '') {
            $proximaDoseObj = DateTime::createFromFormat('!Y-m-d', $proximaDose);
            if (!$proximaDoseObj || $proximaDoseObj->format('Y-m-d') !== $proximaDose || $proximaDose <= $data) {
                throw new RuntimeException('A próxima dose deve ter uma data válida posterior ao agendamento atual.');
            }
        }

        $stmtValida = $conn->prepare("SELECT p.id, p.nome, p.estoque_atual
            FROM produtos p
            INNER JOIN categorias_estoque ce ON ce.id = p.id_categoria
            INNER JOIN bovinos b ON b.id = ? AND b.id_usuario = p.id_usuario
            WHERE p.id = ? AND p.id_usuario = ?
              AND ce.nome = 'Medicamentos e Vacinas'
              AND b.ativo = 1 AND b.estado = 'vivo'
              AND p.ativo = 1
            LIMIT 1");
        $stmtValida->execute([$animalId, $produtoId, $usuarioId]);
        $valida = $stmtValida->fetch(PDO::FETCH_ASSOC);
        if (!$valida) {
            throw new RuntimeException('O animal ou a vacina selecionada não está disponível para este usuário.');
        }
        if ((float) $valida['estoque_atual'] + 0.00001 < $quantidadeEstoque) {
            throw new RuntimeException('O estoque atual é insuficiente para a quantidade prevista para esta aplicação.');
        }

        $titulo = 'Vacinação: ' . $valida['nome'];
        $stmt = $conn->prepare("INSERT INTO agenda
            (id_bovino, id_usuario, titulo, tipo_agenda, data_agenda, descricao, horario,
             id_produto_vacina, via_aplicacao, status_vacinacao, quantidade_estoque,
             quant_aplicada_prevista, unidade_medida_prevista, proxima_dose,
             lote_vacina, local_aplicacao, concluido)
            VALUES (?, ?, ?, 'vacinacao', ?, ?, ?, ?, ?, 'pendente', ?, ?, ?, ?, ?, ?, 0)");
        $stmt->execute([
            $animalId,
            $usuarioId,
            $titulo,
            $data,
            $observacoes !== '' ? $observacoes : null,
            $horario . ':00',
            $produtoId,
            $via,
            $quantidadeEstoque,
            $quantidadeAplicada,
            $unidadeAplicada,
            $proximaDose !== '' ? $proximaDose : null,
            $loteVacina !== '' ? $loteVacina : null,
            $localAplicacao
        ]);

        $mensagem = 'Vacinação agendada com sucesso na agenda da propriedade.';
        $tipoMensagem = 'sucesso';

    } elseif ($acao === 'aplicar') {
        $agendamentoId = filter_var($_POST['id_agendamento'] ?? null, FILTER_VALIDATE_INT);
        if (!$agendamentoId) {
            throw new RuntimeException('Agendamento inválido.');
        }

        $conn->beginTransaction();
        $stmt = $conn->prepare("SELECT a.id, a.id_bovino, a.id_produto_vacina, a.data_agenda, a.horario, a.via_aplicacao,
                a.local_aplicacao, a.lote_vacina, a.proxima_dose,
                a.quantidade_estoque, a.quant_aplicada_prevista, a.unidade_medida_prevista,
                a.descricao AS observacoes, a.status_vacinacao AS status,
                p.id AS produto_id, p.nome AS nome_vacina, p.estoque_atual
            FROM agenda a
            INNER JOIN produtos p ON p.id = a.id_produto_vacina
            INNER JOIN categorias_estoque ce ON ce.id = p.id_categoria
            WHERE a.id = ? AND a.id_usuario = ? AND a.tipo_agenda = 'vacinacao'
              AND p.id_usuario = ? AND p.ativo = 1 AND ce.nome = 'Medicamentos e Vacinas'
            FOR UPDATE");
        $stmt->execute([$agendamentoId, $usuarioId, $usuarioId]);
        $agendamento = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$agendamento || $agendamento['status'] !== 'pendente') {
            throw new RuntimeException('Esse agendamento não existe ou já foi finalizado.');
        }
        if ($agendamento['data_agenda'] > date('Y-m-d')) {
            throw new RuntimeException('A data agendada ainda não chegou. A aplicação não pode ser registrada antes do dia previsto.');
        }
        $consumoEstoque = (float) $agendamento['quantidade_estoque'];
        $saldo = (float) $agendamento['estoque_atual'];
        if ($saldo + 0.00001 < $consumoEstoque) {
            throw new RuntimeException('Estoque insuficiente para registrar a aplicação dessa vacina.');
        }

        $stmtSaldo = $conn->prepare("UPDATE produtos SET estoque_atual = estoque_atual - ?
            WHERE id = ? AND id_usuario = ? AND ativo = 1 AND estoque_atual >= ?");
        $stmtSaldo->execute([$consumoEstoque, (int) $agendamento['produto_id'], $usuarioId, $consumoEstoque]);
        if ($stmtSaldo->rowCount() !== 1) {
            throw new RuntimeException('Não foi possível baixar o estoque. Atualize a página e tente novamente.');
        }

        $obsHistorico = trim((string) ($agendamento['observacoes'] ?? ''));
        $obsHistorico = ($obsHistorico !== '' ? $obsHistorico . ' ' : '') . 'Aplicação registrada pelo agendamento #' . $agendamentoId . '.';

        // Registra a aplicação na tabela vacinacao que já existe no banco do projeto.
        $stmtAplicacao = $conn->prepare("INSERT INTO vacinacao
            (id_bovino, id_usuario, nome_vacina, data_aplicacao, proxima_dose, lote,
             local_aplicacao, via_aplicacao, quant_aplicada, unidade_medida, observacoes)
            VALUES (?, ?, ?, CURDATE(), ?, ?, ?, ?, ?, ?, ?)");
        $stmtAplicacao->execute([
            (int) $agendamento['id_bovino'],
            $usuarioId,
            $agendamento['nome_vacina'],
            $agendamento['proxima_dose'],
            $agendamento['lote_vacina'],
            $agendamento['local_aplicacao'],
            $agendamento['via_aplicacao'],
            $agendamento['quant_aplicada_prevista'],
            $agendamento['unidade_medida_prevista'],
            $obsHistorico
        ]);

        // Se houver proxima dose, cria o proximo compromisso na agenda existente.
        if (!empty($agendamento['proxima_dose'])) {
            $stmtDuplicidade = $conn->prepare("SELECT COUNT(*)
                FROM agenda
                WHERE id_usuario = ? AND id_bovino = ? AND id_produto_vacina = ?
                  AND data_agenda = ? AND status_vacinacao = 'pendente'");
            $stmtDuplicidade->execute([
                $usuarioId,
                (int) $agendamento['id_bovino'],
                (int) $agendamento['id_produto_vacina'],
                $agendamento['proxima_dose']
            ]);

            if ((int) $stmtDuplicidade->fetchColumn() === 0) {
                $stmtProxima = $conn->prepare("INSERT INTO agenda
                    (id_bovino, id_usuario, titulo, tipo_agenda, data_agenda, descricao, horario,
                     id_produto_vacina, via_aplicacao, local_aplicacao, lote_vacina,
                     quantidade_estoque, quant_aplicada_prevista, unidade_medida_prevista,
                     proxima_dose, status_vacinacao, concluido)
                    VALUES (?, ?, ?, 'vacinacao', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, 'pendente', 0)");
                $stmtProxima->execute([
                    (int) $agendamento['id_bovino'],
                    $usuarioId,
                    'Próxima dose: ' . $agendamento['nome_vacina'],
                    $agendamento['proxima_dose'],
                    'Dose de reforço gerada automaticamente após a aplicação anterior.',
                    $agendamento['horario'],
                    (int) $agendamento['id_produto_vacina'],
                    $agendamento['via_aplicacao'],
                    $agendamento['local_aplicacao'],
                    $agendamento['lote_vacina'],
                    $consumoEstoque,
                    $agendamento['quant_aplicada_prevista'],
                    $agendamento['unidade_medida_prevista']
                ]);
            }
        }

        $stmtMov = $conn->prepare("INSERT INTO movimentacao_estoque
            (id_produto, id_usuario, tipo_movimentacao, quantidade, observacoes)
            VALUES (?, ?, 'saida', ?, ?)");
        $stmtMov->execute([
            (int) $agendamento['produto_id'],
            $usuarioId,
            $consumoEstoque,
            'Baixa automática por aplicação de vacina no agendamento #' . $agendamentoId . '.'
        ]);

        $stmtConcluir = $conn->prepare("UPDATE agenda
            SET status_vacinacao = 'aplicada', concluido = 1, data_conclusao = CURDATE()
            WHERE id = ? AND id_usuario = ? AND status_vacinacao = 'pendente'");
        $stmtConcluir->execute([$agendamentoId, $usuarioId]);
        if ($stmtConcluir->rowCount() !== 1) {
            throw new RuntimeException('Não foi possível finalizar o agendamento.');
        }

        $conn->commit();
        $mensagem = 'Aplicação registrada na sua tabela vacinacao e o saldo do estoque foi atualizado.';
        $tipoMensagem = 'sucesso';

    } elseif ($acao === 'cancelar') {
        $agendamentoId = filter_var($_POST['id_agendamento'] ?? null, FILTER_VALIDATE_INT);
        if (!$agendamentoId) {
            throw new RuntimeException('Agendamento inválido.');
        }
        $stmt = $conn->prepare("UPDATE agenda SET status_vacinacao = 'cancelada', concluido = 1, data_conclusao = CURDATE()
            WHERE id = ? AND id_usuario = ? AND tipo_agenda = 'vacinacao' AND status_vacinacao = 'pendente'");
        $stmt->execute([$agendamentoId, $usuarioId]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('O agendamento não foi encontrado ou já foi finalizado.');
        }
        $mensagem = 'Agendamento cancelado.';
        $tipoMensagem = 'sucesso';

    } else {
        throw new RuntimeException('Ação não reconhecida.');
    }
} catch (Throwable $e) {
    if ($conn instanceof PDO && $conn->inTransaction()) {
        $conn->rollBack();
    }
    $mensagem = $e instanceof RuntimeException ? $e->getMessage() : 'Ocorreu um erro ao salvar. Confira se executou a migração SQL, se a tabela vacinacao existente possui id AUTO_INCREMENT/PRIMARY KEY e se os nomes das colunas do banco correspondem ao schema do Minus.';
    $tipoMensagem = 'erro';
}

header('Location: ' . BASE_URL . '/view/vacinacao.php?msg=' . urlencode($mensagem) . '&tipo=' . urlencode($tipoMensagem));
exit;
