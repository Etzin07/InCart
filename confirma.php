<?php
session_start();
if (($_SESSION['logado'] ?? '') !== 'ok') {
    header('Location: login.php');
    exit;
}

require_once 'app/cons.php';
require_once 'app/DLL.php';
require_once 'app/layout.php';

$cpf = $_SESSION['cpf'];
$confirmar = $_SERVER['REQUEST_METHOD'] === 'POST';
$pagamento = $_POST['pagamento'] ?? '';
$entrega = $_POST['entrega'] ?? '';
if ($confirmar && (!in_array($pagamento, ['Pix', 'Boleto', 'Cartao Debito', 'Cartao Credito', 'Fisico'], true)
    || !in_array($entrega, ['entrega', 'retirada'], true))) {
    http_response_code(400);
    exit('Escolha uma forma de pagamento e de recebimento. <a href="confirma.php">Voltar</a>');
}

$conexao = null;
$transacao = false;
try {
    $conexao = conectarBanco($server, $user, $password, $db);
    if ($confirmar) {
        $conexao->begin_transaction();
        $transacao = true;
        consultaPreparada($conexao, 'SELECT cpf FROM usuarios WHERE cpf = ? FOR UPDATE', 's', [$cpf])->close();
    }

    $sql = 'SELECT c.produto_id, c.quantidade, p.nome, p.preco
            FROM carrinho c JOIN produtos p ON p.id = c.produto_id
            WHERE c.cpf = ? AND c.quantidade > 0 ORDER BY c.produto_id';
    $stmt = consultaPreparada($conexao, $sql . ($confirmar ? ' FOR UPDATE' : ''), 's', [$cpf]);
    $itens = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (!$itens) {
        throw new DomainException('O carrinho está vazio.');
    }

    $revisao = hash_hmac('sha256', serialize($itens), $_SESSION['chave_compra'] ??= bin2hex(random_bytes(32)));
    $totalCentavos = 0;
    foreach ($itens as $item) {
        $totalCentavos += (int) round((float) $item['preco'] * 100) * (int) $item['quantidade'];
    }
    $total = number_format($totalCentavos / 100, 2, '.', '');

    if ($confirmar) {
        if (!is_string($_POST['revisao'] ?? null) || !hash_equals($revisao, $_POST['revisao'])) {
            throw new DomainException('O carrinho mudou. Confira as quantidades e os preços antes de confirmar.');
        }

        $pedido = consultaPreparada($conexao,
            'INSERT INTO pedidos (cpf, data_pedido, total, pagamento, entrega) VALUES (?, NOW(), ?, ?, ?)',
            'ssss', [$cpf, $total, $pagamento, $entrega]);
        $pedidoId = $pedido->insert_id;
        $pedido->close();

        foreach ($itens as $item) {
            consultaPreparada($conexao,
                'INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco, nome_produto) VALUES (?, ?, ?, ?, ?)',
                'iiiss', [$pedidoId, $item['produto_id'], $item['quantidade'], $item['preco'], $item['nome']])->close();
        }
        consultaPreparada($conexao, 'DELETE FROM carrinho WHERE cpf = ?', 's', [$cpf])->close();
        $conexao->commit();
        $transacao = false;
        unset($_SESSION['chave_compra']);
    }
} catch (DomainException | mysqli_sql_exception $erro) {
    if ($transacao) {
        $conexao->rollback();
    }
    if ($erro instanceof DomainException) {
        http_response_code(409);
        echo ui_h($erro->getMessage());
    } else {
        error_log($erro->getMessage());
        http_response_code(500);
        echo 'O pedido não pôde ser processado. Tente novamente.';
    }
    echo ' <a href="carrinho.php">Voltar ao carrinho</a>';
    exit;
} finally {
    if ($conexao !== null) {
        $conexao->close();
    }
}

if (!$confirmar) {
ui_head('Finalizar compra');
ui_topo('carrinho');
?>

<a class="link-voltar" href="carrinho.php">Voltar ao carrinho</a>

<section class="pagina-titulo">
    <div>
        <h1>Finalizar compra</h1>
        <p class="sub">Escolha como pagar e como quer receber.</p>
    </div>
</section>

<form method="post" class="duas-colunas">
    <input type="hidden" name="revisao" value="<?= ui_h($revisao) ?>">
    <div class="painel">
        <h2 class="bloco-titulo">Como você quer pagar?</h2>
        <div class="opcoes">
            <label class="opcao"><input type="radio" name="pagamento" value="Pix" required>Pix</label>
            <label class="opcao"><input type="radio" name="pagamento" value="Boleto">Boleto</label>
            <label class="opcao"><input type="radio" name="pagamento" value="Cartao Debito">Cartão de débito</label>
            <label class="opcao"><input type="radio" name="pagamento" value="Cartao Credito">Cartão de crédito</label>
            <label class="opcao"><input type="radio" name="pagamento" value="Fisico">Pagamento físico</label>
        </div>

        <h2 class="bloco-titulo">Como quer receber?</h2>
        <div class="opcoes">
            <label class="opcao"><input type="radio" name="entrega" value="entrega" required><span>Entrega<small>Receba no seu endereço</small></span></label>
            <label class="opcao"><input type="radio" name="entrega" value="retirada"><span>Retirada<small>Você busca o pedido</small></span></label>
        </div>
    </div>

    <aside class="resumo">
        <h2>Resumo do pedido</h2>
        <ul class="resumo-itens">
            <?php foreach ($itens as $item): ?>
                <li>
                    <span><?= (int) $item['quantidade'] ?>× <?= ui_h($item['nome']) ?></span>
                    <strong><?= ui_preco($item['preco'] * $item['quantidade']) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl><div class="total"><dt>Total</dt><dd><?= ui_preco($total) ?></dd></div></dl>
        <button class="btn btn-primario btn-bloco btn-grande" type="submit" name="confirmar" value="1">Confirmar compra</button>
    </aside>
</form>

<?php ui_rodape(); ?>
<?php
    exit;
}
ui_head('Pedido confirmado');
ui_topo('carrinho');
?>

<div class="painel painel-estreito">
    <div class="selo-ok"><?= ui_icone('ok') ?></div>
    <h1>Pedido confirmado!</h1>
    <p class="sub">Pedido #<?= (int) $pedidoId ?> registrado com sucesso.</p>

    <ul class="resumo-itens" style="margin-top:22px">
        <?php foreach ($itens as $item): ?>
            <li>
                <span><?= (int) $item['quantidade'] ?>× <?= ui_h($item['nome']) ?></span>
                <strong><?= ui_preco($item['preco'] * $item['quantidade']) ?></strong>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="resumo resumo-plano">
        <dl>
            <div class="total"><dt>Total</dt><dd><?= ui_preco($total) ?></dd></div>
            <div><dt>Recebimento</dt><dd><?= ui_h(ucfirst($entrega)) ?></dd></div>
            <div><dt>Pagamento</dt><dd><?= ui_h($pagamento) ?></dd></div>
        </dl>
    </div>

    <div class="form-acoes" style="margin-top:22px">
        <a class="btn btn-primario" href="pedidos.php">Meus pedidos</a>
        <a class="btn btn-contorno" href="vitrine.php">Continuar comprando</a>
    </div>
</div>

<?php ui_rodape(); ?>
