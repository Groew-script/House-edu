<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

// Processa ações do admin
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['acao'])) {
        if (!csrf_validate($_POST['csrf_token'] ?? '')) {
            header("Location: canais.php?erro=csrf");
            exit;
        }

        try {
            if ($_POST['acao'] === 'deletar_video') {
                $video_id = intval($_POST['video_id']);
                $stmt_del = $pdo->prepare("DELETE FROM videos WHERE id = ?");
                if ($stmt_del->execute([$video_id])) {
                    $pdo->exec("UPDATE system_stats SET stat_value = stat_value + 1 WHERE stat_key = 'deleted_videos'");
                    $_SESSION['msg_sucesso'] = "Vídeo deletado com sucesso!";
                }
            }

            if ($_POST['acao'] === 'deletar_todos') {
                $canal_id = intval($_POST['canal_id']);
                $stmt_del = $pdo->prepare("DELETE FROM videos WHERE channel_id = ?");
                if ($stmt_del->execute([$canal_id])) {
                    $_SESSION['msg_sucesso'] = "Todos os vídeos do canal foram apagados com sucesso.";
                }
            }

            if ($_POST['acao'] === 'deletar_canal') {
                $canal_id = intval($_POST['canal_id']);
                $pdo->beginTransaction();

                // Busca dados do canal para limpar arquivos
                $stmt_c = $pdo->prepare("SELECT * FROM channels WHERE id = ?");
                $stmt_c->execute([$canal_id]);
                $canal = $stmt_c->fetch();

                if (!$canal) {
                    throw new Exception('Canal não encontrado.');
                }

                // Busca caminhos dos vídeos para apagar arquivos
                $stmt_v = $pdo->prepare("SELECT video_path FROM videos WHERE channel_id = ?");
                $stmt_v->execute([$canal_id]);
                $videos = $stmt_v->fetchAll();

                // Deletar canal (Cascade cuidará dos vídeos, comentários, etc no banco)
                $stmt_delc = $pdo->prepare("DELETE FROM channels WHERE id = ?");
                $stmt_delc->execute([$canal_id]);

                // Remove arquivos físicos
                $base_dir = __DIR__ . '/../';
                if ($canal['profile_image'] && file_exists($base_dir . 'meuCanal/imagens/' . $canal['profile_image'])) {
                    unlink($base_dir . 'meuCanal/imagens/' . $canal['profile_image']);
                }
                
                foreach ($videos as $video) {
                    $v_path = $base_dir . 'Post/' . $video['video_path'];
                    if (file_exists($v_path)) {
                        unlink($v_path);
                    }
                }

                $pdo->commit();
                $_SESSION['msg_sucesso'] = "Canal e todo o seu conteúdo foram apagados com sucesso.";
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $_SESSION['msg_erro'] = "Falha na ação: " . $e->getMessage();
        }
    }

    header("Location: canais.php");
    exit;
}

// Busca todos os canais com nome do dono
$stmt_canais = $pdo->query("SELECT c.*, u.name as owner_name FROM channels c INNER JOIN users u ON c.user_id = u.id ORDER BY c.id DESC");
$canais = $stmt_canais->fetchAll();

