<?php
// Salve este arquivo em: controller/atualizar_perfil.php
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/view/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método não permitido.');
}

// Retorna à página de origem somente se ela estiver dentro do próprio sistema.
$voltar = rtrim(BASE_URL, '/') . '/index.php';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if ($referer !== '') {
    $partes = parse_url($referer);
    $hostOrigem = strtolower((string) ($partes['host'] ?? ''));
    $hostAtual = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $hostAtual = explode(':', $hostAtual)[0];
    $caminho = (string) ($partes['path'] ?? '');
    $basePath = (string) (parse_url(BASE_URL, PHP_URL_PATH) ?: '');
    $basePath = rtrim($basePath, '/');
    if ($hostOrigem === $hostAtual &&
        ($basePath === '' || $caminho === $basePath || str_starts_with($caminho, $basePath . '/')) &&
        str_ends_with($caminho, '.php')) {
        $voltar = $caminho;
    }
}

function voltarPerfil(string $url, string $tipo, string $mensagem): never
{
    $_SESSION['mensagem_perfil'] = [
        'tipo' => $tipo,
        'texto' => $mensagem,
    ];
    header('Location: ' . $url . (str_contains($url, '?') ? '&' : '?') . 'perfil=' . rawurlencode($tipo));
    exit;
}

$csrfEnviado = $_POST['csrf_token'] ?? '';
$csrfSessao = $_SESSION['csrf_token'] ?? '';
if (!is_string($csrfEnviado) || !is_string($csrfSessao) ||
    $csrfSessao === '' || !hash_equals($csrfSessao, $csrfEnviado)) {
    voltarPerfil($voltar, 'erro', 'Sessão expirada ou formulário inválido. Atualize a página e tente novamente.');
}

$usuarioId = (int) get_current_user_id();
$conn = get_db_connection();

try {
    $stmt = $conn->prepare('SELECT id, cpf, senha, foto FROM usuario WHERE id = ? LIMIT 1');
    $stmt->execute([$usuarioId]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$usuario) {
        voltarPerfil($voltar, 'erro', 'Usuário não encontrado.');
    }

    $nome = trim((string) ($_POST['nome'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $cpfInformado = preg_replace('/\D+/', '', (string) ($_POST['cpf'] ?? ''));
    $cpf = $cpfInformado !== '' ? $cpfInformado : (string) $usuario['cpf'];
    $telefone = trim((string) ($_POST['telefone'] ?? ''));

    if ($nome === '' || mb_strlen($nome) > 100) {
        voltarPerfil($voltar, 'erro', 'Informe um nome válido (até 100 caracteres).');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        voltarPerfil($voltar, 'erro', 'Informe um e-mail válido.');
    }
   if (
    !preg_match('/^\d{11}$/', $cpf) ||
    !\Src\Validator::validate($cpf)
) {
    voltarPerfil(
        $voltar,
        'erro',
        'Informe um CPF válido.'
    );
}
    if (strlen($telefone) > 15) {
        voltarPerfil($voltar, 'erro', 'O telefone deve ter no máximo 15 caracteres.');
    }

    // O formulário antigo envia ******** quando a pessoa não pede alteração de senha.
    $senhaNova = (string) ($_POST['senha'] ?? '');
    $alterarSenha = $senhaNova !== '' && $senhaNova !== '********';
    $hashNova = null;
    if ($alterarSenha) {
        $senhaAtual = (string) ($_POST['senha_atual'] ?? '');
        if ($senhaAtual === '' || !password_verify($senhaAtual, (string) $usuario['senha'])) {
            voltarPerfil($voltar, 'erro', 'Para trocar a senha, informe corretamente a senha atual.');
        }
        if (strlen($senhaNova) < 12 || strlen($senhaNova) > 72) {
            voltarPerfil($voltar, 'erro', 'A nova senha deve ter entre 12 e 72 caracteres.');
        }
        $hashNova = password_hash($senhaNova, PASSWORD_DEFAULT);
        if ($hashNova === false) {
            throw new RuntimeException('Não foi possível proteger a senha.');
        }
    }

    // A foto é opcional e, quando não enviada, a anterior é mantida.
    $fotoNova = null;
    $arquivoCriado = null;
    $arquivo = $_FILES['foto'] ?? null;
    if (is_array($arquivo) && ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
            !is_uploaded_file((string) ($arquivo['tmp_name'] ?? ''))) {
            voltarPerfil($voltar, 'erro', 'Falha no envio da foto.');
        }
        if ((int) ($arquivo['size'] ?? 0) < 1 || (int) $arquivo['size'] > 3 * 1024 * 1024) {
            voltarPerfil($voltar, 'erro', 'A foto deve ter no máximo 3 MB.');
        }
        $tmp = (string) $arquivo['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        $formatos = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($formatos[$mime]) || @getimagesize($tmp) === false) {
            voltarPerfil($voltar, 'erro', 'Envie uma imagem JPG, PNG ou WEBP válida.');
        }
        $diretorio = dirname(__DIR__) . '/public/uploads/perfil';
        if (!is_dir($diretorio) && !mkdir($diretorio, 0755, true) && !is_dir($diretorio)) {
            throw new RuntimeException('Não foi possível criar a pasta de fotos.');
        }
        $nomeArquivo = bin2hex(random_bytes(16)) . '.' . $formatos[$mime];
        $arquivoCriado = $diretorio . '/' . $nomeArquivo;
        if (!move_uploaded_file($tmp, $arquivoCriado)) {
            throw new RuntimeException('Não foi possível salvar a foto.');
        }
        $fotoNova = 'public/uploads/perfil/' . $nomeArquivo;
    }

    $sql = 'UPDATE usuario SET nome = ?, email = ?, cpf = ?, telefone = ?';
    $parametros = [$nome, $email, $cpf, $telefone !== '' ? $telefone : null];
    if ($hashNova !== null) {
        $sql .= ', senha = ?';
        $parametros[] = $hashNova;
    }
    if ($fotoNova !== null) {
        $sql .= ', foto = ?';
        $parametros[] = $fotoNova;
    }
    $sql .= ' WHERE id = ?';
    $parametros[] = $usuarioId;

    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($parametros);
    } catch (Throwable $erro) {
        if ($arquivoCriado !== null && is_file($arquivoCriado)) {
            unlink($arquivoCriado);
        }
        throw $erro;
    }

    if ($fotoNova !== null && !empty($usuario['foto'])) {
        $antiga = (string) $usuario['foto'];
        // Remove apenas fotos geradas na pasta gerenciada por este script.
        if (preg_match('~^public/uploads/perfil/[a-f0-9]{32}\.(jpg|png|webp)$~', $antiga)) {
            $caminhoAntigo = dirname(__DIR__) . '/' . $antiga;
            if (is_file($caminhoAntigo)) {
                @unlink($caminhoAntigo);
            }
        }
    }

    voltarPerfil($voltar, 'sucesso', 'Perfil atualizado com sucesso!');
} catch (Throwable $erro) {
    error_log('Erro ao atualizar perfil: ' . $erro->getMessage());
    voltarPerfil($voltar, 'erro', 'Não foi possível atualizar o perfil. Confira os dados e tente novamente.');
}
