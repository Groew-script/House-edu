<?php
/**
 * Corrigir Erro de Tablespace - Categories
 */

echo "\n🔧 Corrigindo erro de tablespace na tabela 'categories'...\n\n";

try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=houseedu_premium;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Dropar a tabela quebrada
    echo "1. Removendo tabela categories corrompida...\n";
    $pdo->exec("DROP TABLE IF EXISTS categories");
    echo "   ✓ Tabela removida\n\n";
    
    // Recriar com InnoDB correto
    echo "2. Recriando tabela categories...\n";
    $pdo->exec("
        CREATE TABLE categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE KEY,
            slug VARCHAR(100) NOT NULL UNIQUE KEY,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "   ✓ Tabela recriada\n\n";
    
    // Inserir dados
    echo "3. Inserindo categorias padrão...\n";
    
    $categories = [
        ['Tecnologia', 'tecnologia'],
        ['Negócios', 'negocios'],
        ['Finanças', 'financas'],
        ['Design', 'design'],
        ['Marketing', 'marketing'],
        ['Carreira', 'carreira'],
        ['Cursos Técnicos', 'cursos-tecnicos'],
        ['Idiomas', 'idiomas'],
        ['Trabalho remoto', 'trabalho-remoto'],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
    $count = 0;
    foreach ($categories as $cat) {
        $stmt->execute($cat);
        $count++;
    }
    
    echo "   ✓ $count categorias inseridas\n\n";
    
    // Verificar
    echo "4. Verificando integridade da tabela...\n";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $result = $stmt->fetch();
    echo "   ✓ Total: " . $result['total'] . " categorias\n\n";
    
    echo "✅ Tabela 'categories' corrigida e funcional!\n\n";
    
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n\n";
    exit(1);
}

?>
