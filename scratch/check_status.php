<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=houseedu_premium', 'root', '');
$stmt = $pdo->query('DESCRIBE courses');
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
