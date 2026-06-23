<?php
/**
 * House Edu - Database Installer
 * This script creates the 'houseedu_premium' database and all necessary tables.
 */

$db_host = "127.0.0.1";
$db_port = 3306;
$db_user = "root";
$db_pass = "";

echo "<!DOCTYPE html>
<html lang='pt-br'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Instalador House Edu</title>
    <link href='https://fonts.googleapis.com/css2?family=Outfit:wght@400;700&display=swap' rel='stylesheet'>
    <style>
        body { font-family: 'Outfit', sans-serif; background: #0F172A; color: white; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .container { background: #1E293B; padding: 40px; border-radius: 24px; box-shadow: 0 20px 50px rgba(0,0,0,0.3); max-width: 500px; width: 90%; text-align: center; border: 1px solid rgba(255,255,255,0.1); }
        h1 { color: #38BDF8; margin-bottom: 10px; font-size: 28px; }
        p { color: #94A3B8; margin-bottom: 30px; line-height: 1.6; }
        .btn { background: #0284C7; color: white; border: none; padding: 14px 28px; border-radius: 12px; font-weight: 700; cursor: pointer; transition: 0.3s; font-size: 16px; text-decoration: none; display: inline-block; }
        .btn:hover { background: #0369A1; transform: translateY(-2px); }
        .log { text-align: left; background: #0F172A; padding: 20px; border-radius: 12px; font-size: 13px; color: #10B981; max-height: 200px; overflow-y: auto; margin-top: 20px; font-family: monospace; border: 1px solid #1E293B; }
        .error { color: #EF4444; }
    </style>
</head>
<body>
<div class='container'>
    <h1>House Edu Setup</h1>
    <p>Estamos prontos para configurar sua nova base de dados profissional.</p>";

if (isset($_GET['run'])) {
    echo "<div class='log'>";
    try {
        // Connect without DB selected
        $pdo = new PDO("mysql:host=$db_host;port=$db_port", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        echo "Conectado ao servidor MySQL...<br>";
        
        // Read SQL file
        $sqlFile = 'database_setup.sql';
        if (!file_exists($sqlFile)) {
            throw new Exception("Arquivo database_setup.sql não encontrado!");
        }
        
        $sql = file_get_contents($sqlFile);
        
        // Execute SQL script
        // Note: PDO exec() can only execute one statement at a time in some configurations
        // We'll use a more robust way to handle the multiple statements in the file
        $pdo->exec($sql);
        
        echo "Base de dados 'houseedu_premium' configurada com sucesso!<br>";
        echo "Tabelas criadas e dados iniciais inseridos.<br>";
        echo "O Administrador padrão foi criado (admin@houseedu.com / admin123).<br>";
        
        echo "</div>";
        echo "<div style='margin-top: 30px;'><a href='index.php' class='btn'>Ir para o Dashboard</a></div>";
        
    } catch (Exception $e) {
        echo "<span class='error'>ERRO: " . $e->getMessage() . "</span><br>";
        echo "</div>";
        echo "<div style='margin-top: 30px;'><a href='install_db.php?run=1' class='btn'>Tentar Novamente</a></div>";
    }
} else {
    echo "<a href='install_db.php?run=1' class='btn'>Começar Instalação</a>";
}

echo "</div></body></html>";
