USE incart;
ALTER TABLE itens_pedido ADD COLUMN nome_produto VARCHAR(150) DEFAULT NULL;
UPDATE itens_pedido ip JOIN produtos p ON p.id = ip.produto_id
SET ip.nome_produto = p.nome WHERE ip.nome_produto IS NULL;
