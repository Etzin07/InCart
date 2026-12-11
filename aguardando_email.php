<?php
session_start();
require_once __DIR__ . '/app/layout.php';
require_once __DIR__ . '/app/mailer.php';
$local = mailLocal();
$mensagem = $local ? ($_SESSION['incart_email_local'] ?? null) : null;
if ($local) {
    header('Cache-Control: no-store');
}
ui_head('Confirme seu e-mail', 'auth-body');
?>
<div class="auth">
    <aside class="auth-marca">
        <?= ui_marca(true) ?>
        <div><h1>Falta confirmar seu e-mail.</h1><p>Use o link para confirmar ou retomar o cadastro.</p></div>
    </aside>
    <section class="auth-form">
        <div class="auth-caixa">
            <?php if ($local): ?>
                <h2>Caixa de e-mail de demonstração</h2>
                <p class="sub">O InCart mostra o link nesta sessão para você testar pelo localhost.</p>
                <?php if ($mensagem && $mensagem['expira'] > time()): ?>
                    <p>Destinatário: <?= ui_h($mensagem['destino']) ?></p>
                    <p><a class="btn btn-primario" href="<?= ui_h($mensagem['link']) ?>">Confirmar meu e-mail</a></p>
                <?php endif; ?>
            <?php else: ?>
                <h2>Confira sua caixa de entrada</h2>
                <p class="sub">Abra o e-mail do InCart e clique em “Confirmar meu e-mail”. Confira também o spam.</p>
                <?php if (isset($_GET['reenviado'])): ?>
                    <p>Se existe um cadastro por concluir para esses dados, um novo link foi solicitado.</p>
                <?php endif; ?>
            <?php endif; ?>
            <form class="form" action="reenviar_confirmacao.php" method="post">
                <label class="campo"><span>E-mail informado no cadastro</span><input type="email" name="email" required></label>
                <label class="campo"><span>CPF</span><input type="text" name="cpf" inputmode="numeric" maxlength="14" required></label>
                <button class="btn btn-primario btn-grande btn-bloco" type="submit">Enviar confirmação novamente</button>
            </form>
        </div>
    </section>
</div>
<?php ui_fim(); ?>
