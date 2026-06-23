<?php
session_start();
include_once("../conexao.php");

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$usuario_id = $_SESSION['utilizador']['ID'];
$video_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$video_id) {
    header("Location: index.php");
    exit;
}

// Busca o vídeo e verifica se pertence ao usuário
$query = "SELECT p.* FROM postagem p 
          INNER JOIN canal c ON p.canal_id = c.id 
          WHERE p.ID = ? AND c.usuario_id = ?";
$stmt = mysqli_prepare($conexao, $query);
mysqli_stmt_bind_param($stmt, "ii", $video_id, $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$video = mysqli_fetch_assoc($result);

if (!$video) {
    header("Location: index.php?erro=video_nao_encontrado");
    exit;
}

// Deleta o arquivo de vídeo
$caminho_video = "../Post/" . $video['Video'];
if (file_exists($caminho_video)) {
    unlink($caminho_video);
}

// Primeiro, deleta todos os comentários associados ao vídeo
$delete_comments = "DELETE FROM comentario WHERE id_post = ?";
$stmt_comments = mysqli_prepare($conexao, $delete_comments);
mysqli_stmt_bind_param($stmt_comments, "i", $video_id);
mysqli_stmt_execute($stmt_comments);
mysqli_stmt_close($stmt_comments);

// Depois, deleta todos os gostos associados ao vídeo
$delete_likes = "DELETE FROM gosto WHERE post_id = ?";
$stmt_likes = mysqli_prepare($conexao, $delete_likes);
mysqli_stmt_bind_param($stmt_likes, "i", $video_id);
mysqli_stmt_execute($stmt_likes);
mysqli_stmt_close($stmt_likes);

// Por fim, deleta o vídeo
$delete_query = "DELETE FROM postagem WHERE ID = ?";
$delete_stmt = mysqli_prepare($conexao, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "i", $video_id);

if (mysqli_stmt_execute($delete_stmt)) {
    mysqli_query($conexao, "UPDATE postagem_excluida SET numero = numero + 1 WHERE Id = 1");
    header("Location: index.php?sucesso=video_deletado");
} else {
    header("Location: index.php?erro=falha_delecao");
}

mysqli_stmt_close($delete_stmt);
mysqli_close($conexao);
?>
