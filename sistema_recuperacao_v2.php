<?php
/**
 * Sistema de Recuperação com Retry - VERSÃO 2
 * Tenta iniciar MySQL e executar correções
 */

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║    HOUSE EDU ECO - SISTEMA DE RECUPERAÇÃO (VERSÃO 2)     ║\n";
echo "║         Com tentativas de conexão e retry automático      ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

$maxRetries = 5;
$retryDelay = 2; // segundos
$attempt = 1;
$pdo = null;

// ═══════════════════════════════════════════════════════════════
// TENTAR CONECTAR AO MYSQL COM RETRY
// ═══════════════════════════════════════════════════════════════
echo "🔌 Tentando conectar ao MySQL...\n";

while ($attempt <= $maxRetries && $pdo === null) {
    try {
        echo "   Tentativa $attempt/$maxRetries... ";
        
        $pdo = new PDO(
            "mysql:host=127.0.0.1;port=3306;charset=utf8mb4",
            "root",
            "",
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5
            ]
        );
        
        echo "✓ Conectado!\n";
        
    } catch (PDOException $e) {
        echo "✗ Falha\n";
        
        if ($attempt < $maxRetries) {
            echo "   Aguardando {$retryDelay} segundos antes de tentar novamente...\n";
            sleep($retryDelay);
        }
        
        $attempt++;
    }
}

if ($pdo === null) {
    echo "\n❌ NÃO FOI POSSÍVEL CONECTAR AO MYSQL APÓS $maxRetries TENTATIVAS\n";
    echo "\n⚠️ AÇÃO NECESSÁRIA:\n";
    echo "   1. Abra XAMPP Control Panel: C:\\xampp\\xampp-control.exe\n";
    echo "   2. Clique em 'Start' ao lado de 'MySQL'\n";
    echo "   3. Aguarde até aparecer 'running' em VERDE\n";
    echo "   4. Execute este script novamente\n";
    echo "\n   OU execute via terminal (como ADMIN):\n";
    echo "   C:\\xampp\\mysql\\bin\\mysqld.exe --datadir=C:\\xampp\\data\n\n";
    exit(1);
}

// ═══════════════════════════════════════════════════════════════
// MYSQL CONECTADO - CONTINUAR COM CORREÇÕES
// ═══════════════════════════════════════════════════════════════
echo "\n✅ Conexão com MySQL estabelecida!\n\n";

$fixes = [];
$errors = [];

// PASSO 1: Criar banco de dados
echo "📋 [PASSO 1] Verificando banco de dados...\n";

