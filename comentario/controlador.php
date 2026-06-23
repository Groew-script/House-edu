<?php
require_once "../includes/db.php";
startSecureSession();
include_once("../csrf.php");

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    if (!isset($_SESSION['utilizador'])) {
        header("Location: ../Login/");
        exit;
    }

    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        header("Location: ../index.php");
        exit;
    }

    $texto = isset($_POST['texto']) ? trim($_POST['texto']) : '';
    $user_id = (int)$_SESSION['utilizador']['ID']; 
    $video_id = isset($_POST['id_post']) ? (int)$_POST['id_post'] : 0;

    if ($video_id <= 0 || $texto === '') {
        header("Location: ../index.php");
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO comments (content, video_id, user_id) VALUES (?, ?, ?)");
        if ($stmt->execute([$texto, $video_id, $user_id])) {
            header("Location: ../post.php?id=$video_id");
            exit;
        } else {
            echo "Erro ao inserir comentário.";
        }
    } catch (PDOException $e) {
        echo "Erro no banco de dados: " . $e->getMessage();
    }
}
?>

