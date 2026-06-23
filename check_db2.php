<?php
require 'includes/db.php';
$stmt = $pdo->query("SELECT email, reset_token, reset_expires_at FROM users WHERE email='williammateta.dev@gmail.com'");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
