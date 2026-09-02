<?php
require 'includes/db.php';

try {
    // Tenta adicionar a coluna. Ignora erro se já existir.
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'theme_preference'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN theme_preference VARCHAR(20) DEFAULT 'claro'");
        echo "Coluna 'theme_preference' adicionada com sucesso.\n";
    } else {
        echo "Coluna 'theme_preference' já existe.\n";
    }
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
