<?php
session_start();
require_once __DIR__ . '/app/cons.php';
require_once __DIR__ . '/app/DLL.php';
require_once __DIR__ . '/app/mailer.php';

$email = $_POST['email'] ?? '';
$cpf = $_POST['cpf'] ?? '';
if (!is_string($email) || !is_string($cpf)) {
    http_response_code(400);
    exit('Dados inválidos.');
}
$email = strtolower(trim($email));
$cpf = preg_replace('/\D/', '', $cpf);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($cpf) !== 11) {
    http_response_code(400);
    exit('Informe e-mail e CPF válidos. <a href="aguardando_email.php">Voltar</a>');
}

unset($_SESSION['incart_email_local']);
if (!mailPronto()) {
    http_response_code(503);
    exit('Confira a configuração de e-mail e tente novamente. <a href="aguardando_email.php">Voltar</a>');
}

$usuario = bancoSeguro($server, $user, $password, $db,
    'SELECT u.nome, u.cpf, u.email_token, u.email_token_expira FROM usuarios u
     WHERE u.email = ? AND u.cpf = ?
       AND NOT EXISTS (SELECT 1 FROM logins l WHERE l.cpf = u.cpf)', 'ss', [$email, $cpf])->fetch_assoc();
if ($usuario) {
    $token = bin2hex(random_bytes(32));
    $resultado = executarSeguro($server, $user, $password, $db,
        'UPDATE usuarios SET email_token = ?, email_token_expira = DATE_ADD(NOW(), INTERVAL 24 HOUR)
         WHERE cpf = ? AND email_token <=> ?', 'sss', [$token, $cpf, $usuario['email_token']]);
    if ($resultado['ok'] && $resultado['alterados'] === 1) {
        $link = baseUrl() . '/verificar_email.php?token=' . urlencode($token);
        if (!enviarEmailConfirmacao($email, $usuario['nome'], $link)) {
            executarSeguro($server, $user, $password, $db,
                'UPDATE usuarios SET email_token = ?, email_token_expira = ? WHERE cpf = ? AND email_token = ?',
                'ssss', [$usuario['email_token'], $usuario['email_token_expira'], $cpf, $token]);
            http_response_code(503);
            exit('Não foi possível enviar. Confira o SMTP e tente novamente. <a href="aguardando_email.php">Voltar</a>');
        }
    }
}
header('Location: aguardando_email.php?reenviado=1');
