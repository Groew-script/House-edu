<?php
session_start();
include_once("../conexao.php");

header('Content-Type: application/json');

if (!isset($_SESSION['utilizador'])) {
    echo json_encode(['error' => 'nao_logado']);
    exit;
}

$usuario_id = $_SESSION['utilizador']['ID'];

// Busca notificações não lidas
$query = "SELECT id, mensagem, created_at FROM notificacoes WHERE usuario_id = ? AND lida = 0 ORDER BY created_at DESC";
$stmt = mysqli_prepare($conexao, $query);
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$notificacoes = mysqli_fetch_all($result, MYSQLI_ASSOC);

echo json_encode([
    'total' => count($notificacoes),
    'items' => $notificacoes
]);

mysqli_close($conexao);
?>
