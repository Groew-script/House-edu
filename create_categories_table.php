<?php
/**
 * Create and Populate Categories Table
 * Run this script once to fix the missing categories table
 */

require_once "includes/db.php";

try {
    echo "Criando tabela 'categories'...<br>";
    
    // Force create the table (drop if exists)
    $pdo->exec("DROP TABLE IF EXISTS categories");
    
    // Create fresh
    $pdo->exec("
        CREATE TABLE categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL UNIQUE,
            slug VARCHAR(100) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    echo "✓ Tabela 'categories' criada com sucesso<br>";
    
    // Insert default categories
    $categories = [
        ['name' => 'Tecnologia', 'slug' => 'tecnologia'],
        ['name' => 'Negócios', 'slug' => 'negocios'],
        ['name' => 'Finanças', 'slug' => 'financas'],
        ['name' => 'Design', 'slug' => 'design'],
        ['name' => 'Marketing', 'slug' => 'marketing'],
        ['name' => 'Carreira', 'slug' => 'carreira'],
        ['name' => 'Cursos Técnicos', 'slug' => 'cursos-tecnicos'],
        ['name' => 'Idiomas', 'slug' => 'idiomas'],
        ['name' => 'Trabalho remoto', 'slug' => 'trabalho-remoto'],
    ];
    
    $inserted = 0;
    foreach ($categories as $cat) {
        $stmt = $pdo->prepare("INSERT INTO categories (name, slug) VALUES (?, ?)");
        if ($stmt->execute([$cat['name'], $cat['slug']])) {
            $inserted++;
        }
    }
    
    echo "✓ $inserted categoria(s) inserida(s)<br>";
    
    // Verify
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $result = $stmt->fetch();
    echo "✓ Total de categorias agora: " . $result['total'] . "<br>";
    echo "<br><strong style='color: green;'>✅ Sucesso! A tabela 'categories' foi criada e populada.</strong><br>";
    echo "Você pode agora <a href='index.php'>ir para a página inicial</a>";
    
} catch (PDOException $e) {
    die("<strong style='color: red;'>❌ Erro: " . $e->getMessage() . "</strong>");
}
?>
