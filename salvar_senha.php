<?php

session_start();

if (!isset($_SESSION['logado']) || $_SESSION['logado'] != "ok") {
    header("Location: login.php");
    exit;
}

include "app/cons.php";
require_once "app/DLL.php";

$senhaAtual = $_POST['senha_atual'] ?? '';
$novaSenha = $_POST['nova_senha'] ?? '';
$confirmaSenha = $_POST['confirma_senha'] ?? '';

$login = $_SESSION['login'];


if (!is_string($senhaAtual) || !is_string($novaSenha) || strlen($novaSenha) < 8
    || strlen($novaSenha) > 72 || str_contains($novaSenha, "\0")) {
    http_response_code(400);
    exit('Use uma senha de 8 a 72 bytes. <a href="trocar_senha.php">Voltar</a>');
}

// Confere se as duas novas senhas são iguais
if ($novaSenha != $confirmaSenha) {

    echo "

    <script>

        alert('As novas senhas não são iguais!');

        window.location='trocar_senha.php';

    </script>

    ";

    exit;
}


// Busca a senha atual no banco
$resultado = bancoSeguro($server, $user, $password, $db,
    'SELECT senha FROM logins WHERE login = ?', 's', [$login]);


if ($resultado->num_rows == 0) {

    echo "

    <script>

        alert('Login não encontrado!');

        window.location='login.php';

    </script>

    ";

    exit;
}


$dados = $resultado->fetch_assoc();

$senhaSalva = $dados['senha'];


// Confere a senha atual
if (!password_verify($senhaAtual, $senhaSalva)) {

    echo "

    <script>

        alert('A senha atual está incorreta!');

        window.location='trocar_senha.php';

    </script>

    ";

    exit;
}


// Criptografa a nova senha
$novaSenhaCriptografada = password_hash(
    $novaSenha,
    PASSWORD_DEFAULT
);


// Atualiza a senha no banco
$gravacao = executarSeguro($server, $user, $password, $db,
    'UPDATE logins SET senha = ? WHERE login = ? AND senha = ?',
    'sss', [$novaSenhaCriptografada, $login, $senhaSalva]);
if (!$gravacao['ok'] || $gravacao['alterados'] !== 1) {
    http_response_code(409);
    exit('Não foi possível trocar a senha. <a href="trocar_senha.php">Voltar</a>');
}


echo "

<script>

    alert('Senha alterada com sucesso!');

    window.location='conta.php';

</script>

";

?>
