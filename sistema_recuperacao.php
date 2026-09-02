<?php
/**
 * SCRIPT DE RECUPERAÇÃO COMPLETA DO SISTEMA
 * Executa todas as correções necessárias
 */

echo "\n";
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║         HOUSE EDU ECO - SISTEMA DE RECUPERAÇÃO            ║\n";
echo "║              Auditoria + Correções Automáticas            ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

$startTime = microtime(true);
$errors = [];
$fixes = [];

// ═══════════════════════════════════════════════════════════════
// PASSO 1: CRIAR TABELA CATEGORIES
// ═══════════════════════════════════════════════════════════════
echo "📋 [PASSO 1] Verificando e criando tabela 'categories'...\n";

try {
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=houseedu_premium;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    // Verifica se existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'categories'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        echo "   ⏳ Criando tabela categories...\n";
        
        $pdo->exec("
            CREATE TABLE categories (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                slug VARCHAR(100) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        
        echo "   ✓ Tabela criada com sucesso!\n";
        $fixes[] = "Tabela 'categories' criada";
    } else {
        echo "   ✓ Tabela já existe\n";
    }
    
    // Insere categorias padrão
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
    
    $inserted = 0;
    $stmt = $pdo->prepare("INSERT IGNORE INTO categories (name, slug) VALUES (?, ?)");
    foreach ($categories as $cat) {
        if ($stmt->execute($cat)) $inserted++;
    }
    
    echo "   ✓ $inserted categorias verificadas/inseridas\n";
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM categories");
    $total = $stmt->fetch()['total'];
    echo "   ✓ Total de categorias: $total\n\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao criar tabela categories: " . $e->getMessage();
    echo "   ✗ ERRO: " . $e->getMessage() . "\n\n";
}

// ═══════════════════════════════════════════════════════════════
// PASSO 2: CORRIGIR PERMISSÕES DE /logs/
// ═══════════════════════════════════════════════════════════════
echo "📋 [PASSO 2] Corrigindo permissões de diretório /logs/...\n";

try {
    $logsDir = __DIR__ . '/logs';
    
    if (!is_dir($logsDir)) {
        mkdir($logsDir, 0777, true);
        echo "   ✓ Diretório /logs/ criado\n";
        $fixes[] = "Diretório /logs/ criado";
    }
    
    if (chmod($logsDir, 0777)) {
        echo "   ✓ Permissões de /logs/ corrigidas (0777)\n";
        $fixes[] = "Permissões de /logs/ corrigidas";
    }
    
    echo "\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao corrigir permissões: " . $e->getMessage();
    echo "   ⚠️ AVISO: " . $e->getMessage() . "\n\n";
}

// ═══════════════════════════════════════════════════════════════
// PASSO 3: CRIAR ARQUIVO .htaccess
// ═══════════════════════════════════════════════════════════════
echo "📋 [PASSO 3] Criando arquivo .htaccess...\n";

try {
    $htaccessPath = __DIR__ . '/.htaccess';
    
    if (!file_exists($htaccessPath)) {
        $htaccessContent = <<<'HTACCESS'
# House Edu - Apache Configuration
# Reescrever URLs e esconder o front controller

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /eco/
    
    # Bloquear acesso a arquivos sensíveis
    RewriteRule "^\.env$" - [F,L]
    RewriteRule "^\.env\.example$" - [F,L]
    RewriteRule "^composer\.(json|lock)$" - [F,L]
    RewriteRule "^database_setup\.sql$" - [F,L]
    RewriteRule "^\.git" - [F,L]
    
    # Reescrever para index.php
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule . index.php [L]
</IfModule>

# Segurança: bloquear acesso a arquivos sensíveis
<FilesMatch "\.(env|json|lock|sql)$">
    <IfModule mod_authz_core.c>
        Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Deny from all
    </IfModule>
</FilesMatch>

# Bloquear listagem de diretórios
Options -Indexes

# Segurança adicional
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options "nosniff"
    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-XSS-Protection "1; mode=block"
</IfModule>
HTACCESS;

        file_put_contents($htaccessPath, $htaccessContent);
        echo "   ✓ Arquivo .htaccess criado com sucesso!\n";
        $fixes[] = "Arquivo .htaccess criado";
    } else {
        echo "   ✓ Arquivo .htaccess já existe\n";
    }
    
    echo "\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao criar .htaccess: " . $e->getMessage();
    echo "   ✗ ERRO: " . $e->getMessage() . "\n\n";
}

// ═══════════════════════════════════════════════════════════════
// PASSO 4: ATUALIZAR .gitignore
// ═══════════════════════════════════════════════════════════════
echo "📋 [PASSO 4] Atualizando .gitignore...\n";

try {
    $gitignorePath = __DIR__ . '/.gitignore';
    $sensitiveFiles = ['.env', 'logs/', 'vendor/', '.DS_Store', '*.log'];
    
    $content = '';
    if (file_exists($gitignorePath)) {
        $content = file_get_contents($gitignorePath);
    }
    
    $updated = false;
    foreach ($sensitiveFiles as $file) {
        if (strpos($content, $file) === false) {
            $content .= $file . "\n";
            $updated = true;
        }
    }
    
    if ($updated) {
        file_put_contents($gitignorePath, $content);
        echo "   ✓ .gitignore atualizado com arquivos sensíveis\n";
        $fixes[] = ".gitignore atualizado";
    } else {
        echo "   ✓ .gitignore já contém as entradas necessárias\n";
    }
    
    echo "\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao atualizar .gitignore: " . $e->getMessage();
    echo "   ⚠️ AVISO: " . $e->getMessage() . "\n\n";
}

// ═══════════════════════════════════════════════════════════════
// PASSO 5: TESTAR SISTEMA
// ═══════════════════════════════════════════════════════════════
echo "📋 [PASSO 5] Testando sistema...\n";

try {
    // Testar conexão
    $pdo = new PDO(
        "mysql:host=127.0.0.1;port=3306;dbname=houseedu_premium;charset=utf8mb4",
        "root",
        "",
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "   ✓ Conexão com banco de dados: OK\n";
    
    // Testar tabelas críticas
    $criticalTables = ['users', 'roles', 'categories', 'videos', 'channels'];
    $tablesOk = true;
    
    foreach ($criticalTables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "   ✓ Tabela '$table': OK\n";
        } else {
            echo "   ✗ Tabela '$table': AUSENTE\n";
            $tablesOk = false;
        }
    }
    
    // Testar arquivo .env
    $envFile = __DIR__ . '/.env';
    if (file_exists($envFile)) {
        echo "   ✓ Arquivo .env: ENCONTRADO\n";
    } else {
        echo "   ⚠️ Arquivo .env: NÃO ENCONTRADO (usar .env.example)\n";
    }
    
    // Testar PHPMailer
    $autoloadFile = __DIR__ . '/vendor/autoload.php';
    if (file_exists($autoloadFile)) {
        echo "   ✓ PHPMailer (Composer): OK\n";
    } else {
        echo "   ⚠️ PHPMailer: NÃO ENCONTRADO (executar: composer install)\n";
    }
    
    echo "\n";
    
} catch (Exception $e) {
    $errors[] = "Erro ao testar sistema: " . $e->getMessage();
    echo "   ✗ ERRO: " . $e->getMessage() . "\n\n";
}

// ═══════════════════════════════════════════════════════════════
// RELATÓRIO FINAL
// ═══════════════════════════════════════════════════════════════
echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║                    RELATÓRIO FINAL                         ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

echo "✅ CORREÇÕES EXECUTADAS:\n";
foreach ($fixes as $i => $fix) {
    echo "   " . ($i + 1) . ". $fix\n";
}

if (!empty($errors)) {
    echo "\n⚠️ AVISOS/ERROS:\n";
    foreach ($errors as $error) {
        echo "   • $error\n";
    }
}

$endTime = microtime(true);
$duration = round(($endTime - $startTime) * 1000, 2);

echo "\n";
echo "⏱️  Tempo total: {$duration}ms\n";
echo "\n";

if (empty($errors)) {
    echo "✅ SISTEMA PRONTO PARA USO!\n";
    echo "\n🚀 Próximos passos:\n";
    echo "   1. Acesse: http://localhost/eco/\n";
    echo "   2. Login: admin@houseedu.com / senha: admin123\n";
    echo "   3. Altere a senha padrão\n";
    echo "\n";
} else {
    echo "⚠️ Há alguns avisos - verifique acima\n\n";
}

echo "╚════════════════════════════════════════════════════════════╝\n\n";
?>
