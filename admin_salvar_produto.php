<?php
session_start();
if (($_SESSION['admin_logado'] ?? '') !== 'ok') {
    header('Location: admin_login.php');
    exit;
}

require_once 'app/cons.php';
require_once 'app/DLL.php';
require_once 'app/imagem_produto.php';

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$nome = trim($_POST['nome'] ?? '');
$preco = str_replace(',', '.', trim($_POST['preco'] ?? ''));
if (!$id || $id < 1 || $nome === '' || !is_numeric($preco) || (float) $preco < 0.01 || (float) $preco > 99999999.99) {
    http_response_code(400);
    exit('Confira o nome e o preço. <a href="admin.php">Voltar</a>');
}

$imagemNova = salvarImagemProduto($_FILES['imagem'] ?? null);
if ($imagemNova === false) {
    http_response_code(400);
    exit('Confira o formato e o tamanho da imagem. <a href="admin_editar_produto.php?id=' . $id . '">Voltar</a>');
}

$conexao = null;
$transacao = false;
try {
    $conexao = conectarBanco($server, $user, $password, $db);
    $conexao->begin_transaction();
    $transacao = true;
    $stmt = consultaPreparada($conexao, 'SELECT imagem FROM produtos WHERE id = ? FOR UPDATE', 'i', [$id]);
    $produto = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$produto) {
        throw new DomainException('Produto indisponível.');
    }
    consultaPreparada($conexao, 'UPDATE produtos SET nome = ?, preco = ?, imagem = ? WHERE id = ?',
        'sdsi', [$nome, (float) $preco, $imagemNova ?? $produto['imagem'], $id])->close();
    $conexao->commit();
    $transacao = false;
} catch (DomainException | mysqli_sql_exception $erro) {
    if ($transacao) {
        $conexao->rollback();
    }
    removerImagemProduto($imagemNova);
    error_log($erro->getMessage());
    http_response_code(409);
    exit('Não foi possível editar o produto. <a href="admin.php">Voltar</a>');
} finally {
    if ($conexao !== null) {
        $conexao->close();
    }
}

if ($imagemNova !== null) {
    removerImagemProduto($produto['imagem']);
}
header('Location: admin.php');
