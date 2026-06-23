<?php
require_once 'includes/db.php';

echo "=== CORRECAO DE STATUS DOS USUARIOS ===\n\n";

// Restaura todos os usuarios que ficaram inativos por erro do logout/timeout
$stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE status = 'inactive'");
$stmt->execute();
$affected = $stmt->rowCount();

echo "Usuarios corrigidos (status 'inactive' -> 'active'): $affected\n";

// Verifica o status atual
$stmt = $pdo->query("SELECT id, email, status FROM users");
$users = $stmt->fetchAll();
echo "\nStatus atual dos usuarios:\n";
foreach ($users as $u) {
    echo "  ID: " . $u['id'] . " | Email: " . $u['email'] . " | Status: " . $u['status'] . "\n";
}

echo "\n=== CONCLUIDO ===\n";
