<?php
session_start();
require_once __DIR__ . "/app/cons.php";
require_once __DIR__ . "/app/DLL.php";
require_once __DIR__ . "/app/mailer.php";

function cpfValido(string $cpf): bool {
    if (!preg_match('/^\d{11}$/D', $cpf) || $cpf === str_repeat($cpf[0], 11)) {
        return false;
    }
    for ($posicao = 9; $posicao <= 10; $posicao++) {
        $soma = 0;
        for ($indice = 0; $indice < $posicao; $indice++) {
            $soma += (int) $cpf[$indice] * ($posicao + 1 - $indice);
        }
        if ((int) $cpf[$posicao] !== ($soma * 10 % 11) % 10) {
            return false;
        }
    }
    return true;
}

$dados = [];
foreach (['nome', 'email', 'cpf', 'endereco', 'bairro', 'cidade', 'estado', 'cep'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor)) {
        http_response_code(400);
        exit('Dados de cadastro inválidos.');
    }
    $dados[] = trim($valor);
}
[$nome, $email, $cpf, $endereco, $bairro, $cidade, $estado, $cep] = $dados;
$email = strtolower($email);
$cpfLimpo = preg_replace('/\D/', '', $cpf);

if (!cpfValido($cpfLimpo) || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || in_array('', [$nome, $endereco, $bairro, $cidade, $estado, $cep], true)
    || !preg_match('/^\d{5}-?\d{3}$/', $cep)) {
    echo "<script>alert('Confira nome, CPF, e-mail e os dados do endereço.'); window.location='cadastro1.php';</script>"; exit;
}
if (!mailPronto()) {
    http_response_code(503);
    exit('O envio de e-mail ainda precisa ser configurado. <a href="cadastro1.php">Voltar</a>');
}

$token = bin2hex(random_bytes(32));
$resultado = executarSeguro($server, $user, $password, $db,
    "INSERT INTO usuarios (nome, cpf, email, email_token, email_token_expira, email_verificado, endereco, bairro, cidade, estado, cep) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR), 0, ?, ?, ?, ?, ?)",
    "sssssssss", [$nome, $cpfLimpo, $email, $token, $endereco, $bairro, $cidade, $estado, $cep]);

if (!$resultado['ok']) {
    $msg = $resultado['duplicado'] ? 'CPF ou e-mail já cadastrado. Entre na sua conta ou use outro e-mail.' : 'Não foi possível salvar o cadastro. Confira a atualização do banco.';
    echo '<script>alert(' . json_encode($msg) . "); window.location='cadastro1.php';</script>"; exit;
}

$link = baseUrl() . '/verificar_email.php?token=' . urlencode($token);
if (!enviarEmailConfirmacao($email, $nome, $link)) {
    echo "<h2>Cadastro salvo, mas o e-mail não foi enviado.</h2><p>Confira a configuração SMTP e <a href='aguardando_email.php'>solicite outro link</a>.</p><p>O cadastro ainda não pode continuar sem confirmação.</p>"; exit;
}
header('Location: aguardando_email.php'); exit;
?>