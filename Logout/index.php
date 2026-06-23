<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

// Log logout antes de destruir a sessão
require_once "../log_atividade.php";
$user_id = $_SESSION['utilizador']['ID'];
$details = '';

if (isset($_SESSION['atividade_session_start'])) {
    $start = new DateTime($_SESSION['atividade_session_start']);
    $now = new DateTime();
    $interval = $now->diff($start);
    $details = 'Duração da sessão: ' . $interval->format('%H:%I:%S');
}

logAtividade($pdo, $user_id, 'logout', $details);

// CORREÇÃO: NUNCA alterar status da conta no logout.
// O campo 'status' controla se a conta está ativa/suspensa, NÃO online/offline.
// Se quiser rastrear online/offline, use um campo separado 'is_online'.

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header("Location: ../Home/");
exit;
?>
