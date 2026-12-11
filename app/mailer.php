<?php
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function mailConfig() {
    $file = __DIR__ . '/mail_config.php';
    if (!is_file($file)) return null;
    return require $file;
}
// A caixa de demonstração só funciona em uma conexão direta de loopback.
function mailLocal(): bool {
    $config = mailConfig();
    return ($config['modo'] ?? 'smtp') === 'local'
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
        && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]{1,5})?$/iD', $_SERVER['HTTP_HOST'] ?? '')
        && !isset($_SERVER['HTTP_FORWARDED'])
        && !isset($_SERVER['HTTP_X_FORWARDED_FOR'])
        && !isset($_SERVER['HTTP_X_FORWARDED_HOST']);
}

function baseUrl() {
    $cfg = mailConfig();
    if (!mailLocal() && !empty($cfg['base_url'])) return rtrim($cfg['base_url'], '/');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $pasta = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $pasta;
}
function mailPronto(): bool {
    $config = mailConfig();
    if (mailLocal()) return true;
    return ($config['modo'] ?? 'smtp') === 'smtp'
        && class_exists(PHPMailer::class)
        && !empty($config['password'])
        && $config['password'] !== 'COLE_AQUI_A_SENHA_DE_APP'
        && filter_var($config['username'] ?? '', FILTER_VALIDATE_EMAIL)
        && filter_var($config['from_email'] ?? '', FILTER_VALIDATE_EMAIL)
        && filter_var($config['base_url'] ?? '', FILTER_VALIDATE_URL);
}

function enviarEmailConfirmacao($destino, $nome, $link) {
    if (mailLocal()) {
        $_SESSION['incart_email_local'] = [
            'destino' => $destino,
            'link' => $link,
            'expira' => time() + 86400,
        ];
        return true;
    }

    $c = mailConfig();
    if (!mailPronto()) return false;
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP(); $mail->Host = $c['host']; $mail->SMTPAuth = true;
        $mail->Username = $c['username']; $mail->Password = $c['password'];
        $mail->SMTPSecure = $c['secure']; $mail->Port = (int)$c['port'];
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($c['from_email'], $c['from_name']);
        $mail->addAddress($destino, $nome);
        $mail->isHTML(true); $mail->Subject = 'Confirme seu e-mail - InCart';
        $mail->Body = '<p>Olá, ' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '!</p><p>Para confirmar seu endereço de e-mail, clique no botão abaixo:</p><p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">Confirmar meu e-mail</a></p><p>Este link expira em 24 horas.</p>';
        $mail->AltBody = "Confirme seu e-mail acessando: $link";
        $mail->send(); return true;
    } catch (Exception $e) { error_log('Falha PHPMailer: ' . $mail->ErrorInfo); return false; }
}