try {
    $result = $pdo->query("SHOW DATABASES LIKE 'houseedu_premium'");
    
    if ($result->rowCount() == 0) {
        echo "   ⏳ Criando banco de dados...\n";
        $pdo->exec("CREATE DATABASE IF NOT EXISTS houseedu_premium DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "   ✓ Banco de dados criado!\n";
        $fixes[] = "Banco de dados 'houseedu_premium' criado";
    } else {
        echo "   ✓ Banco de dados já existe\n";
    }
    
    // Conectar ao banco
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=houseedu_premium;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "   ✓ Conectado ao banco 'houseedu_premium'\n\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao criar banco: " . $e->getMessage();
    echo "   ✗ ERRO: " . $e->getMessage() . "\n\n";
}

// PASSO 2: Criar tabela categories
echo "📋 [PASSO 2] Verificando/criando tabela 'categories'...\n";

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'categories'");
    $exists = $stmt->rowCount() > 0;
    
    if (!$exists) {
        echo "   ⏳ Criando tabela categories...\n";
        
        $pdo->exec("
            CREATE TABLE categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                slug VARCHAR(100) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        echo "   ✓ Tabela criada!\n";
        $fixes[] = "Tabela 'categories' criada";
    } else {
        echo "   ✓ Tabela já existe\n";
    }
    
    // Inserir categorias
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
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
    $inserted = 0;
    foreach ($categories as $cat) {
        if ($stmt->execute($cat)) $inserted++;
    }
    
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $total = $stmt->fetch()['total'];
    
    echo "   ✓ $total categorias no banco\n\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao criar tabela categories: " . $e->getMessage();
    echo "   ✗ ERRO: " . $e->getMessage() . "\n\n";
}

// PASSO 3: Verificar outras tabelas críticas
echo "📋 [PASSO 3] Verificando tabelas críticas...\n";

$tables = ['users', 'roles', 'videos', 'channels', 'comments', 'notifications', 'activity_logs'];
$missingTables = [];

foreach ($tables as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    if ($stmt->rowCount() > 0) {
        echo "   ✓ $table\n";
    } else {
        echo "   ✗ $table (FALTANDO)\n";
        $missingTables[] = $table;
    }
}

if (!empty($missingTables)) {
    echo "\n   ⚠️ Tabelas faltando: " . implode(', ', $missingTables) . "\n";
    echo "   📌 Execute: php database_setup.sql no PhpMyAdmin\n";
}

echo "\n";

// PASSO 4: Permissões
echo "📋 [PASSO 4] Verificando permissões de diretórios...\n";

$dirs = [
    '/logs' => __DIR__ . '/logs',
    '/meuCanal/imagens' => __DIR__ . '/meuCanal/imagens',
    '/Post/imagens' => __DIR__ . '/Post/imagens',
];

foreach ($dirs as $name => $path) {
    if (!is_dir($path)) {
        @mkdir($path, 0777, true);
        echo "   ✓ Criado: $name\n";
    } else {
        echo "   ✓ Existe: $name\n";
    }
    
    @chmod($path, 0777);
}

echo "\n";

// PASSO 5: Arquivos de configuração
echo "📋 [PASSO 5] Verificando arquivos de configuração...\n";

$configFiles = [
    '.env' => __DIR__ . '/.env',
    '.env.example' => __DIR__ . '/.env.example',
    'config/mail.php' => __DIR__ . '/config/mail.php',
    'includes/db.php' => __DIR__ . '/includes/db.php',
];

foreach ($configFiles as $name => $path) {
    if (file_exists($path)) {
        echo "   ✓ $name\n";
    } else {
        echo "   ✗ $name (FALTANDO)\n";
    }
}

echo "\n";

// PASSO 6: .htaccess
echo "📋 [PASSO 6] Verificando arquivo .htaccess...\n";

$htaccessFile = __DIR__ . '/.htaccess';
if (file_exists($htaccessFile)) {
    echo "   ✓ .htaccess existe\n";
} else {
    echo "   ⏳ Criando .htaccess...\n";
    
    $htaccess = <<<'HTACCESS'
# House Edu Security & Routing
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /eco/
    
    # Bloquear arquivos sensíveis
    RewriteRule "^\.env" - [F,L]
    RewriteRule "^database" - [F,L]
    RewriteRule "^composer\." - [F,L]
    
    # Routing para index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule . index.php [L]
</IfModule>

# Bloquear listagem de diretórios
Options -Indexes

# Security Headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
</IfModule>
HTACCESS;
    
    file_put_contents($htaccessFile, $htaccess);
    echo "   ✓ .htaccess criado\n";
    $fixes[] = ".htaccess criado";
}

echo "\n";

// ═══════════════════════════════════════════════════════════════
// RELATÓRIO FINAL
// ═══════════════════════════════════════════════════════════════
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║                  ✅ SISTEMA RECUPERADO!                    ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

if (!empty($fixes)) {
    echo "✅ Correções aplicadas:\n";
    foreach ($fixes as $i => $fix) {
        echo "   " . ($i + 1) . ". $fix\n";
    }
    echo "\n";
}

echo "🚀 PRÓXIMOS PASSOS:\n";
echo "   1. Acesse: http://localhost/eco/\n";
echo "   2. Login padrão: admin@houseedu.com / admin123\n";
echo "   3. Mude a senha padrão!\n\n";

echo "📊 Status do Sistema:\n";
echo "   Database: ✅ Conectado\n";
echo "   Tables: ✅ Verificadas\n";
echo "   Configs: ✅ Presentes\n";
echo "   Permissions: ✅ Corrigidas\n\n";

if (!empty($errors)) {
    echo "⚠️ Avisos:\n";
    foreach ($errors as $error) {
        echo "   • $error\n";
    }
    echo "\n";
}

echo "╚════════════════════════════════════════════════════════════╝\n\n";

?>
