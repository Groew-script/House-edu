<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];
    
    try {
        if (isset($_POST['id']) && ($acao == 'aprovar' || $acao == 'recusar')) {
            $id = (int)$_POST['id'];
            
            // Busca informações do vídeo e do autor
            $stmt_i = $pdo->prepare("SELECT title, user_id FROM videos WHERE id = ?");
            $stmt_i->execute([$id]);
            $video_info = $stmt_i->fetch();
            
            if (!$video_info) {
                header("Location: verificacoes.php?erro=nao_encontrado");
                exit;
            }

            $novo_status = ($acao == 'aprovar') ? 'approved' : 'rejected';
            $mensagem = ($acao == 'aprovar') 
                ? "<i data-lucide='check-circle' class='icon-sm'></i> Seu vídeo '" . $video_info['title'] . "' foi verificado e já está disponível para todos!" 
                : "<i data-lucide='x-circle' class='icon-sm'></i> Seu vídeo '" . $video_info['title'] . "' não pôde ser publicado desta vez.";

            // Atualiza status do vídeo
            $stmt_u = $pdo->prepare("UPDATE videos SET status = ? WHERE id = ?");
            
            if ($stmt_u->execute([$novo_status, $id])) {
                // Cria notificação para o usuário
                $stmt_n = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_n->execute([$video_info['user_id'], $mensagem]);
                
                if (isset($_POST['redirect_playlist'])) {
                    header("Location: verificar_playlist.php?id=" . (int)$_POST['redirect_playlist'] . "&sucesso=" . $novo_status);
                } else {
                    header("Location: verificacoes.php?sucesso=" . $novo_status);
                }
            } else {
                if (isset($_POST['redirect_playlist'])) {
                    header("Location: verificar_playlist.php?id=" . (int)$_POST['redirect_playlist'] . "&erro=falha_atualizacao");
                } else {
                    header("Location: verificacoes.php?erro=falha_atualizacao");
                }
            }
        } elseif (isset($_POST['playlist_id']) && ($acao == 'aprovar_playlist' || $acao == 'recusar_playlist')) {
            $playlist_id = (int)$_POST['playlist_id'];
            
            // Busca informações da playlist e autor
            $stmt_p = $pdo->prepare("SELECT name, user_id FROM playlists WHERE id = ?");
            $stmt_p->execute([$playlist_id]);
            $playlist_info = $stmt_p->fetch();
            
            if (!$playlist_info) {
                header("Location: verificacoes.php?erro=playlist_nao_encontrada");
                exit;
            }

            $novo_status = ($acao == 'aprovar_playlist') ? 'approved' : 'rejected';
            $mensagem = ($acao == 'aprovar_playlist') 
                ? "<i data-lucide='check-circle' class='icon-sm'></i> Sua playlist '" . $playlist_info['name'] . "' teve todos os vídeos verificados e publicados!" 
                : "<i data-lucide='x-circle' class='icon-sm'></i> Os vídeos da sua playlist '" . $playlist_info['name'] . "' foram recusados pela moderação.";

            // Atualiza status de todos os vídeos pendentes dessa playlist
            $stmt_u = $pdo->prepare("UPDATE videos SET status = ? WHERE playlist_id = ? AND status = 'pending'");
            
            if ($stmt_u->execute([$novo_status, $playlist_id])) {
                // Cria notificação para o usuário
                $stmt_n = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
                $stmt_n->execute([$playlist_info['user_id'], $mensagem]);
                
                header("Location: verificacoes.php?sucesso=" . $novo_status . "_playlist");
            } else {
                header("Location: verificacoes.php?erro=falha_atualizacao_playlist");
            }
        } else {
            header("Location: verificacoes.php?erro=acao_invalida");
        }
    } catch (PDOException $e) {
        header("Location: verificacoes.php?erro=db_" . $e->getCode());
    }
} else {
    header("Location: verificacoes.php");
}
?>

