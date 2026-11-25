<?php
// app/upload.php — upload de imagens de produtos (PHP procedural, sem POO).
// Segue o "Manual de Upload de Arquivos com PHP": confere $_FILES, tamanho,
// tipo MIME real (finfo), gera nome aleatório e usa move_uploaded_file().

if (!defined('INCART_UPLOAD')) {
define('INCART_UPLOAD', true);

// Limites e regras (mude aqui se quiser)
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);   // 5 MiB por imagem
define('UPLOAD_LADO_MAX', 1000);               // a imagem é reduzida para no máx. 1000 px
define('UPLOAD_PASTA', dirname(__DIR__) . '/uploads/produtos/');
define('UPLOAD_PREFIXO', 'uploads/produtos/');  // como o caminho fica salvo no banco

// Tipos aceitos (MIME real => extensão que o servidor vai usar)
function upload_tipos() {
    return [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
}

// Mensagem clara para cada código de erro do PHP (Atividade 2 do manual)
function upload_mensagem_erro($codigo) {
    switch ($codigo) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'A imagem é maior que o limite do servidor.';
        case UPLOAD_ERR_PARTIAL:
            return 'O envio foi interrompido. Tente de novo.';
        case UPLOAD_ERR_NO_TMP_DIR:
            return 'Pasta temporária do PHP não encontrada (upload_tmp_dir).';
        case UPLOAD_ERR_CANT_WRITE:
            return 'Não foi possível gravar a imagem no disco.';
        case UPLOAD_ERR_EXTENSION:
            return 'Uma extensão do PHP bloqueou o envio.';
        default:
            return 'Falha no envio da imagem (código ' . $codigo . ').';
    }
}

// Monta o array de um arquivo a partir de campos no formato imagem[ID]
// ($_FILES guarda esse caso de um jeito "invertido", por isso esta função).
function upload_arquivo_do_campo($campo, $chave) {
    if (!isset($_FILES[$campo]['error'][$chave])) {
        return null;
    }
    return [
        'name'     => $_FILES[$campo]['name'][$chave],
        'type'     => $_FILES[$campo]['type'][$chave],
        'tmp_name' => $_FILES[$campo]['tmp_name'][$chave],
        'error'    => $_FILES[$campo]['error'][$chave],
        'size'     => $_FILES[$campo]['size'][$chave],
    ];
}

// Registro simples dos envios (Atividade 4 do manual): data, nome gerado, bytes.
function upload_registrar($nome, $bytes) {
    $pasta = __DIR__ . '/logs/';
    if (!is_dir($pasta)) {
        @mkdir($pasta, 0755, true);
    }
    $linha = date('Y-m-d H:i:s') . ' | ' . $nome . ' | ' . (int) $bytes . " bytes\n";
    @file_put_contents($pasta . 'uploads.log', $linha, FILE_APPEND | LOCK_EX);
}

// Reduz e recomprime a imagem já salva. Isso diminui o peso (site mais rápido),
// corrige fotos de celular giradas e descarta qualquer dado escondido no arquivo.
// Se o GD não estiver ativo no PHP, simplesmente mantém o arquivo como está.
function upload_otimizar($caminho, $mime) {
    if (!function_exists('imagecreatetruecolor')) {
        return true;
    }

    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
        $img = @imagecreatefromjpeg($caminho);
    } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        $img = @imagecreatefrompng($caminho);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $img = @imagecreatefromwebp($caminho);
    } else {
        return true; // formato sem suporte no GD: mantém o original
    }

    if (!$img) {
        return false; // arquivo corrompido
    }

    // Foto de celular: aplica a rotação gravada no EXIF
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($caminho);
        $giro = $exif['Orientation'] ?? 1;
        $graus = [3 => 180, 6 => -90, 8 => 90][$giro] ?? 0;
        if ($graus !== 0) {
            $girada = imagerotate($img, $graus, 0);
            if ($girada) {
                $img = $girada;
            }
        }
    }

    $w = imagesx($img);
    $h = imagesy($img);
    $maior = max($w, $h);

    if ($maior > UPLOAD_LADO_MAX) {
        $escala = UPLOAD_LADO_MAX / $maior;
        $novo = imagescale($img, (int) round($w * $escala), (int) round($h * $escala));
        if ($novo) {
            $img = $novo;
        }
    }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($img, false);
        imagesavealpha($img, true);
    }

    if ($mime === 'image/jpeg') {
        $ok = imagejpeg($img, $caminho, 85);
    } elseif ($mime === 'image/png') {
        $ok = imagepng($img, $caminho, 7);
    } else {
        $ok = imagewebp($img, $caminho, 85);
    }

    return (bool) $ok;
}

