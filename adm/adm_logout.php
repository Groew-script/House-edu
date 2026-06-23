<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

// Log logout before destruir a sessão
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

// Marca o usuário como offline no banco de dados
$stmt_offline = $pdo->prepare("UPDATE users SET status = 'inactive', last_access = NOW() WHERE id = ?");
$stmt_offline->execute([$user_id]);

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
header("Location: ../Home/");
exit;
?>
