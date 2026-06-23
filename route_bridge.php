<?php
session_start();

// Chaves de acesso permitidas para o roteamento do sistema
$allow_key = "house_edu_auth_key";

if (!isset($_GET['target'])) {
    header("Location: Home/index.php");
    exit;
}

$target = $_GET['target'];

// Define a permissão de acesso para a página destino
$_SESSION['authorized_route'] = $target;
$_SESSION['route_key'] = $allow_key;
$_SESSION['authorized_route_at'] = time();

session_write_close(); // Garante que a sessão seja salva antes de redirecionar

switch ($target) {

    case 'login':
        header("Location: Login/index.php");
        break;
    case 'criar_conta':
        header("Location: Criarconta/index.php");
        break;
    case 'admin':
        header("Location: adm-login/index.php");
        break;
    default:
        header("Location: Home/index.php");
        break;
}
exit;
?>
