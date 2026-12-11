<?php

session_start();

if (!isset($_SESSION['logado']) || $_SESSION['logado'] != "ok") {
    header("Location: login.php");
    exit;
}

include "app/cons.php";
require_once "app/DLL.php";

$cpf = $_SESSION['cpf'];

$campos = [];
foreach (['nome', 'endereco', 'bairro', 'cidade', 'estado', 'cep'] as $campo) {
    $valor = $_POST[$campo] ?? '';
    if (!is_string($valor) || trim($valor) === '') {
        http_response_code(400);
        exit('Preencha todos os campos. <a href="editar_conta.php">Voltar</a>');
    }
    $campos[] = trim($valor);
}
[$nome, $endereco, $bairro, $cidade, $estado, $cep] = $campos;
if (!preg_match('/^\d{5}-?\d{3}$/D', $cep)) {
    http_response_code(400);
    exit('Informe um CEP válido. <a href="editar_conta.php">Voltar</a>');
}


$resultado = executarSeguro($server, $user, $password, $db,
    'UPDATE usuarios SET nome = ?, endereco = ?, bairro = ?, cidade = ?, estado = ?, cep = ? WHERE cpf = ?',
    'sssssss', [$nome, $endereco, $bairro, $cidade, $estado, $cep, $cpf]);
if (!$resultado['ok']) {
    http_response_code(500);
    exit('Não foi possível atualizar os dados. <a href="editar_conta.php">Voltar</a>');
}

$_SESSION['nome'] = $nome;

echo "

<script>

    alert('Informações atualizadas com sucesso!');

    window.location='conta.php';

</script>

";

?>
