<?php
require_once 'c:/xampp/htdocs/eco/includes/db.php';
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($categories);
