<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=houseedu_premium', 'root', '');
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$pdo->prepare("UPDATE users SET password = ? WHERE email = 'admin@houseedu.com'")->execute([$hash]);
echo "Password updated for admin@houseedu.com\n";
$stmt = $pdo->query('SELECT id, name, email, password, role_id FROM users');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
