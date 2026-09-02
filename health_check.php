<?php
/**
 * Health Check - System Status Verification
 * Verifica status de todas as camadas do sistema
 */

echo "=== HEALTH CHECK - HOUSE EDU ECO ===\n\n";

// 1. PHP Version
echo "1. PHP VERSION\n";
echo "   Version: " . phpversion() . "\n";
echo "   Status: " . (version_compare(phpversion(), '7.4.0', '>=') ? "✓ OK" : "✗ BAIXO") . "\n\n";

// 2. Database Connection
echo "2. DATABASE CONNECTION\n";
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
    echo "   Status: ✓ CONECTADO\n";
    echo "   Host: $db_host\n";
    echo "   Port: $db_port\n";
    echo "   Database: $db_name\n";
    
    // Check tables
    echo "\n3. DATABASE TABLES\n";
    $tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = '$db_name'");
    $tableList = $tables->fetchAll(PDO::FETCH_COLUMN);
    echo "   Total tables: " . count($tableList) . "\n";
    
    $expectedTables = ['users', 'roles', 'categories', 'videos', 'channels', 'comments', 'notifications', 'activity_logs'];
    foreach ($expectedTables as $table) {
        $status = in_array($table, $tableList) ? "✓" : "✗";
        echo "   $status $table\n";
    }
    
} catch (Exception $e) {
    echo "   Status: ✗ DESCONECTADO\n";
    echo "   Erro: " . $e->getMessage() . "\n";
}

echo "\n4. COMPOSER DEPENDENCIES\n";
$autoloadFile = __DIR__ . '/vendor/autoload.php';
echo "   vendor/autoload.php: " . (file_exists($autoloadFile) ? "✓ EXISTS" : "✗ MISSING") . "\n";

if (file_exists(__DIR__ . '/composer.lock')) {
    $composer = json_decode(file_get_contents(__DIR__ . '/composer.lock'), true);
    if ($composer && isset($composer['packages'])) {
        echo "   Packages installed: " . count($composer['packages']) . "\n";
    }
}

echo "\n5. CONFIGURATION FILES\n";
$configFiles = [
    '.env' => __DIR__ . '/.env',
    '.env.example' => __DIR__ . '/.env.example',
    'config/mail.php' => __DIR__ . '/config/mail.php',
    'includes/db.php' => __DIR__ . '/includes/db.php',
    'includes/Mailer.php' => __DIR__ . '/includes/Mailer.php'
];

foreach ($configFiles as $name => $path) {
    $status = file_exists($path) ? "✓" : "✗";
    echo "   $status $name\n";
}

echo "\n6. LOGS DIRECTORY\n";
$logsDir = __DIR__ . '/logs';
echo "   Status: " . (is_dir($logsDir) ? "✓ EXISTS" : "✗ MISSING") . "\n";
echo "   Writable: " . (is_writable($logsDir) ? "✓ YES" : "✗ NO") . "\n";

if (is_dir($logsDir)) {
    $logs = scandir($logsDir);
    foreach ($logs as $log) {
        if ($log !== '.' && $log !== '..') {
            $size = filesize($logsDir . '/' . $log);
            echo "   📄 $log (" . formatBytes($size) . ")\n";
        }
    }
}

echo "\n7. CRITICAL ENVIRONMENT VARIABLES\n";
if (file_exists(__DIR__ . '/.env')) {
    $env = parse_ini_file(__DIR__ . '/.env');
    if ($env) {
        echo "   APP_ENV: " . ($env['APP_ENV'] ?? 'NOT SET') . "\n";
        echo "   MAIL_HOST: " . ($env['MAIL_HOST'] ?? 'NOT SET') . "\n";
        echo "   MAIL_PORT: " . ($env['MAIL_PORT'] ?? 'NOT SET') . "\n";
        echo "   MAIL_USERNAME: " . (isset($env['MAIL_USERNAME']) ? "SET" : "NOT SET") . "\n";
        echo "   MAIL_PASSWORD: " . (isset($env['MAIL_PASSWORD']) ? "SET" : "NOT SET") . "\n";
    }
}

echo "\n=== END OF HEALTH CHECK ===\n";

function formatBytes($bytes) {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}
?>
