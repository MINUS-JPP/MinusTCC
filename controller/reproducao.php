<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/../model/Reproducao.php';

if (!is_logged_in()) {
    set_flash_message(
        'Sua sessão expirou. Entre novamente no sistema.',
        'danger'
    );

    redirect(BASE_URL . '/view/login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Método de requisição não permitido.');
}

if (!validateCsrfToken($_POST['csrf_token'] ?? null)) {
    set_flash_message(
        'Falha na validação de segurança. Atualize a página e tente novamente.',
        'danger'
    );

    redirect(BASE_URL . '/view/reproducao.php');
}

$acao = $_POST['acao'] ?? '';

$usuarioId = (int) get_current_user_id();

$conn = get_db_connection();

$reproducao = new Reproducao($conn);

if ($acao === 'criar_procedimento') {

    $idVaca = filter_var(
        $_POST['id_vaca'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $idTouro = ($_POST['id_touro'] ?? '') === ''
        ? null
        : filter_var(
            $_POST['id_touro'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

    $tipoProcedimento = $_POST['tipo_procedimento'] ?? '';

    $dataProcedimento = $_POST['data_procedimento'] ?? '';

    $observacoesRecebidas = $_POST['observacoes'] ?? '';

    $observacoes = is_string($observacoesRecebidas)
        ? trim($observacoesRecebidas)
        : '';

    if (!$idVaca) {
        set_flash_message(
            'Selecione uma vaca válida.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    if (
        ($_POST['id_touro'] ?? '') !== '' &&
        !$idTouro
    ) {
        set_flash_message(
            'Selecione um touro válido.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    if (!in_array(
        $tipoProcedimento,
        ['inseminacao', 'monta_natural'],
        true
    )) {
        set_flash_message(
            'Selecione um tipo de procedimento válido.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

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
        set_flash_message(
            'Informe uma data válida, que não seja futura.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    if (mb_strlen($observacoes, 'UTF-8') > 5000) {
        set_flash_message(
            'As observações devem ter no máximo 5.000 caracteres.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    $dados = [
        'id_vaca' => $idVaca,
        'id_touro' => $idTouro,
        'tipo_procedimento' => $tipoProcedimento,
        'data_procedimento' => $dataProcedimento,
        'observacoes' => $observacoes !== ''
            ? $observacoes
            : null
    ];

    try {

        $sucesso = $reproducao->criarProcedimento(
            $usuarioId,
            $dados
        );

        if (!$sucesso) {
            set_flash_message(
                'Não foi possível registrar o procedimento. Verifique se a vaca está disponível e se o touro pertence à sua propriedade.',
                'danger'
            );

            redirect(BASE_URL . '/view/reproducao.php');
        }

        set_flash_message(
            'Procedimento reprodutivo registrado com sucesso!',
            'success'
        );
    } catch (Throwable $e) {

        error_log(
            'Erro ao registrar procedimento reprodutivo: ' .
                $e->getMessage()
        );

        set_flash_message(
            'Ocorreu um erro ao registrar o procedimento. Tente novamente.',
            'danger'
        );
    }

    redirect(BASE_URL . '/view/reproducao.php');
    exit;
}



if ($acao === 'registrar_parto') {

    $idProcedimento = filter_var(
        $_POST['id_procedimento'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $idLote = filter_var(
        $_POST['id_lote'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $dataParto = $_POST['data_parto'] ?? '';

    $criasRecebidas = $_POST['crias'] ?? null;

    // Validação dos identificadores.
    if (!$idProcedimento || !$idLote) {

        set_flash_message(
            'Selecione um procedimento e um lote válidos.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    // Verifica a quantidade de crias informadas.
    if (
        !is_array($criasRecebidas) ||
        count($criasRecebidas) < 1 ||
        count($criasRecebidas) > 4
    ) {

        set_flash_message(
            'Informe de uma até quatro crias para registrar o parto.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    // Validação da data do parto.
    $data = is_string($dataParto)
        ? DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dataParto,
            new DateTimeZone('America/Sao_Paulo')
        )
        : false;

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

        set_flash_message(
            'Informe uma data de parto válida.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    // Organiza e valida os dados individuais das crias.
    $crias = [];

    foreach ($criasRecebidas as $cria) {

    if (!is_array($cria)) {
        set_flash_message(
            'Os dados das crias são inválidos.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    $brinco = $cria['brinco'] ?? '';
    $nome = $cria['nome'] ?? '';
    $raca = $cria['raca'] ?? '';
    $sexo = $cria['sexo'] ?? '';
    $localNascimento = $cria['local_nascimento'] ?? '';
    $pesoRecebido = $cria['peso_registrado'] ?? '';

    if (
        !is_string($brinco) ||
        !is_string($nome) ||
        !is_string($raca) ||
        !is_string($sexo) ||
        !is_string($localNascimento) ||
        !is_string($pesoRecebido)
    ) {
        set_flash_message(
            'Existem informações inválidas no cadastro das crias.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    $brinco = trim($brinco);
    $nome = trim($nome);
    $raca = trim($raca);
    $sexo = trim($sexo);
    $localNascimento = trim($localNascimento);
    $pesoRecebido = trim($pesoRecebido);

    if (
        $brinco === '' ||
        $raca === '' ||
        !in_array($sexo, ['masculino', 'feminino'], true) ||
        mb_strlen($brinco, 'UTF-8') > 100 ||
        mb_strlen($nome, 'UTF-8') > 100 ||
        mb_strlen($raca, 'UTF-8') > 100 ||
        mb_strlen($localNascimento, 'UTF-8') > 100
    ) {
        set_flash_message(
            'Confira o brinco, a raça e o sexo de todas as crias.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    if (
        $pesoRecebido === '' ||
        !is_numeric($pesoRecebido) ||
        !is_finite((float) $pesoRecebido) ||
        (float) $pesoRecebido <= 0 ||
        (float) $pesoRecebido > 999999.99
    ) {
        set_flash_message(
            'Informe um peso válido para todas as crias.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
        exit;
    }

    $crias[] = [
        'brinco' => $brinco,
        'nome' => $nome,
        'raca' => $raca,
        'sexo' => $sexo,
        'local_nascimento' => $localNascimento,
        'peso_registrado' => (float) $pesoRecebido
    ];
}

    // Prepara os dados para envio ao Model.
    $dados = [
        'id_procedimento' => $idProcedimento,
        'id_lote' => $idLote,
        'data_parto' => $dataParto,
        'crias' => $crias
    ];

    try {

        $sucesso = $reproducao->registrarParto(
            $usuarioId,
            $dados
        );

        if (!$sucesso) {

            set_flash_message(
                'Não foi possível registrar o parto. Verifique o procedimento, o lote e os brincos informados.',
                'danger'
            );

            redirect(BASE_URL . '/view/reproducao.php');
            exit;
        }

        set_flash_message(
            'Parto registrado e crias cadastradas com sucesso!',
            'success'
        );

    } catch (Throwable $e) {

        error_log(
            'Erro ao registrar parto: ' . $e->getMessage()
        );

        set_flash_message(
            'Ocorreu um erro ao registrar o parto. Tente novamente.',
            'danger'
        );
    }

    redirect(BASE_URL . '/view/reproducao.php');
    exit;
}

// Confirmar resultado de procedimento reprodutivo.
if ($acao === 'confirmar_procedimento') {

    $idProcedimento = filter_var(
        $_POST['id_procedimento'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $statusResultado = $_POST['status_resultado'] ?? '';
    $dataConfirmacao = $_POST['data_confirmacao'] ?? '';
    $metodoConfirmacao = $_POST['metodo_confirmacao'] ?? '';

    // Verifica o identificador do procedimento.
    if (!$idProcedimento) {

        set_flash_message(
            'Selecione um procedimento válido.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    // Verifica o resultado informado.
    if (!in_array(
        $statusResultado,
        ['sucesso', 'falha'],
        true
    )) {

        set_flash_message(
            'Informe um resultado válido para o diagnóstico.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    // Verifica o método utilizado no diagnóstico.
    if (!in_array(
        $metodoConfirmacao,
        ['ultrassom', 'palpacao', 'teste_quimico'],
        true
    )) {

        set_flash_message(
            'Selecione um método de confirmação válido.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    // Valida a data da confirmação.
    $data = is_string($dataConfirmacao)
        ? DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $dataConfirmacao,
            new DateTimeZone('America/Sao_Paulo')
        )
        : false;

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

        set_flash_message(
            'Informe uma data de confirmação válida.',
            'danger'
        );

        redirect(BASE_URL . '/view/reproducao.php');
    }

    // Organiza os dados para o Model.
    $dados = [
        'id_procedimento' => $idProcedimento,
        'status_resultado' => $statusResultado,
        'data_confirmacao' => $dataConfirmacao,
        'metodo_confirmacao' => $metodoConfirmacao
    ];
try {

    $resultado = $reproducao->confirmarProcedimento(
        $usuarioId,
        $dados
    );

    if (!$resultado['sucesso']) {

        set_flash_message(
            $resultado['mensagem'],
            'danger'
        );

    } else {

        set_flash_message(
            $resultado['mensagem'],
            'success'
        );
    }

} catch (Throwable $e) {

    error_log(
        'Erro ao confirmar procedimento reprodutivo: ' .
        $e->getMessage()
    );

    set_flash_message(
        'Erro interno ao registrar o diagnóstico. Consulte o log do PHP.',
        'danger'
    );
}

redirect(BASE_URL . '/view/reproducao.php');
exit;
}