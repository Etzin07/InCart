<?php
session_start();
require_once __DIR__ . '/app/cons.php';
require_once __DIR__ . '/app/DLL.php';

$token = $_GET['token'] ?? '';
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) {
    http_response_code(400);
    exit('Link de confirmação inválido.');
}

$usuario = bancoSeguro($server, $user, $password, $db,
    'SELECT u.cpf FROM usuarios u WHERE u.email_token = ? AND u.email_token_expira > NOW()
     AND NOT EXISTS (SELECT 1 FROM logins l WHERE l.cpf = u.cpf)', 's', [$token])->fetch_assoc();
if (!$usuario) {
    http_response_code(400);
    exit('Link inválido, usado ou expirado. <a href="aguardando_email.php">Solicitar outro link</a>');
}

$resultado = executarSeguro($server, $user, $password, $db,
    'UPDATE usuarios SET email_verificado = 1, email_token = NULL, email_token_expira = NULL
     WHERE cpf = ? AND email_token = ? AND email_token_expira > NOW()', 'ss', [$usuario['cpf'], $token]);
if (!$resultado['ok'] || $resultado['alterados'] !== 1) {
    http_response_code(409);
    exit('Não deu para confirmar este link. <a href="aguardando_email.php">Solicitar outro link</a>');
}
unset($_SESSION['incart_email_local']);
session_regenerate_id(true);
$_SESSION['email_confirmado_cpf'] = $usuario['cpf'];
header('Location: cadastro2.php');
