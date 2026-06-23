<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['utilizador'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'Não autenticado']);
    exit;
}

include_once("../conexao.php");

$usuario_id = $_SESSION['utilizador']['ID'];

// Buscar notificações do usuário
$query = "SELECT * FROM notificacoes WHERE usuario_id = ? ORDER BY data DESC LIMIT 10";
$stmt = mysqli_prepare($conexao, $query);
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$notificacoes = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Contar notificações não lidas
$query_count = "SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0";
$stmt_count = mysqli_prepare($conexao, $query_count);
mysqli_stmt_bind_param($stmt_count, "i", $usuario_id);
mysqli_stmt_execute($stmt_count);
$result_count = mysqli_stmt_get_result($stmt_count);
$count = mysqli_fetch_assoc($result_count);

echo json_encode([
    'notificacoes' => $notificacoes,
    'total_nao_lidas' => $count['total']
]);

mysqli_close($conexao);
?>