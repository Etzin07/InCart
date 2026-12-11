<?php
// Execute com o PHP do XAMPP e o MySQL ligado.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if (!extension_loaded('mysqli') || !extension_loaded('mbstring')) {
    fwrite(STDERR, "Habilite mysqli e mbstring no PHP do XAMPP.\n");
    exit(1);
}

require __DIR__ . '/app/cons.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function importarSql(mysqli $conexao, string $nome): void {
    $sql = file_get_contents(__DIR__ . '/sql/' . $nome);
    if ($sql === false) {
        throw new RuntimeException('Arquivo SQL não encontrado: ' . $nome);
    }
    $conexao->multi_query($sql);
    do {
        $resultado = $conexao->store_result();
        if ($resultado instanceof mysqli_result) {
            $resultado->free();
        }
    } while ($conexao->more_results() && $conexao->next_result());
}

try {
    if ($db !== 'incart') {
        throw new RuntimeException('O instalador usa o banco incart. Confira app/cons.php.');
    }
    $conexao = new mysqli($server, $user, $password);
    $conexao->set_charset('utf8mb4');
    $existe = $conexao->query("SHOW DATABASES LIKE 'incart'")->num_rows > 0;

    if (!$existe) {
        importarSql($conexao, 'DATABASE_MyAdmin.sql');
        importarSql($conexao, 'admin.sql');
        importarSql($conexao, 'produtospadrao.sql');
        echo "Banco e catálogo de exemplo instalados.\n";
    } else {
        $conexao->select_db('incart');
        $estrutura = $conexao->query(
            "SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = 'incart'"
        );
        $colunas = [];
        while ($linha = $estrutura->fetch_assoc()) {
            $colunas[$linha['TABLE_NAME']][$linha['COLUMN_NAME']] = true;
        }
        foreach (['usuarios', 'produtos', 'logins', 'carrinho', 'favoritos', 'pedidos', 'itens_pedido'] as $tabela) {
            if (!isset($colunas[$tabela])) {
                throw new RuntimeException('Banco existente incompleto. Tabela ausente: ' . $tabela);
            }
        }

        $atualizacoes = [
            'usuarios' => [
                'email' => 'VARCHAR(190) NULL UNIQUE',
                'email_verificado' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'email_token' => 'CHAR(64) NULL',
                'email_token_expira' => 'DATETIME NULL',
            ],
            'produtos' => ['imagem' => 'VARCHAR(255) NULL'],
            'itens_pedido' => ['nome_produto' => 'VARCHAR(150) DEFAULT NULL'],
        ];
        foreach ($atualizacoes as $tabela => $definicoes) {
            foreach ($definicoes as $coluna => $tipo) {
                if (!isset($colunas[$tabela][$coluna])) {
                    $conexao->query("ALTER TABLE `$tabela` ADD COLUMN `$coluna` $tipo");
                }
            }
        }
        $conexao->query('UPDATE itens_pedido ip JOIN produtos p ON p.id = ip.produto_id
                         SET ip.nome_produto = p.nome WHERE ip.nome_produto IS NULL');
        importarSql($conexao, 'admin.sql');
        echo "Banco existente conferido e atualizado.\n";
    }
    echo "Abra http://localhost/InCart/ com o Apache ligado.\n";
} catch (RuntimeException $erro) {
    fwrite(STDERR, "Falha ao preparar o banco: " . $erro->getMessage() . "\n");
    exit(1);
}
