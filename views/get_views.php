<?php
include_once("../conexao.php");

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['error' => 'id_invalido']);
    exit;
}

$id = (int)$_GET['id'];

// Busca as visualizações atuais e o tempo da última view
$query = "SELECT views, created_at FROM postagem WHERE ID = ?";
$stmt = mysqli_prepare($conexao, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$dados = mysqli_fetch_assoc($result);

if ($dados) {
    // Calcula tempo relativo básico (apenas para o JSON se necessário)
    $agora = time();
    $data_post = strtotime($dados['created_at']);
    $diff = $agora - $data_post;
    
    $tempo = "agora mesmo";
    if ($diff > 3600*24*365) $tempo = "há " . floor($diff/(3600*24*365)) . " anos";
    elseif ($diff > 3600*24*30) $tempo = "há " . floor($diff/(3600*24*30)) . " meses";
    elseif ($diff > 3600*24) $tempo = "há " . floor($diff/(3600*24)) . " dias";
    elseif ($diff > 3600) $tempo = "há " . floor($diff/3600) . " horas";
    elseif ($diff > 60) $tempo = "há " . floor($diff/60) . " minutos";

    echo json_encode([
        'success' => true,
        'views' => number_format($dados['views']),
        'raw_views' => $dados['views'],
        'relative_time' => $tempo
    ]);
} else {
    echo json_encode(['error' => 'nao_encontrado']);
}

mysqli_close($conexao);
?>
