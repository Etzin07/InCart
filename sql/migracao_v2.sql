-- Migração para a versão 2 do InCart (e-mail do cliente + foto do produto).
-- OPCIONAL: o site já faz isso sozinho no primeiro acesso (app/DLL.php,
-- função atualizarEsquema). Use este arquivo só se preferir rodar à mão no phpMyAdmin.
-- Roda uma vez; se a coluna já existir, o MariaDB (XAMPP) ignora.
USE incart;

ALTER TABLE produtos ADD COLUMN IF NOT EXISTS imagem VARCHAR(255) NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS email VARCHAR(150) NULL AFTER cpf;