// Busca vídeos de cada canal para o modal
$videos_por_canal = [];
foreach ($canais as $canal) {
    $stmt_v = $pdo->prepare("SELECT * FROM videos WHERE channel_id = ? ORDER BY created_at DESC");
    $stmt_v->execute([$canal['id']]);
    $videos_por_canal[$canal['id']] = $stmt_v->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="inteAdm.css">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <title>Gerenciar Canais - House Edu</title>
    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        
        .page-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-dark);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .badge-count {
            background: rgba(0, 74, 173, 0.1);
            color: var(--primary);
            padding: 6px 14px;
            border-radius: 20px;
            font-weight: 800;
            font-size: 14px;
            border: 1px solid rgba(0, 74, 173, 0.2);
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .success-message {
            background: #DCFCE7; border: 1px solid #22C55E; color: #166534;
            padding: 16px; border-radius: 12px; margin-bottom: 24px;
            display: flex; justify-content: space-between; align-items: center;
            font-weight: 600;
        }
        .error-message {
            background: #FEE2E2; border: 1px solid #FECACA; color: #9B1C1C;
            padding: 16px; border-radius: 12px; margin-bottom: 24px;
            display: flex; justify-content: space-between; align-items: center;
            font-weight: 600;
        }
        .msg-close {
            background: none; border: none; font-size: 20px; cursor: pointer; color: inherit;
        }

        /* ==== Mini Banners (Canais) ==== */
        .channels-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .channel-banner {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0, 74, 173, 0.06);
            border: 1px solid #E2E8F0;
            display: flex;
            align-items: stretch;
            transition: transform 0.2s, box-shadow 0.2s;
            overflow: hidden;
            position: relative;
        }

        .channel-banner:hover {
            box-shadow: 0 8px 32px rgba(0, 74, 173, 0.1);
            transform: translateY(-2px);
        }

        .c-icon-area {
            width: 140px;
            background: #F8FAFC;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #E2E8F0;
        }

        .c-avatar {
            width: 80px;
            height: 80px;
            border-radius: 20px;
            background: rgba(0, 74, 173, 0.1);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: 800;
            object-fit: cover;
        }

        .c-info {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .c-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 6px;
        }

        .c-owner {
            font-size: 13px;
            font-weight: 600;
            color: #64748B;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .c-desc {
            font-size: 14px;
            color: #475569;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .c-stats {
            display: flex;
            gap: 16px;
            margin-top: 16px;
        }

        .stat-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F1F5F9;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            color: #475569;
        }

        .c-actions {
            padding: 24px;
            border-left: 1px dashed #CBD5E1;
            background: #F8FAFC;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 12px;
            width: 220px;
        }

        .btn-view {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s;
            font-family: inherit;
        }
        .btn-view:hover { background: #003b8a; transform: translateY(-1px); }

        .btn-delete-c {
            background: #FFF1F2;
            color: #E11D48;
            border: 1px solid #FECDD3;
            padding: 12px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: 0.2s;
            font-family: inherit;
        }
        .btn-delete-c:hover { background: #FFE4E6; color: #BE123C; }

        /* ==== Modal estilo Mini Banner ==== */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(8px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-box {
            background: #F4F7FE;
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            border-radius: 24px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.2);
        }

        .m-header {
            background: white;
            padding: 24px 32px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        .m-header h2 { font-size: 22px; font-weight: 800; color: var(--text-dark); margin: 0; display: flex; align-items: center; gap: 10px; }
        .m-header p { font-size: 13px; color: #64748B; margin: 4px 0 0 34px; font-weight: 500; }

        .close-btn {
            background: #F1F5F9;
            color: #64748B;
            border: none;
            width: 40px; height: 40px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: 0.2s;
        }
        .close-btn:hover { background: #E2E8F0; color: #0F172A; }

        .m-body {
            padding: 24px 32px;
            overflow-y: auto;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        /* Banner do vídeo no modal */
        .video-banner {
            background: white;
            border-radius: 16px;
            border: 1px solid #E2E8F0;
            display: flex;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: box-shadow 0.2s, transform 0.2s;
            min-height: 110px;
        }
        .video-banner:hover {
            box-shadow: 0 8px 28px rgba(0, 74, 173, 0.1);
            transform: translateY(-2px);
        }

        .vb-player {
            width: 200px;
            min-width: 200px;
            background: #0F172A;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
        }
        .vb-player video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .vb-player-label {
            position: absolute;
            bottom: 8px;
            left: 8px;
            background: rgba(0,0,0,0.65);
            color: white;
            font-size: 10px;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 6px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .vb-info {
            padding: 18px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 6px;
            min-width: 0;
        }
        .vb-title {
            font-size: 15px;
            font-weight: 800;
            color: #1B2559;
            line-height: 1.3;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .vb-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .vb-date {
            font-size: 12px;
            font-weight: 600;
            color: #64748B;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .vb-status {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
            letter-spacing: 0.3px;
        }
        .vb-status.approved  { background: #DCFCE7; color: #166534; }
        .vb-status.pending   { background: #FEF9C3; color: #854D0E; }
        .vb-status.rejected  { background: #FEE2E2; color: #9B1C1C; }

        .vb-actions {
            padding: 16px 20px;
            border-left: 1px dashed #E2E8F0;
            background: #F8FAFC;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 10px;
            min-width: 155px;
        }

        .btn-watch {
            background: #004AAD;
            color: white;
            border: none;
            padding: 10px 14px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 13px;
            transition: background 0.2s, transform 0.2s;
            white-space: nowrap;
        }
        .btn-watch:hover { background: #003b8a; transform: translateY(-1px); }

        .btn-del-vid {
            background: white;
            color: #E11D48;
            border: 1.5px solid #FECDD3;
            padding: 10px 14px;
            border-radius: 10px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font-size: 13px;
            font-family: inherit;
            transition: background 0.2s, border-color 0.2s;
            white-space: nowrap;
        }
        .btn-del-vid:hover { background: #FFF1F2; border-color: #E11D48; }

        .btn-del-all {
            background: #EF4444;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background 0.2s;
            font-family: inherit;
            white-space: nowrap;
        }
        .btn-del-all:hover { background: #DC2626; }

        @media (max-width: 900px) {
            .channel-banner { flex-direction: column; }
            .c-icon-area { width: 100%; padding: 20px; border-right: none; border-bottom: 1px solid #E2E8F0; }
            .c-actions { width: 100%; border-left: none; border-top: 1px dashed #CBD5E1; flex-direction: row; }

            .video-banner { flex-direction: column; }
            .vb-player { width: 100%; min-width: unset; aspect-ratio: 16/9; }
            .vb-actions { border-left: none; border-top: 1px dashed #E2E8F0; flex-direction: row; min-width: unset; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main class="caixasgeral">
        <div class="page-header">
            <h1>
                <div style="background: rgba(0,74,173,0.1); width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                    <i data-lucide="tv-2"></i>
                </div>
                Canais Educacionais
            </h1>
            <div class="badge-count">
                <i data-lucide="layers"></i>
                <?= count($canais) ?> <?= count($canais) === 1 ? 'Canal' : 'Canais' ?>
            </div>
        </div>

        <?php if (isset($_SESSION['msg_sucesso'])): ?>
            <div class="success-message">
                <span><i data-lucide="check-circle" style="vertical-align: middle; margin-right: 8px;"></i> <?= $_SESSION['msg_sucesso'] ?></span>
                <button class="msg-close" onclick="this.parentElement.remove()">×</button>
            </div>
            <?php unset($_SESSION['msg_sucesso']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['msg_erro'])): ?>
            <div class="error-message">
                <span><i data-lucide="alert-circle" style="vertical-align: middle; margin-right: 8px;"></i> <?= $_SESSION['msg_erro'] ?></span>
                <button class="msg-close" onclick="this.parentElement.remove()">×</button>
            </div>
            <?php unset($_SESSION['msg_erro']); ?>
        <?php endif; ?>

        <?php if (empty($canais)): ?>
            <div style="text-align: center; padding: 80px 20px; background: white; border-radius: 20px; border: 2px dashed #CBD5E1; color: #64748B;">
                <i data-lucide="tv" style="width: 48px; height: 48px; opacity: 0.5; margin-bottom: 16px;"></i>
                <h2>Nenhum Canal</h2>
                <p>Ainda não há canais criados na plataforma.</p>
            </div>
        <?php else: ?>
            <div class="channels-list">
                <?php foreach ($canais as $c): ?>
                <div class="channel-banner">
                    <div class="c-icon-area">
                        <?php if(!empty($c['profile_image'])): ?>
                            <img src="../meuCanal/imagens/<?= htmlspecialchars($c['profile_image']) ?>" alt="Capa" class="c-avatar">
                        <?php else: ?>
                            <div class="c-avatar"><?= mb_substr($c['name'], 0, 1) ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="c-info">
                        <div class="c-title"><?= htmlspecialchars($c['name']) ?></div>
                        <div class="c-owner"><i data-lucide="user-check" style="width: 14px;"></i> Prof. <?= htmlspecialchars($c['owner_name']) ?></div>
                        <div class="c-desc"><?= htmlspecialchars($c['description'] ?: 'Sem descrição.') ?></div>
                        
                        <div class="c-stats">
                            <span class="stat-badge"><i data-lucide="calendar"></i> <?= isset($c['created_at']) ? date('d/m/Y', strtotime($c['created_at'])) : 'N/A' ?></span>
                            <span class="stat-badge" style="background: rgba(0,74,173,0.05); color: var(--primary);">
                                <i data-lucide="video"></i> <?= count($videos_por_canal[$c['id']] ?? []) ?> Aulas
                            </span>
                        </div>
                    </div>

                    <div class="c-actions">
                        <button class="btn-view" onclick="abrirModalVideos(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['name'])) ?>', '<?= htmlspecialchars(addslashes($c['profile_image'] ?? '')) ?>')">
                            <i data-lucide="eye"></i> Acessar Aulas
                        </button>
                        
                        <form method="POST" onsubmit="return confirmarDelecaoCanal(event, this)">
                            <input type="hidden" name="acao" value="deletar_canal">
                            <input type="hidden" name="canal_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                            <button type="submit" class="btn-delete-c" style="width: 100%;">
                                <i data-lucide="trash-2"></i> Apagar Canal
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal de Vídeos (Mini Banners) -->
    <div id="modalVideos" class="modal-overlay">
        <div class="modal-box">
            <div class="m-header">
                <div>
                    <h2 id="modalTitulo"><i data-lucide="tv-2" style="color: var(--primary);"></i> Canal</h2>
                    <p>Gerenciamento de aulas publicadas neste canal.</p>
                </div>
                <div style="display: flex; gap: 16px; align-items: center;">
                    <form id="formDeletarTodos" method="POST" onsubmit="return confirmarDelecaoTodos(event, this)">
                        <input type="hidden" name="acao" value="deletar_todos">
                        <input type="hidden" name="canal_id" id="canalIdDeletarTodos">
                        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                        <button type="submit" class="btn-del-all"><i data-lucide="alert-triangle" style="width: 18px;"></i> Apagar Tudo</button>
                    </form>
                    <button class="close-btn" onclick="fecharModalVideos()"><i data-lucide="x"></i></button>
                </div>
            </div>
            <div class="m-body" id="modalBodyVideos">
                <!-- Vídeos injetados via JS -->
            </div>
        </div>
    </div>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        function confirmarDelecaoCanal(e, form) {
            e.preventDefault();
            Swal.fire({
                title: 'Apagar Canal?',
                text: 'Esta ação apagará o canal e todas as suas aulas permanentemente.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, apagar canal',
                cancelButtonText: 'Cancelar',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        }

        function confirmarDelecaoTodos(e, form) {
            e.preventDefault();
            Swal.fire({
                title: 'Apagar Todas as Aulas?',
                text: 'Isso removerá todo o conteúdo deste canal. O canal em si continuará existindo.',
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, apagar todas',
                cancelButtonText: 'Cancelar',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        }

        function confirmarDelecaoVideo(e, form) {
            e.preventDefault();
            Swal.fire({
                title: 'Apagar Aula?',
                text: 'O vídeo será removido permanentemente.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, apagar',
                cancelButtonText: 'Cancelar',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) form.submit();
            });
        }

        function abrirModalVideos(canalId, canalNome, canalImagem) {
            const modal = document.getElementById('modalVideos');
            const titulo = document.getElementById('modalTitulo');
            const body = document.getElementById('modalBodyVideos');
            document.getElementById('canalIdDeletarTodos').value = canalId;
            
            let iconeHtml = '';
            if (canalImagem && canalImagem.trim() !== '') {
                iconeHtml = `<img src="../meuCanal/imagens/${canalImagem}" style="width: 36px; height: 36px; border-radius: 10px; object-fit: cover; margin-right: 12px; border: 1px solid #E2E8F0;">`;
            } else {
                iconeHtml = `<div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(0,74,173,0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; margin-right: 12px; font-size: 18px; font-weight: 800;">${canalNome.charAt(0)}</div>`;
            }

            titulo.innerHTML = `<div style="display: flex; align-items: center;">${iconeHtml} ${canalNome}</div>`;
            
            const videos = <?= json_encode($videos_por_canal) ?>;
            const canalVideos = videos[canalId] || [];
            
            if (canalVideos.length === 0) {
                body.innerHTML = `
                    <div style="text-align:center; padding: 40px; color: #64748B;">
                        <i data-lucide="film" style="width: 48px; height: 48px; opacity: 0.5; margin-bottom: 12px;"></i>
                        <h3>Nenhuma aula disponível</h3>
                        <p style="font-size: 14px;">Este canal ainda não possui conteúdo publicado.</p>
                    </div>`;
                document.getElementById('formDeletarTodos').style.display = 'none';
            } else {
                document.getElementById('formDeletarTodos').style.display = 'flex';
                let html = '';
                canalVideos.forEach(video => {
                    const dataObj = new Date(video.created_at);
                    const data = dataObj.toLocaleDateString('pt-BR');
                    const hora = dataObj.toLocaleTimeString('pt-BR', {hour: '2-digit', minute:'2-digit'});
                    
                    html += `
                        <div class="video-banner">
                            <div class="vb-player">
                                <video preload="metadata">
                                    <source src="../Post/${video.video_path}">
                                </video>
                                <div class="vb-player-label">&#9654; Aula</div>
                            </div>
                            <div class="vb-info">
                                <div class="vb-title">${video.title}</div>
                                <div class="vb-meta">
                                    <div class="vb-date">
                                        <i data-lucide="calendar" style="width: 13px; height: 13px;"></i>
                                        ${data} &bull; ${hora}
                                    </div>
                                    <span class="vb-status ${video.status || 'pending'}">
                                        ${video.status === 'approved' ? '&#10003; Aprovada' : video.status === 'rejected' ? '&#10007; Rejeitada' : '&#9679; Pendente'}
                                    </span>
                                </div>
                            </div>
                            <div class="vb-actions">
                                <a href="../post.php?id=${video.id}" target="_blank" class="btn-watch">
                                    <i data-lucide="play-circle" style="width: 16px;"></i> Assistir Aula
                                </a>
                                <form method="POST" onsubmit="return confirmarDelecaoVideo(event, this)">
                                    <input type="hidden" name="acao" value="deletar_video">
                                    <input type="hidden" name="video_id" value="${video.id}">
                                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                                    <button type="submit" class="btn-del-vid" style="width: 100%;">
                                        <i data-lucide="trash-2" style="width: 15px;"></i> Apagar Aula
                                    </button>
                                </form>
                            </div>
                        </div>
                    `;
                });
                body.innerHTML = html;
            }
            
            modal.style.display = 'flex';
            if (typeof lucide !== 'undefined') { lucide.createIcons(); } // Recriar ícones injetados
        }

        function fecharModalVideos() {
            document.getElementById('modalVideos').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modalVideos');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        function confirmarSair(url) {
            Swal.fire({
                title: 'Encerrar Sessão?',
                text: "Deseja realmente sair do painel administrativo?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#004AAD',
                cancelButtonColor: '#ef4444',
                confirmButtonText: 'Sim, sair!',
                cancelButtonText: 'Não, cancelar',
                borderRadius: '20px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            })
        }
    </script>
</body>
</html>
