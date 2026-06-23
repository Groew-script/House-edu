<?php

// Configurações do banco de dados
$db_host = "127.0.0.1";
$db_port = 3306;
$db_user = "root";
$db_pass = "";
$db_name = "houseedu_premium";

// Variável de conexão com o banco de dados usando TCP local
$conexao = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);

if (!$conexao) {
    // Se a conexão falhar, tenta com o nome alternativo 'houseedu_premium'
    $db_name_alt = "houseedu_premium";
    $conexao = mysqli_connect($db_host, $db_user, $db_pass, $db_name_alt, $db_port);
    
    if (mysqli_connect_errno()) {
        echo "Falha ao conectar: " . mysqli_connect_error();
        exit();
    }
}

// Segurança de sessão e cabeçalhos de cache
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

if (!headers_sent()) {
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");
}

// Expiração de sessão por inatividade (30 minutos)
$session_timeout = 1800;
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $session_timeout)) {
    // CORREÇÃO: NUNCA alterar status da conta na expiração de sessão.
    // O campo 'status' controla se a conta está ativa/suspensa, NÃO online/offline.
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
}

$_SESSION['LAST_ACTIVITY'] = time();

if (!isset($_SESSION['CREATED'])) {
    $_SESSION['CREATED'] = time();
} elseif (time() - $_SESSION['CREATED'] > $session_timeout) {
    session_regenerate_id(true);
    $_SESSION['CREATED'] = time();
}

// Atualiza apenas o último acesso do usuário logado. NUNCA altera status aqui.
if (isset($_SESSION['utilizador']['ID'])) {
    $uid = (int)$_SESSION['utilizador']['ID'];
    if ($uid > 0) {
        $stmt = mysqli_prepare($conexao, "UPDATE users SET last_access = NOW() WHERE id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $uid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }
}

// Define o charset para UTF-8
mysqli_set_charset($conexao, "utf8mb4");
