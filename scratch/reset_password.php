<?php
require_once "includes/db.php";
$email = "paulo2@gmail.com";
$new_pass = "123456";
$hash = password_hash($new_pass, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
if ($stmt->execute([$hash, $email])) {
    echo "Password for $email has been reset to: $new_pass\n";
} else {
    echo "Failed to reset password.\n";
}
