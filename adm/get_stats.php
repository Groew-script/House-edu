<?php
session_start();
include_once("../conexao.php");

header('Content-Type: application/json');

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

function safeFetchCount($conexao, $query, $default = 0) {
    if (!$conexao) return $default;
    $result = mysqli_query($conexao, $query);
    if (!$result) return $default;
    $row = mysqli_fetch_assoc($result);
    return (int)($row['total'] ?? $default);
}

$stats = [
    'totalPosts' => safeFetchCount($conexao, "SELECT COUNT(*) as total FROM videos WHERE status = 'approved'"),
    'totalComent' => safeFetchCount($conexao, "SELECT COUNT(*) as total FROM comments"),
    'usuariosOnline' => safeFetchCount($conexao, "SELECT COUNT(*) as total FROM users WHERE status = 'active' AND last_access >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) AND role_id != 1"),
    'totalPendentes' => safeFetchCount($conexao, "SELECT COUNT(*) as total FROM videos WHERE status = 'pending'"),
    'postsExcluidos' => safeFetchCount($conexao, "SELECT stat_value as total FROM system_stats WHERE stat_key = 'deleted_videos'"),
    'usersExcluidos' => safeFetchCount($conexao, "SELECT stat_value as total FROM system_stats WHERE stat_key = 'deleted_users'"),
];

echo json_encode($stats);
?>
