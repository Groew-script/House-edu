<?php
session_start();
include_once("../conexao.php");

if (!isset($_SESSION['utilizador'])) {
    exit;
}

$log_file = __DIR__ . '/debug.log';
if (file_exists($log_file)) {
    unlink($log_file);
}

echo "Log limpo";
?>
