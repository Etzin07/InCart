<?php
session_start();
if (!isset($_SESSION['admin_logado'])) { header('Location: admin_login.php'); exit; }

include "app/cons.php";
require_once "app/DLL.php";

$erro = "";

require_once 'app/imagem_produto.php';
$tokenExclusao = $_SESSION['token_exclusao_produto'] ??= bin2hex(random_bytes(32));

// Adicionar produto novo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_nome'])) {

    $nome = trim($_POST['novo_nome']);
    $preco = str_replace(',', '.', trim($_POST['novo_preco']));

    if ($nome === '' || !is_numeric($preco) || (float) $preco < 0.01 || (float) $preco > 99999999.99) {
        $erro = 'Preencha um nome e um preço válido.';
    } else {
        $imagemEnviada = salvarImagemProduto($_FILES['imagem'] ?? null);
        if ($imagemEnviada === false) {
            $erro = 'Não foi possível enviar a imagem. Use JPG, PNG ou WEBP de até 4 MB.';
        } else {
            $resultado = executarSeguro($server, $user, $password, $db,
                'INSERT INTO produtos (nome, preco, imagem) VALUES (?, ?, ?)',
                'sds', [$nome, (float) $preco, $imagemEnviada]);
            if ($resultado['ok']) {
                header('Location: admin.php');
                exit;
            }
            removerImagemProduto($imagemEnviada);
            $erro = 'Não foi possível salvar o produto. Confira os dados e tente novamente.';
        }
    }
}

$resultadoProdutos = banco($server, $user, $password, $db, "SELECT * FROM produtos ORDER BY id");
?>

<?php
require_once "app/layout.php";
ui_head('Produtos · Admin');
ui_topo_admin();
?>

<section class="pagina-titulo">
    <div>
        <h1>Produtos</h1>
        <p class="sub">Olá, <?= ui_h($_SESSION['admin_usuario']) ?>. Gerencie o catálogo da loja.</p>
    </div>
</section>

<?php if ($erro !== ""): ?>
    <div class="alerta alerta-erro"><?= ui_h($erro) ?></div>
<?php endif; ?>

<div class="painel">
    <h2>Novo produto</h2>
    <form class="form form-linha" method="post" enctype="multipart/form-data">
        <label class="campo"><span>Nome</span><input type="text" name="novo_nome" placeholder="Ex: Arroz 5kg" required></label>
        <label class="campo"><span>Preço</span><input type="text" name="novo_preco" inputmode="decimal" placeholder="9,90" required></label>
        <label class="campo"><span>Imagem (JPG, PNG ou WEBP; até 4 MB)</span><input type="file" name="imagem" accept="image/jpeg,image/png,image/webp"></label>
        <button class="btn btn-primario" type="submit">Adicionar</button>
    </form>
</div>

<div class="tabela-wrap">
    <table class="tabela">
        <thead>
            <tr><th>Produto</th><th>Preço</th><th></th></tr>
        </thead>
        <tbody>
        <?php while ($p = $resultadoProdutos->fetch_assoc()): ?>
            <tr>
                <td><div class="celula-prod"><?= ui_thumb($p['nome'], $p['imagem'] ?? null) ?><span><?= ui_h($p['nome']) ?></span></div></td>
                <td><?= ui_preco($p['preco']) ?></td>
                <td>
                    <div class="acoes">
                        <a class="btn btn-suave btn-pequeno" href="admin_editar_produto.php?id=<?= (int) $p['id'] ?>">Editar</a>
                        <form method="post" action="admin_excluir_produto.php"
                              onsubmit="return confirm('Tem certeza que quer apagar este produto?');">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <input type="hidden" name="token" value="<?= ui_h($tokenExclusao) ?>">
                            <button class="btn btn-perigo btn-pequeno" type="submit">Excluir</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php ui_rodape(); ?>
