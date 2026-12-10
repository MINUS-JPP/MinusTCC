<?php
/**
 * Resolve a foto de perfil gravada pelo controller/atualizar_perfil.php.
 * Somente imagens existentes na pasta gerenciada pelo sistema são exibidas.
 */
function minusFotoPerfilUrl(?string $foto): string
{
    $foto = trim((string) $foto);
    if ($foto === '') {
        return '';
    }

    $foto = str_replace('\\', '/', $foto);
    $nomeArquivo = basename(parse_url($foto, PHP_URL_PATH) ?: '');

    if (!preg_match('/^[a-zA-Z0-9_-]+\.(?:jpg|jpeg|png|webp)$/i', $nomeArquivo)) {
        return '';
    }

    $caminho = dirname(__DIR__, 2) . '/public/uploads/perfil/' . $nomeArquivo;
    if (!is_file($caminho)) {
        return '';
    }

    return rtrim(BASE_URL, '/') . '/public/uploads/perfil/' . rawurlencode($nomeArquivo);
}
