<?php
session_start();
require_once 'app/cons.php';
require_once 'app/DLL.php';

$cpf = $_SESSION['email_confirmado_cpf'] ?? null;
if (!$cpf) {
    header('Location: aguardando_email.php');
    exit;
}

$login = $_POST['login'] ?? '';
$senha = $_POST['senha'] ?? '';
if (!is_string($login) || trim($login) === '' || strlen(trim($login)) > 100
    || !is_string($senha) || strlen($senha) < 8 || strlen($senha) > 72 || str_contains($senha, "\0")) {
    http_response_code(400);
    exit('Informe um login de até 100 bytes e uma senha de 8 a 72 bytes. <a href="cadastro2.php">Voltar</a>');
}

$conexao = null;
$transacao = false;
try {
    $conexao = conectarBanco($server, $user, $password, $db);
    $conexao->begin_transaction();
    $transacao = true;
    $stmt = consultaPreparada($conexao,
        'SELECT email_verificado FROM usuarios WHERE cpf = ? FOR UPDATE', 's', [$cpf]);
    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $stmt = consultaPreparada($conexao, 'SELECT id FROM logins WHERE cpf = ? LIMIT 1', 's', [$cpf]);
    $jaTemLogin = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (empty($usuario['email_verificado']) || $jaTemLogin) {
        $conexao->rollback();
        unset($_SESSION['email_confirmado_cpf']);
        header('Location: login.php');
        exit;
    }

    consultaPreparada($conexao, 'INSERT INTO logins (cpf, login, senha) VALUES (?, ?, ?)',
        'sss', [$cpf, trim($login), password_hash($senha, PASSWORD_DEFAULT)])->close();
    consultaPreparada($conexao,
        'UPDATE usuarios SET email_token = NULL, email_token_expira = NULL WHERE cpf = ?', 's', [$cpf])->close();
    $conexao->commit();
    $transacao = false;
} catch (mysqli_sql_exception $erro) {
    if ($transacao) {
        $conexao->rollback();
    }
    error_log($erro->getMessage());
    http_response_code(409);
    echo $erro->getCode() === 1062 ? 'Esse login já existe.' : 'Não foi possível salvar o login.';
    echo ' <a href="cadastro2.php">Voltar</a>';
    exit;
} finally {
    if ($conexao !== null) {
        $conexao->close();
    }
}

unset($_SESSION['email_confirmado_cpf']);
header('Location: login.php');
