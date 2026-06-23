<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $playlist_id = (int)$_GET['id'];
    $user_id = $_SESSION['utilizador']['ID'];

    try {
        // Verifica se a playlist pertence ao usuário
        $stmt_check = $pdo->prepare("SELECT id, name FROM playlists WHERE id = ? AND user_id = ?");
        $stmt_check->execute([$playlist_id, $user_id]);
        $playlist = $stmt_check->fetch();

        if ($playlist) {
            // Remove a playlist do banco de dados
            // Como o banco está configurado (ou deveria) com ON DELETE SET NULL em videos.playlist_id
            // ou se usarmos tabela pivô playlist_videos, podemos precisar deletar lá.
            // Para garantir, vamos fazer um UPDATE manual se usarem playlist_id em videos
            
            try {
                $stmt_upd = $pdo->prepare("UPDATE videos SET playlist_id = NULL WHERE playlist_id = ?");
                $stmt_upd->execute([$playlist_id]);
            } catch(PDOException $e) {}

            try {
                $stmt_pv = $pdo->prepare("DELETE FROM playlist_videos WHERE playlist_id = ?");
                $stmt_pv->execute([$playlist_id]);
            } catch(PDOException $e) {}

            $stmt_del = $pdo->prepare("DELETE FROM playlists WHERE id = ?");
            $stmt_del->execute([$playlist_id]);
            
            logAtividade($pdo, $user_id, 'playlist_delete', "Playlist '{$playlist['name']}' excluída.");
            header("Location: playlists.php?sucesso=playlist_deletada");
            exit;
        } else {
            header("Location: playlists.php?erro=nao_autorizado");
            exit;
        }
    } catch (PDOException $e) {
        header("Location: playlists.php?erro=falha_delecao");
        exit;
    }
} else {
    header("Location: playlists.php");
    exit;
}
?>
