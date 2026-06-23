<?php
require_once 'c:/xampp/htdocs/eco/includes/db.php';
$stmt = $pdo->query("DESCRIBE videos");
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($columns);
