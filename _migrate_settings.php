<?php
require_once "includes/db.php";

try {
    // Drop table if exists for a clean slate
    // $pdo->exec("DROP TABLE IF EXISTS settings");
    
    // Create settings table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(50) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Default settings
    $defaults = [
        'platform_name' => 'House Edu',
        'admin_email' => 'admin@houseedu.com',
        'allow_registration' => '1',
        'allow_comments' => '1',
        'allow_likes' => '1',
        'maintenance_mode' => '0'
    ];

    $stmt = $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)");
    
    foreach ($defaults as $key => $value) {
        $stmt->execute([$key, $value]);
    }

    echo "Tabela 'settings' criada e populada com sucesso.\n";

} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage() . "\n";
}
