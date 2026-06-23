<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

if (!csrf_validate($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo "CSRF Validation Failed";
    exit;
}

if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = (int)$_POST['id'];
    $video_id = isset($_POST['post']) ? (int)$_POST['post'] : 0;

    try {
        // Verifica permissão
        $stmt_check = $pdo->prepare("SELECT user_id FROM comments WHERE id = ? LIMIT 1");
        $stmt_check->execute([$id]);
        $comment_data = $stmt_check->fetch();

        if ($comment_data) {
            // Verifica se é o dono ou admin
            if (isset($_SESSION['utilizador']) && ($comment_data['user_id'] == $_SESSION['utilizador']['ID'] || $_SESSION['utilizador']['role_id'] == 1)) {
                $stmt_del = $pdo->prepare("DELETE FROM comments WHERE id = ?");
                if ($stmt_del->execute([$id])) {
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false)) {
                        echo "success";
                    } else {
                        header("Location: ../post.php?id=$video_id");
                    }
                    exit;
                }
            } else {
                http_response_code(403);
                echo "Sem permissão.";
            }
        } else {
            http_response_code(404);
            echo "Comentário não encontrado.";
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo "Erro: " . $e->getMessage();
    }
}
?>

