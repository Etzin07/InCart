<?php
// COMO USAR (Método B do manual):
//  1. Copie este arquivo para  C:\xampp\config\smtp.php   (FORA do htdocs!)
//  2. Troque os valores abaixo pelos seus.
//  3. NUNCA coloque o smtp.php dentro do projeto nem envie para o Git.
//
// A senha NÃO é a senha normal do Gmail: crie uma "senha de app" em
// myaccount.google.com/apppasswords (precisa de verificação em duas etapas).
return [
    'usuario'   => 'seu-email@gmail.com',       // conta que envia
    'senha'     => 'COLE_SENHA_DE_APP_AQUI',     // 16 caracteres, sem espaços
    'remetente' => 'InCart',                     // nome que aparece como remetente

    // Opcionais:
    'avisar'    => 'seu-email@gmail.com',        // quem recebe o aviso de "novo pedido"
    'host'      => 'smtp.gmail.com',
    'porta'     => 587,                          // 587 = STARTTLS (recomendado) | 465 = SMTPS
];
