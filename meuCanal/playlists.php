<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

// Busca as playlists deste usuário
$stmt_pl = $pdo->prepare("
    SELECT p.*, 
           (SELECT COUNT(*) FROM videos WHERE playlist_id = p.id) as videos_count,
           (SELECT video_path FROM videos WHERE playlist_id = p.id ORDER BY created_at ASC LIMIT 1) as cover_video
    FROM playlists p 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
");
$stmt_pl->execute([$user_id]);
$playlists = $stmt_pl->fetchAll();

// Busca o canal do usuário para o cabeçalho
$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$meu_canal = $stmt_c->fetch();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=2.5">
    <link rel="stylesheet" href="meuCanal.css?v=7.6">
    <?php include '../includes/theme_loader.php'; ?>
    <script src="../assets/js/lucide.min.js"></script>
    <title>Minhas Playlists - House Edu</title>
</head>
<body>
    <nav>
        <a class="nav-logo" href="../index.php">
            <img src="../ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
            House Edu.
        </a>
        <div class="nav-badge"><?= htmlspecialchars($meu_canal['name'] ?? $_SESSION['utilizador']['Nome']) ?></div>
    </nav>

    <main class="canal-page">
    
    <!-- FEEDBACK -->
    <?php if (isset($_GET['sucesso'])): ?>
        <div class="feedback-bar success">
            <span><i data-lucide="check-circle" class="icon-sm"></i> Operação realizada com sucesso!</span>
            <button onclick="this.parentElement.style.display='none'">✕</button>
        </div>
    <?php endif; ?>

    <!-- ══ 1. HERO BANNER ══ -->
    <div class="channel-hero"
         <?php if ($meu_canal && $meu_canal['cover_image']): ?>
         style="background-image:url('imagens/<?= htmlspecialchars($meu_canal['cover_image']) ?>');background-size:cover;background-position:center;"
         <?php endif; ?>>
    </div>

    <!-- ══ 2. INFO DO CANAL ══ -->
    <div class="channel-info-wrap">
        <div class="channel-info">
            <div class="channel-avatar"
                 <?php if ($meu_canal && $meu_canal['profile_image']): ?>
                 style="background-image:url('imagens/<?= htmlspecialchars($meu_canal['profile_image']) ?>');background-size:cover;background-position:center;font-size:0;"
                 <?php endif; ?>>
                <?php if (!$meu_canal || !$meu_canal['profile_image']): ?>
                    <?= mb_strtoupper(mb_substr($meu_canal ? $meu_canal['name'] : $_SESSION['utilizador']['Nome'], 0, 1, 'UTF-8'), 'UTF-8') ?>
                <?php endif; ?>
            </div>

            <div class="channel-meta">
                <div class="channel-badge"><i data-lucide="list-video" class="icon-sm"></i> Minhas Playlists</div>
                <h1 class="channel-name"><?= htmlspecialchars($meu_canal ? $meu_canal['name'] : $_SESSION['utilizador']['Nome']) ?></h1>
                <div class="channel-handle-row">
                    <span class="channel-handle">@<?= htmlspecialchars(strtolower(str_replace(' ', '', $_SESSION['utilizador']['Nome']))) ?></span>
                    <span class="sep">•</span>
                    <span><?= count($playlists) ?> playlists criadas</span>
                </div>
                <p class="channel-desc">Organize seus vídeos favoritos ou séries de conteúdo em listas de reprodução.</p>
                <div class="channel-actions">
                    <button class="btn-primary-action" onclick="window.location.href='criar_playlist.php'">＋ Nova Playlist</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ 3. ABAS ══ -->
    <div class="channel-tabs-wrap">
        <div class="channel-tabs">
            <a href="index.php"     class="tab">Vídeos</a>
            <a href="playlists.php" class="tab active">Playlists</a>
        </div>

        <div class="videos-wrap">
            <?php if (count($playlists) > 0): ?>
                <div class="videos-grid">
                    <?php foreach ($playlists as $pl): ?>
                        <div class="video-card playlist-card" onclick="window.location.href='../playlist.php?id=<?= $pl['id'] ?>'" style="cursor: pointer;">
                            <div class="video-thumb playlist-thumb">
                                <?php if ($pl['cover_video']): ?>
                                    <video muted onmouseover="this.play()" onmouseout="this.pause(); this.currentTime=0;">
                                        <source src="../Post/<?= htmlspecialchars($pl['cover_video']) ?>#t=0.1">
                                    </video>
                                <?php else: ?>
                                    <div class="playlist-empty-cover">
                                        <i data-lucide="list-video"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="thumb-overlay">
                                    <span class="play-btn"><i data-lucide="play" class="icon-sm"></i></span>
                                    <span style="color: white; font-weight: 700; margin-top: 8px; font-size: 14px;">Reproduzir Tudo</span>
                                </div>
                                <div class="video-duration playlist-count-badge">
                                    <i data-lucide="list-video" style="width: 14px; height: 14px; margin-right: 4px;"></i>
                                    <?= $pl['videos_count'] ?> vídeos
                                </div>
                                <div class="playlist-stack-effect"></div>
                            </div>
                            
                            <div class="card-body">
                                <h3 class="card-title"><?= htmlspecialchars($pl['title'] ?? $pl['name']) ?></h3>
                                <p class="card-desc"><?= htmlspecialchars(substr($pl['description'] ?? 'Sem descrição da playlist...', 0, 80)) ?></p>
                                
                                <div class="card-actions" style="margin-top: auto; padding-top: 12px; border-top: 1px solid var(--line); display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                    <a href="../Post/index.php?playlist_id=<?= $pl['id'] ?>" onclick="event.stopPropagation();" class="btn-primary-action" title="Adicionar Vídeos" style="justify-content: center; padding: 8px 0; margin: 0;">
                                        <i data-lucide="plus" class="icon-sm"></i> Vídeo
                                    </a>
                                    <a href="../playlist.php?id=<?= $pl['id'] ?>" onclick="event.stopPropagation();" class="btn-primary-action" title="Assistir Playlist" style="justify-content: center; padding: 8px 0; margin: 0; background: var(--teal);">
                                        <i data-lucide="play-circle" class="icon-sm"></i> Assistir
                                    </a>
                                    <a href="editar_playlist.php?id=<?= $pl['id'] ?>" onclick="event.stopPropagation();" class="btn-secondary-action" title="Editar Playlist" style="justify-content: center; padding: 8px 0; margin: 0;">
                                        <i data-lucide="edit-2" class="icon-sm"></i> Editar
                                    </a>
                                    <button onclick="event.stopPropagation(); confirmarDelecaoPlaylist(<?= $pl['id'] ?>)" class="btn-del-card" title="Apagar Playlist" style="padding: 8px 0; margin: 0; width: 100%;">
                                        <i data-lucide="trash-2" class="icon-sm"></i> Apagar
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="list-video" style="width: 48px; height: 48px;"></i></div>
                    <h3>Você não tem nenhuma playlist</h3>
                    <p>Agrupe vídeos para assistir em sequência.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        function confirmarDelecaoPlaylist(id) {
            Swal.fire({
                title: 'Apagar Playlist?',
                text: "Esta ação apagará a playlist. Os vídeos continuarão na plataforma como aulas avulsas.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#E11D48',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, Apagar!',
                cancelButtonText: 'Cancelar',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'deletar_playlist.php?id=' + id;
                }
            });
        }
    </script>
</body>
</html>
