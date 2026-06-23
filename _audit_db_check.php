<?php
require_once 'includes/db.php';

echo "=== DIAGNÓSTICO DO BANCO DE DADOS ===\n\n";

try {
    $stmt = $pdo->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "Tabelas encontradas: " . implode(', ', $tables) . "\n\n";
    
    if (in_array('users', $tables)) {
        $stmt = $pdo->query('DESCRIBE users');
        $cols = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Estrutura da tabela 'users':\n";
        foreach ($cols as $col) {
            echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
        }
        echo "\n";
        
        $stmt = $pdo->query('SELECT id, name, email, status, password FROM users LIMIT 5');
        $users = $stmt->fetchAll();
        echo "Usuários cadastrados (max 5):\n";
        foreach ($users as $u) {
            echo "  ID: " . $u['id'] . " | Nome: " . $u['name'] . " | Email: " . $u['email'] . " | Status: " . $u['status'] . " | Hash: " . substr($u['password'], 0, 30) . "...\n";
        }
        echo "\nTotal de usuários: " . $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() . "\n";
        
        // Testar password_verify com admin
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute(['admin@houseedu.com']);
        $admin = $stmt->fetch();
        if ($admin) {
            echo "\nTeste de verificação de senha para admin@houseedu.com:\n";
            $test_senha = 'admin123';
            if (password_verify($test_senha, $admin['password'])) {
                echo "  ✓ Senha 'admin123' VERIFICADA com sucesso!\n";
            } else {
                echo "  ✗ Senha 'admin123' NÃO confere com o hash armazenado.\n";
                echo "  Hash armazenado: " . $admin['password'] . "\n";
                echo "  Novo hash gerado: " . password_hash($test_senha, PASSWORD_DEFAULT) . "\n";
            }
        } else {
            echo "\n✗ Usuário admin@houseedu.com NÃO encontrado!\n";
        }
    } else {
        echo "✗ Tabela 'users' NÃO encontrada!\n";
    }
} catch (PDOException $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
}