// Função principal. Devolve:
//   null    -> nenhum arquivo foi escolhido (não é erro)
//   false   -> deu erro (a mensagem fica em $erro)
//   string  -> caminho salvo, ex.: "uploads/produtos/ab12....jpg"
function salvarImagemProduto($arquivo, &$erro) {
    $erro = '';

    if (!is_array($arquivo) || !isset($arquivo['error'])) {
        return null;
    }

    if ($arquivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $erro = upload_mensagem_erro($arquivo['error']);
        return false;
    }

    if ($arquivo['size'] <= 0 || $arquivo['size'] > UPLOAD_MAX_BYTES) {
        $erro = 'A imagem deve ter até ' . (UPLOAD_MAX_BYTES / 1024 / 1024) . ' MB.';
        return false;
    }

    $tipos = upload_tipos();

    $info = finfo_open(FILEINFO_MIME_TYPE);
    if ($info === false) {
        $erro = 'A verificação do arquivo falhou (extensão fileinfo desativada).';
        return false;
    }
    $mime = finfo_file($info, $arquivo['tmp_name']);
    finfo_close($info);

    if ($mime === false || !isset($tipos[$mime])) {
        $erro = 'Formato inválido: use JPG, PNG ou WEBP.';
        return false;
    }

    // Confirma que é mesmo uma imagem e evita "bombas" de tamanho
    $dim = @getimagesize($arquivo['tmp_name']);
    if ($dim === false || $dim[0] * $dim[1] > 24000000) {
        $erro = 'Imagem inválida ou grande demais (máx. 24 megapixels).';
        return false;
    }

    if (!is_dir(UPLOAD_PASTA)) {
        if (!mkdir(UPLOAD_PASTA, 0755, true)) {
            $erro = 'Não foi possível criar a pasta uploads/produtos.';
            return false;
        }
    }

    // Nome criado pelo servidor: nunca usamos o nome que veio do navegador
    $nomeNovo = bin2hex(random_bytes(16)) . '.' . $tipos[$mime];
    $destino = UPLOAD_PASTA . $nomeNovo;

    if (!move_uploaded_file($arquivo['tmp_name'], $destino)) {
        $erro = 'Erro ao mover a imagem para a pasta uploads (confira as permissões).';
        return false;
    }

    if (!upload_otimizar($destino, $mime)) {
        @unlink($destino);
        $erro = 'Não foi possível processar essa imagem. Tente outro arquivo.';
        return false;
    }

    clearstatcache(true, $destino);
    upload_registrar($nomeNovo, filesize($destino));

    return UPLOAD_PREFIXO . $nomeNovo;
}

// Apaga uma imagem antiga. Só mexe em arquivos que o próprio sistema criou
// (nome de 32 letras/números dentro de uploads/produtos).
function apagarImagemProduto($caminho) {
    if (!is_string($caminho)) {
        return;
    }
    if (preg_match('#^uploads/produtos/[a-f0-9]{32}\.(jpg|png|webp)$#', $caminho)) {
        $arquivo = dirname(__DIR__) . '/' . $caminho;
        if (is_file($arquivo)) {
            @unlink($arquivo);
        }
    }
}

} // fim INCART_UPLOAD
