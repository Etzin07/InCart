<?php
// app/email.php — envio de e-mails com PHPMailer (Método B do manual de XAMPP).
//
// Requisitos (uma vez só):
//   1) composer install            (na pasta do projeto; cria a pasta vendor)
//   2) copiar config/smtp.exemplo.php para C:\xampp\config\smtp.php
//      (FORA do htdocs) e colocar o Gmail + senha de aplicativo.
//
// Se algo disso faltar, a loja continua funcionando: o e-mail só não sai e o
// motivo fica registrado em app/logs/email.log.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/layout.php';

if (!defined('INCART_EMAIL')) {
define('INCART_EMAIL', true);

// Procura o smtp.php fora do htdocs. Ordem: variável de ambiente, C:/xampp/config,
// e a pasta "config" ao lado do htdocs (funciona também em outras instalações).
function email_config() {
    $candidatos = [
        getenv('INCART_SMTP_CONFIG') ?: '',
        'C:/xampp/config/smtp.php',
        dirname(__DIR__, 3) . '/config/smtp.php',
    ];
    foreach ($candidatos as $arquivo) {
        if ($arquivo !== '' && is_file($arquivo)) {
            $config = require $arquivo;
            if (is_array($config) && !empty($config['usuario'])) {
                return $config;
            }
        }
    }
    return null;
}

function email_log($texto) {
    $pasta = __DIR__ . '/logs/';
    if (!is_dir($pasta)) {
        @mkdir($pasta, 0755, true);
    }
    // nunca gravamos senha nem conteúdo da mensagem, só o resultado
    @file_put_contents($pasta . 'email.log', date('Y-m-d H:i:s') . ' | ' . $texto . "\n", FILE_APPEND | LOCK_EX);
}

// Método A: mail() do PHP. Exige configurar php.ini e sendmail.ini (manual de XAMPP, seção 03).
// mail() devolver true NÃO prova que o e-mail chegou: veja C:\xampp\sendmail\error.log.
function email_via_mail($para, $nomePara, $assunto, $html, $config, &$erro) {
    $de = $config['usuario'] ?? ini_get('sendmail_from');
    if (!$de || !filter_var($de, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Sem remetente: defina sendmail_from no php.ini ou crie o smtp.php com "usuario".';
        email_log('FALHA (mail) para ' . $para . ' | ' . $erro);
        return false;
    }

    $nomeLoja = preg_replace('/[\r\n"]/', '', $config['remetente'] ?? 'InCart');
    $cabecalhos = "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . 'From: =?UTF-8?B?' . base64_encode($nomeLoja) . '?= <' . $de . ">\r\n"
        . 'Reply-To: ' . $de . "\r\n";

    $assuntoCodificado = '=?UTF-8?B?' . base64_encode(preg_replace('/[\r\n]/', ' ', $assunto)) . '?=';

    if (@mail($para, $assuntoCodificado, $html, $cabecalhos)) {
        email_log('OK (mail) para ' . $para . ' | ' . $assunto);
        return true;
    }

    $erro = 'A função mail() falhou. Confira php.ini (sendmail_path) e sendmail.ini, ou instale o PHPMailer.';
    email_log('FALHA (mail) para ' . $para . ' | ' . $erro);
    return false;
}

// Envia um e-mail HTML. Devolve true/false; o motivo da falha vai em $erro.
function enviarEmail($para, $nomePara, $assunto, $html, &$erro = null) {
    $erro = '';

    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Endereço de e-mail inválido.';
        return false;
    }

    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    $config = email_config();

    // Sem PHPMailer instalado: usa o Método A do manual (função mail() + sendmail do XAMPP)
    if (!is_file($autoload)) {
        return email_via_mail($para, $nomePara, $assunto, $html, $config, $erro);
    }
    require_once $autoload;

    if ($config === null || empty($config['senha'])) {
        $erro = 'Arquivo smtp.php não encontrado (ou sem senha). Veja config/smtp.exemplo.php.';
        email_log('FALHA para ' . $para . ' | ' . $erro);
        return false;
    }

    $porta = (int) ($config['porta'] ?? 587);
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $config['host'] ?? 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $config['usuario'];
        $mail->Password = $config['senha'];
        $mail->SMTPSecure = ($porta === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $porta;
        $mail->CharSet = 'UTF-8';
        $mail->Timeout = 15;
        $mail->SMTPDebug = 0; // para diagnosticar, mude para 2 SÓ em ambiente local

        $mail->setFrom($config['usuario'], $config['remetente'] ?? 'InCart');
        $mail->addAddress($para, (string) $nomePara);
        $mail->isHTML(true);
        $mail->Subject = $assunto;
        $mail->Body = $html;
        // versão em texto puro (para leitores sem HTML)
        $texto = preg_replace('#</td>#i', '  ', $html);
        $texto = preg_replace('#<(br|/p|/tr|/h1|/h2|/div)[^>]*>#i', "\n", $texto);
        $mail->AltBody = trim(html_entity_decode(strip_tags($texto), ENT_QUOTES, 'UTF-8'));

        $mail->send();
        email_log('OK para ' . $para . ' | ' . $assunto);
        return true;

    } catch (Exception $e) {
        $erro = $mail->ErrorInfo;
        error_log('Erro PHPMailer: ' . $mail->ErrorInfo);
        email_log('FALHA para ' . $para . ' | ' . $mail->ErrorInfo);
        return false;
    }
}

// Moldura visual de todos os e-mails (CSS inline, que é o que os leitores de e-mail aceitam)
function email_moldura($titulo, $corpo) {
    return '<!DOCTYPE html><html lang="pt-br"><body style="margin:0;background:#faf7f5;font-family:Arial,Helvetica,sans-serif;color:#231a2b">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f5;padding:24px 12px"><tr><td align="center">'
        . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #ece4e8">'
        . '<tr><td style="background:#d5336f;background-image:linear-gradient(120deg,#d5336f,#f2653f 62%,#f7a02c);padding:22px 28px;color:#ffffff;font-size:24px;font-weight:bold;letter-spacing:-0.5px">InCart</td></tr>'
        . '<tr><td style="padding:28px">'
        . '<h1 style="margin:0 0 16px;font-size:22px;line-height:1.25">' . ui_h($titulo) . '</h1>'
        . $corpo
        . '</td></tr>'
        . '<tr><td style="padding:18px 28px;border-top:1px solid #ece4e8;color:#6d6375;font-size:12px">'
        . 'Você recebeu este e-mail porque tem cadastro no InCart. Mensagem automática, não responda.'
        . '</td></tr></table></td></tr></table></body></html>';
}

function email_linhas_itens($itens) {
    $h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:8px 0 4px">';
    foreach ($itens as $it) {
        $h .= '<tr><td style="padding:10px 0;border-bottom:1px solid #f1eaee;font-size:15px">'
            . (int) $it['quantidade'] . '× ' . ui_h($it['nome']) . '</td>'
            . '<td align="right" style="padding:10px 0;border-bottom:1px solid #f1eaee;font-size:15px;font-weight:bold;white-space:nowrap">'
            . ui_preco($it['preco'] * $it['quantidade']) . '</td></tr>';
    }
    return $h . '</table>';
}

// E-mail de boas-vindas depois do cadastro
function emailBoasVindas($email, $nome, &$erro = null) {
    $primeiro = explode(' ', trim($nome))[0];
    $corpo = '<p style="font-size:16px;line-height:1.55;margin:0 0 14px">Olá, <b>' . ui_h($primeiro) . '</b>! Seu cadastro no InCart foi concluído.</p>'
        . '<p style="font-size:16px;line-height:1.55;margin:0 0 14px">Agora é só entrar, montar o carrinho e escolher entre entrega ou retirada. '
        . 'Pague com Pix, boleto ou cartão.</p>'
        . '<p style="font-size:16px;line-height:1.55;margin:0">Boas compras!</p>';
    return enviarEmail($email, $nome, 'Bem-vindo ao InCart!', email_moldura('Bem-vindo ao InCart!', $corpo), $erro);
}

// Confirmação do pedido para o cliente + aviso para o dono da loja.
// Devolve ['cliente' => true|false|null, 'admin' => true|false|null]  (null = não tentou)
function emailNovoPedido($pedidoId, $cliente, $itens, $total, $pagamento, $entrega) {
    $resultado = ['cliente' => null, 'admin' => null];

    $endereco = ($entrega === 'entrega')
        ? ui_h($cliente['endereco']) . ', ' . ui_h($cliente['bairro']) . '<br>' . ui_h($cliente['cidade']) . ' / ' . ui_h($cliente['estado']) . ' · CEP ' . ui_h($cliente['cep'])
        : 'Retirada na loja';

    $resumo = email_linhas_itens($itens)
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 18px"><tr>'
        . '<td style="font-size:18px;font-weight:bold;padding-top:10px">Total</td>'
        . '<td align="right" style="font-size:20px;font-weight:bold;padding-top:10px">' . ui_preco($total) . '</td></tr></table>'
        . '<p style="font-size:14px;line-height:1.6;margin:0;color:#4d4256"><b>Pagamento:</b> ' . ui_h($pagamento)
        . '<br><b>Recebimento:</b> ' . ui_h(ucfirst($entrega)) . '<br><b>Local:</b> ' . $endereco . '</p>';

    if (!empty($cliente['email'])) {
        $corpo = '<p style="font-size:16px;line-height:1.55;margin:0 0 12px">Olá, <b>' . ui_h(explode(' ', trim($cliente['nome']))[0])
               . '</b>! Recebemos o seu pedido <b>#' . (int) $pedidoId . '</b>.</p>' . $resumo;
        $resultado['cliente'] = enviarEmail($cliente['email'], $cliente['nome'],
            'Pedido #' . (int) $pedidoId . ' confirmado · InCart',
            email_moldura('Pedido confirmado!', $corpo));
    }

    $config = email_config();
    $destinoAdmin = $config['avisar'] ?? ($config['usuario'] ?? '');
    if ($destinoAdmin !== '') {
        $corpoAdmin = '<p style="font-size:16px;margin:0 0 12px"><b>' . ui_h($cliente['nome']) . '</b> fez o pedido <b>#' . (int) $pedidoId . '</b>.</p>' . $resumo;
        $resultado['admin'] = enviarEmail($destinoAdmin, 'InCart', 'Novo pedido #' . (int) $pedidoId . ' · ' . ui_preco($total),
            email_moldura('Novo pedido recebido', $corpoAdmin));
    }

    return $resultado;
}

// Teste enviado pelo painel admin
function emailTeste($para, &$erro = null) {
    $corpo = '<p style="font-size:16px;line-height:1.55;margin:0">Se você está lendo isto, o envio com PHPMailer está funcionando. ✔</p>';
    return enviarEmail($para, 'Admin InCart', 'Teste de e-mail · InCart', email_moldura('E-mail de teste', $corpo), $erro);
}

} // fim INCART_EMAIL
