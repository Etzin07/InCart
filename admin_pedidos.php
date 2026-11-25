<?php
session_start();

include "app/cons.php";
require_once "app/DLL.php";
require_once "app/layout.php";
require_once "app/admin.php";

admin_exigir();

// Últimos 100 pedidos de toda a loja, com o nome e o e-mail de quem comprou
$pedidos = [];
$resultado = banco($server, $user, $password, $db,
    "SELECT p.*, u.nome, u.email
     FROM pedidos p
     LEFT JOIN usuarios u ON u.cpf = p.cpf
     ORDER BY p.data_pedido DESC
     LIMIT 100");

while ($l = $resultado->fetch_assoc()) {
    $pedidos[(int) $l['id']] = $l + ['itens' => []];
}

// Itens de todos os pedidos numa consulta só (os ids são números, já convertidos com (int))
if (!empty($pedidos)) {
    $lista = implode(',', array_map('intval', array_keys($pedidos)));
    $itens = banco($server, $user, $password, $db,
        "SELECT ip.pedido_id, ip.quantidade, ip.preco, pr.nome
         FROM itens_pedido ip
         JOIN produtos pr ON pr.id = ip.produto_id
         WHERE ip.pedido_id IN ($lista)");
    while ($i = $itens->fetch_assoc()) {
        $pedidos[(int) $i['pedido_id']]['itens'][] = $i;
    }
}

$totalGeral = array_sum(array_column($pedidos, 'total'));

ui_head('Pedidos · Admin');
ui_topo_admin('pedidos');
?>

<section class="pagina-titulo">
    <div>
        <h1>Pedidos</h1>
        <p class="sub"><?= count($pedidos) ?> <?= count($pedidos) === 1 ? 'pedido' : 'pedidos' ?> recentes · <?= ui_preco($totalGeral) ?> no total</p>
    </div>
</section>

<?php flash_mostrar(); ?>

<?php if (empty($pedidos)): ?>
    <div class="vazio">
        <?= ui_icone('pedidos') ?>
        <h2>Nenhum pedido ainda</h2>
        <p>Quando um cliente finalizar uma compra, ela aparece aqui.</p>
    </div>
<?php endif; ?>

<?php foreach ($pedidos as $p): ?>
    <article class="pedido">
        <div class="pedido-topo">
            <div>
                <h2>Pedido #<?= (int) $p['id'] ?> · <?= ui_h($p['nome'] ?? 'Cliente removido') ?></h2>
                <p class="pedido-data"><?= date('d/m/Y H:i', strtotime($p['data_pedido'])) ?><?= !empty($p['email']) ? ' · ' . ui_h($p['email']) : '' ?></p>
            </div>
            <div class="chips">
                <span class="chip"><?= ui_h($p['pagamento']) ?></span>
                <span class="chip"><?= ui_h(ucfirst($p['entrega'])) ?></span>
            </div>
            <div class="pedido-total"><?= ui_preco($p['total']) ?></div>
        </div>
        <div class="pedido-itens">
            <?php foreach ($p['itens'] as $item): ?>
                <div class="pedido-item">
                    <div><?= ui_h($item['nome']) ?> <span>× <?= (int) $item['quantidade'] ?></span></div>
                    <strong><?= ui_preco($item['preco'] * $item['quantidade']) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </article>
<?php endforeach; ?>

<?php ui_rodape(); ?>
