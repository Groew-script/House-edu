<?php
session_start();

require_once("../includes/db.php");
include_once("../csrf.php");

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$ajax_request = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($ajax_request) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Método inválido']);
        exit;
    }
    header("Location: ../index.php");
    exit;
}

if(isset($_POST['id']) && $_POST['id']!==''){

    if (!csrf_validate($_POST['csrf_token'] ?? null)) {
        if ($ajax_request) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Token CSRF inválido']);
            exit;
        }
        header("Location: ../index.php");
        exit;
    }

    if (!is_numeric($_POST['id'])) {
        header("Location: ../index.php");
        exit;
    }

    $id = (int)$_POST['id'];
    $usuario = (int)$_SESSION['utilizador']['ID'];

    $queryExiste = "SELECT 1 FROM gosto WHERE usuario_id = ? AND post_id = ? LIMIT 1";
    $stmtExiste = mysqli_prepare($conexao, $queryExiste);
    if (!$stmtExiste) {
        header("Location: ../post.php?id=$id");
        exit;
    }
    mysqli_stmt_bind_param($stmtExiste, "ii", $usuario, $id);
    mysqli_stmt_execute($stmtExiste);
    $resultExiste = mysqli_stmt_get_result($stmtExiste);
    $jaExiste = $resultExiste && mysqli_num_rows($resultExiste) > 0;
    mysqli_stmt_close($stmtExiste);

    if($jaExiste){
        if ($ajax_request) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Você já curtiu este vídeo.']);
            exit;
        }
        header("Location: ../post.php?id=$id");
        exit;
    }


    $query = "INSERT INTO gosto (usuario_id,post_id) VALUES (?, ?)";

    // Usando prepared statements
    if ($stmt = mysqli_prepare($conexao, $query)) {
        mysqli_stmt_bind_param($stmt, "ii", $usuario,$id);
        
        // Executando a consulta
        if (mysqli_stmt_execute($stmt)) {
            if ($ajax_request) {
                $countQuery = "SELECT COUNT(*) AS total FROM gosto WHERE post_id = ?";
                $countStmt = mysqli_prepare($conexao, $countQuery);
                if ($countStmt) {
                    mysqli_stmt_bind_param($countStmt, "i", $id);
                    mysqli_stmt_execute($countStmt);
                    $countResult = mysqli_stmt_get_result($countStmt);
                    $likes = 0;
                    if ($countResult) {
                        $row = mysqli_fetch_assoc($countResult);
                        $likes = (int)$row['total'];
                    }
                    mysqli_stmt_close($countStmt);
                }
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'likes' => $likes]);
                exit;
            }
            header("Location: ../post.php?id=$id");
            exit;
        } else {
            if ($ajax_request) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Erro ao inserir gosto.']);
                exit;
            }
            echo "Erro ao inserir gosto: " . mysqli_stmt_error($stmt);
        }

        // Fechando o statement
        mysqli_stmt_close($stmt);
    } else {
        if ($ajax_request) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Erro ao preparar a consulta.']);
            exit;
        }
        echo "Erro ao preparar a consulta: " . mysqli_error($conexao);
    }

    // Fechando a conexão
    mysqli_close($conexao);
}

?>
