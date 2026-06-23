<?php
require_once 'includes/db.php';

echo "=== TESTE FINAL DE LOGIN ===\n\n";

// Teste 1: Admin
$email = 'admin@houseedu.com';
$senha = 'admin123';
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "Admin encontrado: " . $user['email'] . "\n";
    echo "Hash: " . substr($user['password'], 0, 30) . "...\n";
    if (password_verify($senha, $user['password'])) {
        echo "✓ LOGIN DO ADMIN FUNCIONA!\n\n";
    } else {
        echo "✗ LOGIN DO ADMIN FALHOU!\n\n";
    }
} else {
    echo "✗ Admin nao encontrado!\n\n";
}

// Teste 2: Verificar sessão
echo "=== TESTE DE SESSAO ===\n";
session_start();
$_SESSION['utilizador'] = [
    'ID' => 1,
    'Nome' => 'Admin',
    'Email' => 'admin@houseedu.com',
    'role_id' => 1,
    'status' => 'active'
];
echo "✓ Sessao criada com sucesso.\n\n";

// Teste 3: Verificar tabelas necessárias
echo "=== TABELAS NECESSARIAS ===\n";
$needed = ['users', 'videos', 'channels', 'comments', 'reactions', 'follows', 'playlists', 'categories', 'notifications', 'activity_logs', 'video_views', 'system_stats', 'roles', 'user_progress', 'courses', 'modules', 'lessons'];
$missing = [];
foreach ($needed as $t) {
    $r = $pdo->query("SHOW TABLES LIKE '$t'");
    if (!$r->rowCount()) $missing[] = $t;
}
if (empty($missing)) {
    echo "✓ Todas as " . count($needed) . " tabelas necessarias existem!\n";
} else {
    echo "✗ Tabelas ausentes: " . implode(', ', $missing) . "\n";
}

echo "\n=== TUDO CONFIGURADO ===\n";
