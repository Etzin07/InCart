<?php
session_start();

include "app/cons.php";
require_once "app/DLL.php";
require_once "app/layout.php";
require_once "app/admin.php";
require_once "app/email.php";

admin_exigir();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valido()) {
    header("Location: admin.php");
    exit;
}

$config = email_config();
$destino = $config['avisar'] ?? ($config['usuario'] ?? ini_get('sendmail_from'));

if ($destino === '') {
    flash('erro', 'E-mail não configurado: crie o smtp.php fora do htdocs (veja config/smtp.exemplo.php) e rode "composer install".');
} elseif (emailTeste($destino, $erro)) {
    flash('ok', 'E-mail de teste enviado para ' . $destino . '. Confira a caixa de entrada e o spam.');
} else {
    flash('erro', 'Falha no envio: ' . $erro);
}

header("Location: admin.php");
exit;
