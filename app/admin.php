<?php
// app/admin.php — ajudas do painel admin: login obrigatório, proteção CSRF
// (impede que outro site faça o admin apagar/alterar coisas sem querer) e
// mensagens de aviso que sobrevivem ao redirecionamento.

if (!defined('INCART_ADMIN')) {
define('INCART_ADMIN', true);

function admin_exigir() {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['admin_logado'])) {
        header('Location: admin_login.php');
        exit;
    }
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valido() {
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// Avisos: flash('ok', 'Salvo!') antes do redirect; flash_mostrar() na página.
function flash($tipo, $mensagem) {
    $_SESSION['flash'][] = ['tipo' => $tipo, 'msg' => $mensagem];
}

function flash_mostrar() {
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        $classe = $f['tipo'] === 'ok' ? 'alerta-ok' : 'alerta-erro';
        echo '<div class="alerta ' . $classe . '" role="status">' . ui_h($f['msg']) . '</div>';
    }
    unset($_SESSION['flash']);
}

// "9,90" ou "9.90" -> 9.9 ; devolve null se não for um preço válido
function admin_preco($texto) {
    $t = str_replace(',', '.', trim((string) $texto));
    if (!is_numeric($t) || (float) $t <= 0 || (float) $t > 99999999) {
        return null;
    }
    return round((float) $t, 2);
}

} // fim INCART_ADMIN
