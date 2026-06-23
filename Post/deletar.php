<?php 
//Inicia a sessao
session_start();

//Inclua a variavel de conexao
include_once("../conexao.php");

//Verifica se existe um Id
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];

    // Primeiro, verifica se o post existe e se o usuário tem permissão
    $query = "SELECT * FROM postagem WHERE ID = ? LIMIT 1";
    $stmt_check = mysqli_prepare($conexao, $query);
    if (!$stmt_check) {
        die("Erro ao verificar post: " . mysqli_error($conexao));
    }
    mysqli_stmt_bind_param($stmt_check, "i", $id);
    mysqli_stmt_execute($stmt_check);
    $result = mysqli_stmt_get_result($stmt_check);
    $post = mysqli_fetch_assoc($result);

    if ($post) {
        // Verifica se o usuário é o autor do post ou admin (nivel_id == 1)
        if (isset($_SESSION['utilizador']) && ($post['Usuario_ID'] == $_SESSION['utilizador']['ID'] || $_SESSION['utilizador']['nivel_id'] == 1)) {
            
            // Apaga o vídeo da pasta media
            if (file_exists($post["Video"])) {
                unlink($post["Video"]);
            }

            // Deleta o registro do banco de dados
            $query_delete = "DELETE FROM postagem WHERE ID = ?";
            if ($stmt_del = mysqli_prepare($conexao, $query_delete)) {
                if (!$stmt_del) {
                    die("Erro ao deletar post: " . mysqli_error($conexao));
                }
                if (mysqli_stmt_execute($stmt_del)) {
                    // Incrementa o contador de posts excluídos
                    mysqli_query($conexao, "UPDATE postagem_excluida SET numero = numero + 1 WHERE Id = 1");
                    
                    header("Location: ..");
                    exit;
                } else {
                    echo "Erro ao apagar a postagem: " . mysqli_stmt_error($stmt_del);
                }
                mysqli_stmt_close($stmt_del);
            }
        } else {
            echo "Você não tem permissão para apagar esta postagem.";
        }
    } else {
        echo "Postagem não encontrada.";
    }
    mysqli_stmt_close($stmt_check);
}
?>
