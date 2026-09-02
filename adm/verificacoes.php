<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

try {
    // Busca Playlists com vídeos pendentes
    $query_playlists = "SELECT p.id, p.name as playlist_name, u.name as user_name, c.name as channel_name,
                               COUNT(v.id) as videos_count, MIN(v.created_at) as created_at,
                               (SELECT v2.video_path FROM videos v2 WHERE v2.playlist_id = p.id AND v2.status = 'pending' ORDER BY v2.created_at ASC LIMIT 1) as cover_video
                        FROM playlists p
                        INNER JOIN videos v ON p.id = v.playlist_id
                        LEFT JOIN channels c ON p.channel_id = c.id
                        INNER JOIN users u ON p.user_id = u.id
                        WHERE v.status = 'pending'
                        GROUP BY p.id, p.name, u.name, c.name";
    $stmt_p = $pdo->query($query_playlists);
    $playlists_pendentes = $stmt_p->fetchAll();

    // Busca vídeos avulsos pendentes
    $query = "SELECT v.*, c.name as channel_name, u.name as user_name 
              FROM videos v 
              LEFT JOIN channels c ON v.channel_id = c.id 
              INNER JOIN users u ON v.user_id = u.id 
              WHERE v.status = 'pending' AND v.playlist_id IS NULL
              ORDER BY v.created_at ASC";
    $stmt = $pdo->query($query);
    $pendentes = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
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
    <title>Verificações de Conteúdo - House Edu</title>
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

        .list-verificacoes {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .card-verificacao {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0, 74, 173, 0.06);
            border: 1px solid #E2E8F0;
            display: flex;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card-verificacao:hover {
            box-shadow: 0 8px 32px rgba(0, 74, 173, 0.1);
            transform: translateY(-2px);
        }

        .v-player-container {
            width: 320px;
            background: #0F172A;
            position: relative;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .v-player-container video {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .v-content {
            padding: 24px;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0; /* Impede que o flex vaze */
        }

        .v-title {
            font-size: 20px;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 12px;
            line-height: 1.3;
        }

        .v-meta-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .meta-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F8FAFC;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            border: 1px solid #E2E8F0;
        }

        .meta-badge i { width: 14px; height: 14px; color: #64748B; }

        .v-desc {
            font-size: 14px;
            color: #475569;
            line-height: 1.6;
            background: #F8FAFC;
            padding: 16px;
            border-radius: 12px;
            border: 1px dashed #CBD5E1;
            margin-bottom: 24px;
            flex: 1; /* Empurra os botões pra baixo */
        }

        .v-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
            font-family: inherit;
        }

        .btn-approve {
            background: #10B981;
            color: white;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .btn-approve:hover {
            background: #059669;
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3);
        }

        .btn-reject {
            background: #FFF1F2;
            color: #E11D48;
            border: 1px solid #FECDD3;
        }

        .btn-reject:hover {
            background: #FFE4E6;
            color: #BE123C;
        }

        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 20px;
            border: 2px dashed #CBD5E1;
            color: #64748B;
        }

        .empty-state-icon {
            width: 64px;
            height: 64px;
            background: #F8FAFC;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: #94A3B8;
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #E2E8F0;
        }

        .playlist-banner {
            cursor: pointer;
            position: relative;
        }

        .playlist-banner:hover::after {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.1);
            pointer-events: none;
        }

        /* Responsividade */
        @media (max-width: 1024px) {
            .card-verificacao { flex-direction: column; }
            .v-player-container { width: 100%; aspect-ratio: 16/9; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main class="caixasgeral">
        <div class="page-header">
            <h1>
                <div style="background: rgba(0,74,173,0.1); width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                    <i data-lucide="shield-check"></i>
                </div>
                Moderação Educacional
            </h1>
            <div class="badge-count">
                <i data-lucide="clock"></i>
                <?= (count($pendentes) + count($playlists_pendentes)) ?> Item(s) Pendente(s)
            </div>
        </div>

        <?php if (count($playlists_pendentes) > 0 || count($pendentes) > 0): ?>
            
            <?php if (count($playlists_pendentes) > 0): ?>
                <h2 class="section-title">Playlists Pendentes</h2>
                <div class="list-verificacoes" style="margin-bottom: 40px;">
                    <?php foreach ($playlists_pendentes as $playlist): ?>
                        <div class="card-verificacao">
                            <div class="v-player-container playlist-banner" onclick="window.location.href='verificar_playlist.php?id=<?= $playlist['id'] ?>'">
                                <video preload="metadata">
                                    <source src="<?= htmlspecialchars('../Post/' . $playlist['cover_video']) ?>#t=0.1">
                                    Seu navegador não suporta vídeos.
                                </video>
                                <div style="position: absolute; bottom: 10px; right: 10px; background: rgba(0,0,0,0.7); color: white; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: bold; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="list-video" style="width: 14px; height: 14px;"></i> <?= $playlist['videos_count'] ?> vídeos
                                </div>
                            </div>
                            
                            <div class="v-content">
                                <h3 class="v-title playlist-banner" onclick="window.location.href='verificar_playlist.php?id=<?= $playlist['id'] ?>'"><?= htmlspecialchars($playlist['playlist_name']) ?></h3>
                                
                                <div class="v-meta-grid">
                                    <span class="meta-badge">
                                        <i data-lucide="user"></i>
                                        Prof. <?= htmlspecialchars($playlist['user_name']) ?>
                                    </span>
                                    <?php if ($playlist['channel_name']): ?>
                                    <span class="meta-badge">
                                        <i data-lucide="tv"></i>
                                        Canal: <?= htmlspecialchars($playlist['channel_name']) ?>
                                    </span>
                                    <?php endif; ?>
                                    <span class="meta-badge">
                                        <i data-lucide="calendar"></i>
                                        Desde <?= date('d/m/Y', strtotime($playlist['created_at'])) ?>
                                    </span>
                                </div>

                                <div class="v-desc" style="cursor: pointer;" onclick="window.location.href='verificar_playlist.php?id=<?= $playlist['id'] ?>'">
                                    <strong>Resumo da Playlist:</strong><br>
                                    Clique aqui ou no banner para ver os vídeos contidos nesta playlist e gerenciá-los individualmente.
                                </div>

                                <form action="processar_verificacao.php" method="POST" class="v-actions" onsubmit="return confirmarAcao(event, this)">
                                    <input type="hidden" name="playlist_id" value="<?= $playlist['id'] ?>">
                                    <input type="hidden" name="acao" class="acao-input" value="">
                                    
                                    <button type="button" onclick="submeterForm(this, 'aprovar_playlist')" class="btn-action btn-approve">
                                        <i data-lucide="check-circle"></i> Verificar Playlist
                                    </button>
                                    <button type="button" onclick="submeterForm(this, 'recusar_playlist')" class="btn-action btn-reject">
                                        <i data-lucide="trash-2"></i> Apagar Playlist
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (count($pendentes) > 0): ?>
                <h2 class="section-title">Aulas Avulsas Pendentes</h2>
                <div class="list-verificacoes">
                    <?php foreach ($pendentes as $video): ?>
                        <div class="card-verificacao">
                            <div class="v-player-container">
                                <video controls preload="metadata">
                                    <source src="<?= htmlspecialchars('../Post/' . $video['video_path']) ?>">
                                    Seu navegador não suporta vídeos.
                                </video>
                            </div>
                            
                            <div class="v-content">
                                <h3 class="v-title"><?= htmlspecialchars($video['title']) ?></h3>
                                
                                <div class="v-meta-grid">
                                    <span class="meta-badge">
                                        <i data-lucide="user"></i>
                                        Prof. <?= htmlspecialchars($video['user_name']) ?>
                                    </span>
                                    <?php if ($video['channel_name']): ?>
                                    <span class="meta-badge">
                                        <i data-lucide="tv"></i>
                                        Canal: <?= htmlspecialchars($video['channel_name']) ?>
                                    </span>
                                    <?php endif; ?>
                                    <span class="meta-badge">
                                        <i data-lucide="calendar"></i>
                                        Enviado em <?= date('d/m/Y \à\s H:i', strtotime($video['created_at'])) ?>
                                    </span>
                                </div>

                                <div class="v-desc">
                                    <strong>Descrição do Conteúdo:</strong><br><br>
                                    <?= nl2br(htmlspecialchars($video['description'])) ?>
                                </div>

                                <form action="processar_verificacao.php" method="POST" class="v-actions" onsubmit="return confirmarAcao(event, this)">
                                    <input type="hidden" name="id" value="<?= $video['id'] ?>">
                                    <!-- Usamos um input hidden para a ação que for clicada -->
                                    <input type="hidden" name="acao" class="acao-input" value="">
                                    
                                    <button type="button" onclick="submeterForm(this, 'aprovar')" class="btn-action btn-approve">
                                        <i data-lucide="check-circle"></i> Aprovar e Publicar
                                    </button>
                                    <button type="button" onclick="submeterForm(this, 'recusar')" class="btn-action btn-reject">
                                        <i data-lucide="x-circle"></i> Recusar Conteúdo
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i data-lucide="check-square" style="width: 32px; height: 32px;"></i>
                </div>
                <h2 style="color: var(--text-dark); margin-bottom: 8px;">Tudo em dia!</h2>
                <p>Nenhuma aula ou playlist aguardando moderação no momento.</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        // Submissão dos botões
        function submeterForm(btn, acao) {
            const form = btn.closest('form');
            form.querySelector('.acao-input').value = acao;
            
            let config = {};
            if (acao === 'aprovar') {
                config = {
                    title: 'Aprovar Aula?',
                    text: 'Este conteúdo será publicado e ficará visível para os alunos.',
                    icon: 'question',
                    confirmButtonText: 'Sim, Publicar',
                    confirmButtonColor: '#10B981'
                };
            } else if (acao === 'recusar') {
                config = {
                    title: 'Recusar Aula?',
                    text: 'O conteúdo não será publicado e será marcado como recusado.',
                    icon: 'warning',
                    confirmButtonText: 'Sim, Recusar',
                    confirmButtonColor: '#E11D48'
                };
            } else if (acao === 'aprovar_playlist') {
                config = {
                    title: 'Aprovar Playlist Completa?',
                    text: 'Todos os vídeos desta playlist serão publicados no sistema.',
                    icon: 'question',
                    confirmButtonText: 'Sim, Aprovar Tudo',
                    confirmButtonColor: '#10B981'
                };
            } else if (acao === 'recusar_playlist') {
                config = {
                    title: 'Apagar / Recusar Playlist?',
                    text: 'Todos os vídeos pendentes desta playlist serão recusados.',
                    icon: 'warning',
                    confirmButtonText: 'Sim, Apagar',
                    confirmButtonColor: '#E11D48'
                };
            }

            Swal.fire({
                ...config,
                showCancelButton: true,
                cancelButtonText: 'Cancelar',
                cancelButtonColor: '#94A3B8',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }

        // Função do sidebar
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
