<?php
require_once 'c:/xampp/htdocs/eco/includes/db.php';

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_progress (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            video_id INT NOT NULL,
            progress INT DEFAULT 0,
            status ENUM('watching', 'completed') DEFAULT 'watching',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");
    echo "user_progress table created.\n";

    // Fix categories
    $updates = [
        "Negócios" => "negocios",
        "Finanças" => "financas",
        "Cursos Técnicos" => "cursos-tecnicos"
    ];

    foreach ($updates as $name => $slug) {
        $stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE slug = ?");
        $stmt->execute([$name, $slug]);
    }
    echo "Categories updated.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
