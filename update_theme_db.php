<?php
require 'includes/db.php';

try {
    // Modify column to be ENUM
    $pdo->exec("ALTER TABLE users MODIFY COLUMN theme_preference ENUM('light', 'dark') DEFAULT 'light'");
    
    // Convert old values
    $pdo->exec("UPDATE users SET theme_preference = 'light' WHERE theme_preference = 'claro' OR theme_preference IS NULL");
    $pdo->exec("UPDATE users SET theme_preference = 'dark' WHERE theme_preference = 'escuro'");
    
    echo "Database updated successfully.\\n";
} catch (PDOException $e) {
    echo "Error updating database: " . $e->getMessage() . "\\n";
}
