<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cabeçalhos para impedir o cache do navegador
header("Cache-Control: no-cache, no-store, must-revalidate"); // HTTP 1.1.
header("Pragma: no-cache"); // HTTP 1.0.
header("Expires: 0"); // Proxies.


// Este script protege as páginas de acesso direto via URL.
// Ele funciona como uma "chave temporária" (permite refresh/F5).

$current_folder = basename(dirname($_SERVER['PHP_SELF'])); // Ex: Login, Criarconta, adm-login

// Mapeamento de pastas para rotas autorizadas
$map = [
    'Login' => 'login',
    'Criarconta' => 'criar_conta',
    'adm-login' => 'admin'
];

$expected_route = isset($map[$current_folder]) ? $map[$current_folder] : '';

$allow_key = "house_edu_auth_key";
$ttl_seconds = 10 * 60; // 10 minutos
$authorized_at = isset($_SESSION['authorized_route_at']) ? (int)$_SESSION['authorized_route_at'] : 0;
$is_fresh = $authorized_at > 0 && (time() - $authorized_at) <= $ttl_seconds;

// VERIFICAÇÃO:
if (
    !isset($_SESSION['authorized_route']) ||
    $_SESSION['authorized_route'] !== $expected_route ||
    !isset($_SESSION['route_key']) ||
    $_SESSION['route_key'] !== $allow_key ||
    !$is_fresh
) {
    // Se não houver a chave correta na sessão, bloqueia e manda para a Home com erro
    header("Location: ../Home/index.php?error=direto");
    exit;
}

// Não consumimos a chave aqui para não quebrar refresh/F5.
?>
