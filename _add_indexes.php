<?php
require_once "includes/db.php";

try {
    // Add indexes for faster lookups
    $indexes = [
        "idx_status" => "status",
        "idx_category_id" => "category_id",
        "idx_channel_id" => "channel_id"
    ];

    foreach ($indexes as $name => $column) {
        try {
            // Check if index exists by querying SHOW INDEX
            $stmt = $pdo->prepare("SHOW INDEX FROM videos WHERE Key_name = ?");
            $stmt->execute([$name]);
            if ($stmt->rowCount() == 0) {
                $pdo->exec("ALTER TABLE videos ADD INDEX $name ($column)");
                echo "Índice $name criado.\n";
            } else {
                echo "Índice $name já existe.\n";
            }
        } catch (PDOException $e) {
            echo "Aviso ao criar $name: " . $e->getMessage() . "\n";
        }
    }
    
    // Composite index for the main query: WHERE status = 'approved' AND category_id = ? ORDER BY id DESC
    try {
        $stmt = $pdo->prepare("SHOW INDEX FROM videos WHERE Key_name = 'idx_status_category_id'");
        $stmt->execute();
        if ($stmt->rowCount() == 0) {
            $pdo->exec("ALTER TABLE videos ADD INDEX idx_status_category_id (status, category_id, id DESC)");
            echo "Índice composto idx_status_category_id criado.\n";
        }
    } catch (PDOException $e) {
        echo "Aviso ao criar índice composto: " . $e->getMessage() . "\n";
    }

    echo "Otimização da base de dados concluída.\n";

} catch (PDOException $e) {
    echo "Erro fatal: " . $e->getMessage() . "\n";
}
