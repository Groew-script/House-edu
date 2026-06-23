<?php
require_once "includes/db.php";

$email = "admin@houseedu.com";
$senha = "admin123";

echo "Testing login for $email with password $senha\n";

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    echo "User found in DB. Hash: " . $user['password'] . "\n";
    if (password_verify($senha, $user['password'])) {
        echo "Password VERIFIED successfully!\n";
    } else {
        echo "Password verification FAILED!\n";
        // Let's test a manual hash verify
        $manual_hash = password_hash($senha, PASSWORD_DEFAULT);
        echo "Manual hash of input: $manual_hash\n";
    }
} else {
    echo "User NOT found in DB!\n";
}
