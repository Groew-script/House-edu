<?php
session_start();
require_once "../includes/db.php";

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$usuario_id = $_SESSION['utilizador']['ID'];

// Busca o canal do usuário usando PDO
$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$usuario_id]);
$meu_canal = $stmt_c->fetch();

if (!$meu_canal) {
    header("Location: ../index.php?erro=canal_nao_encontrado");
    exit;
}

// Se for POST com confirmação, processa a deleção
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_delecao'])) {
    $canal_id = $meu_canal['id'];
    
    try {
        $pdo->beginTransaction();
        
        // 1. Buscar todos os vídeos do canal
        $stmt_v = $pdo->prepare("SELECT id, video_path FROM videos WHERE channel_id = ?");
        $stmt_v->execute([$canal_id]);
        $videos = $stmt_v->fetchAll();

        if (count($videos) > 0) {
            $video_ids = array_column($videos, 'id');
            $placeholders = implode(',', array_fill(0, count($video_ids), '?'));

            // 2. Deletar comentários dos vídeos
            $stmt_dc = $pdo->prepare("DELETE FROM comments WHERE video_id IN ($placeholders)");
            $stmt_dc->execute($video_ids);

            // 3. Deletar reações (likes/dislikes)
            $stmt_dr = $pdo->prepare("DELETE FROM reactions WHERE video_id IN ($placeholders)");
            $stmt_dr->execute($video_ids);
            
            // 4. Deletar progresso dos vídeos
            $stmt_dp = $pdo->prepare("DELETE FROM user_progress WHERE video_id IN ($placeholders)");
            $stmt_dp->execute($video_ids);
            
            // 5. Remover vídeos das playlists
            $stmt_dpv = $pdo->prepare("DELETE FROM playlist_videos WHERE video_id IN ($placeholders)");
            $stmt_dpv->execute($video_ids);
        }

        // A. Buscar e deletar playlists do canal
        $stmt_pl = $pdo->prepare("SELECT id FROM playlists WHERE channel_id = ?");
        $stmt_pl->execute([$canal_id]);
        $playlists = $stmt_pl->fetchAll();

        if (count($playlists) > 0) {
            $playlist_ids = array_column($playlists, 'id');
            $pl_placeholders = implode(',', array_fill(0, count($playlist_ids), '?'));
            
            // A.1. Deletar vínculos de vídeos com essas playlists
            $stmt_dplv = $pdo->prepare("DELETE FROM playlist_videos WHERE playlist_id IN ($pl_placeholders)");
            $stmt_dplv->execute($playlist_ids);
            
            // A.2. Deletar as playlists do banco
            $stmt_dpl = $pdo->prepare("DELETE FROM playlists WHERE channel_id = ?");
            $stmt_dpl->execute([$canal_id]);
        }

        // 6. Deletar vídeos do banco
        $stmt_dvid = $pdo->prepare("DELETE FROM videos WHERE channel_id = ?");
        $stmt_dvid->execute([$canal_id]);

        // 7. Deletar imagens do servidor
        $imagens_dir = __DIR__ . '/imagens/';
        if (!empty($meu_canal['profile_image']) && file_exists($imagens_dir . $meu_canal['profile_image'])) {
            @unlink($imagens_dir . $meu_canal['profile_image']);
        }
        if (!empty($meu_canal['cover_image']) && file_exists($imagens_dir . $meu_canal['cover_image'])) {
            @unlink($imagens_dir . $meu_canal['cover_image']);
        }

        // 8. Deletar vídeos do servidor
        foreach ($videos as $video) {
            $video_file = __DIR__ . '/../Post/' . $video['video_path'];
            if (!empty($video['video_path']) && file_exists($video_file)) {
                @unlink($video_file);
            }
        }

        // 9. Deletar canal do banco
        $stmt_delc = $pdo->prepare("DELETE FROM channels WHERE id = ?");
        $stmt_delc->execute([$canal_id]);

        $pdo->commit();

        header("Location: ../perfil/index.php?info=canal_deletado");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("ERRO FATAL NA DELEÇÃO DO CANAL: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        :root {
            --primary: #004AAD;
            --primary-light: #0066FF;
            --text-dark: #1B2559;
            --text-muted: #64748B;
            --bg-light: #F4F7FE;
            --border-light: #E0E5F2;
            --error: #EE5D50;
            --error-light: #FEF2F2;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-light);
            background-image: radial-gradient(circle at top right, rgba(0, 102, 255, 0.05), transparent 400px);
            color: var(--text-dark);
            font-family: 'Outfit', 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            margin-bottom: 40px;
        }
        
        .brand-logo {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            padding: 8px;
            box-shadow: 0 8px 24px rgba(0, 74, 173, 0.15);
        }
        
        .brand span {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            letter-spacing: -0.5px;
        }

        .modal {
            background: white;
            border-radius: 28px;
            padding: 48px;
            box-shadow: 0 20px 60px rgba(112, 144, 176, 0.1);
            border: 1px solid rgba(224, 229, 242, 0.5);
            max-width: 520px;
            width: 100%;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .modal::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: var(--error);
        }

        .modal-icon-wrapper {
            width: 80px;
            height: 80px;
            background: var(--error-light);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            color: var(--error);
        }

        .modal h1 {
            font-size: 28px;
            font-weight: 900;
            color: var(--text-dark);
            margin-bottom: 16px;
            letter-spacing: -0.5px;
        }

        .modal p {
            font-size: 16px;
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 32px;
        }

        .warning-box {
            background: var(--error-light);
            border: 1px solid rgba(238, 93, 80, 0.2);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 36px;
            text-align: left;
        }

        .warning-box strong {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            color: #B91C1C;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .warning-box ul {
            list-style: none;
            padding-left: 0;
        }

        .warning-box li {
            font-size: 14px;
            color: #991B1B;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .warning-box li::before {
            content: '';
            width: 6px;
            height: 6px;
            background: var(--error);
            border-radius: 50%;
            display: inline-block;
        }

        .buttons {
            display: flex;
            gap: 16px;
        }

        .btn {
            padding: 16px 28px;
            border: none;
            border-radius: 16px;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1;
        }

        .btn-danger {
            background: var(--error);
            color: white;
            box-shadow: 0 8px 24px rgba(238, 93, 80, 0.25);
        }

        .btn-danger:hover {
            transform: translateY(-2px);
            background: #D94639;
            box-shadow: 0 12px 32px rgba(238, 93, 80, 0.35);
        }

        .btn-cancel {
            background: var(--bg-light);
            color: var(--text-dark);
            border: 1px solid var(--border-light);
        }

        .btn-cancel:hover {
            background: #E2E8F0;
        }
    </style>
    <title>Deletar Canal - House Edu</title>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <a href="../index.php" class="brand">
        <img src="../ini_elementos_icon.png" alt="House Edu" class="brand-logo">
        <span>House Edu.</span>
    </a>

    <div class="modal">
        <div class="modal-icon-wrapper">
            <i data-lucide="alert-triangle" style="width: 40px; height: 40px;"></i>
        </div>
        
        <h1>Deletar Canal Permanentemente?</h1>
        <p>Esta ação é extrema e <strong>não pode ser desfeita</strong>. Todos os seus dados serão apagados instantaneamente dos nossos servidores.</p>
        
        <div class="warning-box">
            <strong><i data-lucide="alert-circle" style="width: 18px; height: 18px;"></i> O que vai acontecer:</strong>
            <ul>
                <li>Seu canal será completamente apagado</li>
                <li>Todos os seus vídeos serão excluídos</li>
                <li>Comentários e interações serão perdidos</li>
                <li>Você perderá acesso como criador de conteúdo</li>
            </ul>
        </div>

        <form method="POST" style="width: 100%;">
            <div class="buttons">
                <a href="editar_canal.php" class="btn btn-cancel">Cancelar</a>
                <button type="submit" name="confirmar_delecao" value="1" class="btn btn-danger">
                    <i data-lucide="trash-2" style="width: 18px; height: 18px;"></i> Sim, Deletar Canal
                </button>
            </div>
        </form>
    </div>
    
    <script>if (typeof lucide !== 'undefined') { lucide.createIcons(); }</script>
</body>
</html>
