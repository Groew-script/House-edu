<?php
require_once "includes/db.php";
$email = "paulo2@gmail.com";
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();
if ($user) {
    echo "User found: " . $user['name'] . "\n";
    echo "Current Hash: " . $user['password'] . "\n";
} else {
    echo "User not found.\n";
}
