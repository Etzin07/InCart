<?php
session_start();
if (($_SESSION['admin_logado'] ?? '') !== 'ok') {
    header('Location: admin_login.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$token = $_POST['token'] ?? null;
if (!$id || $id < 1 || !is_string($token) || !isset($_SESSION['token_exclusao_produto'])
    || !hash_equals($_SESSION['token_exclusao_produto'], $token)) {
    http_response_code(400);
    exit('Solicitação inválida. <a href="admin.php">Voltar</a>');
}

require_once 'app/cons.php';
require_once 'app/DLL.php';
require_once 'app/imagem_produto.php';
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
    consultaPreparada($conexao, 'DELETE FROM carrinho WHERE produto_id = ?', 'i', [$id])->close();
    consultaPreparada($conexao, 'DELETE FROM favoritos WHERE produto_id = ?', 'i', [$id])->close();
    consultaPreparada($conexao, 'DELETE FROM produtos WHERE id = ?', 'i', [$id])->close();
    $conexao->commit();
    $transacao = false;
} catch (DomainException | mysqli_sql_exception $erro) {
    if ($transacao) {
        $conexao->rollback();
    }
    error_log($erro->getMessage());
    http_response_code(409);
    echo $erro->getCode() === 1451 ? 'Este produto faz parte de pedidos anteriores.' : 'Não foi possível excluir o produto.';
    exit(' <a href="admin.php">Voltar</a>');
} finally {
    if ($conexao !== null) {
        $conexao->close();
    }
}
removerImagemProduto($produto['imagem']);
header('Location: admin.php');
