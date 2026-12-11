<?php
// Valida e armazena imagem enviada pelo administrador.
function salvarImagemProduto($arquivo) {
    if (!isset($arquivo) || $arquivo['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($arquivo['error'] !== UPLOAD_ERR_OK || $arquivo['size'] > 4 * 1024 * 1024) return false;
    $info = @getimagesize($arquivo['tmp_name']);
    if (!$info || !in_array($info['mime'], ['image/jpeg','image/png','image/webp'], true)) return false;
    $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']];
    $dir = dirname(__DIR__) . '/uploads/produtos';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) return false;
    $nome = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($arquivo['tmp_name'], $dir . '/' . $nome)) return false;
    return 'uploads/produtos/' . $nome;
}

function removerImagemProduto(?string $caminho): void {
    if ($caminho !== null && preg_match('~^uploads/produtos/[a-f0-9]{32}\.(jpg|png|webp)$~D', $caminho)) {
        $arquivo = dirname(__DIR__) . '/' . $caminho;
        if (is_file($arquivo) && !unlink($arquivo)) {
            error_log('InCart: não foi possível remover uma imagem antiga.');
        }
    }
}
