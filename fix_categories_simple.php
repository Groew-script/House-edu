<?php
/**
 * Ultra-Simple Fix for Categories Table
 */

$db_host = "127.0.0.1";
$db_port = 3306;
$db_user = "root";
$db_pass = "";
$db_name = "houseedu_premium";

try {
    $pdo = new PDO(
        "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✓ Conectado ao banco de dados\n";
    
    // Drop e cria fresh
    $pdo->exec("DROP TABLE IF EXISTS categories");
    echo "✓ Tabela antiga removida\n";
    
    sleep(1); // Pequena pausa
    
    $pdo->exec("CREATE TABLE categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE,
        slug VARCHAR(100) NOT NULL UNIQUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    
    echo "✓ Tabela 'categories' criada\n";
    
    $data = [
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
    foreach ($data as $row) {
        $stmt->execute($row);
    }
    
    echo "✓ 9 categorias inseridas\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM categories");
    $result = $stmt->fetch();
    echo "✓ Total: " . $result['cnt'] . " categorias\n\n";
    echo "✅ SUCESSO! Acesse http://localhost/eco/index.php\n";
    
} catch (Exception $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
    exit(1);
}
?>
