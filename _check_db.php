<?php
require 'includes/db.php';
$stmt = $pdo->query('EXPLAIN SELECT * FROM videos');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
