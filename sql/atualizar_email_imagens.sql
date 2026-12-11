USE incart;
ALTER TABLE usuarios
  ADD COLUMN email VARCHAR(190) NULL UNIQUE,
  ADD COLUMN email_verificado TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN email_token CHAR(64) NULL,
  ADD COLUMN email_token_expira DATETIME NULL;
ALTER TABLE produtos ADD COLUMN imagem VARCHAR(255) NULL;
-- Contas antigas podem manter email NULL. O índice UNIQUE é criado acima.
