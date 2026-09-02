<?php
session_start();
require_once "includes/db.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$playlist_id = (int)$_GET['id'];

// Busca dados da playlist usando PDO
$stmt_pl = $pdo->prepare("SELECT pl.*, c.name as canal_nome, u.name as usuario_nome 
             FROM playlists pl 
             LEFT JOIN channels c ON pl.channel_id = c.id 
             INNER JOIN users u ON pl.user_id = u.id 
             WHERE pl.id = ?");
$stmt_pl->execute([$playlist_id]);
$playlist = $stmt_pl->fetch();

if (!$playlist) {
    header("Location: index.php");
    exit;
}

// Busca vídeos da playlist (usando a tabela pivot playlist_videos)
$stmt_v = $pdo->prepare("SELECT v.* FROM videos v 
                         INNER JOIN playlist_videos pv ON v.id = pv.video_id 
                         WHERE pv.playlist_id = ? AND v.status = 'approved' 
                         ORDER BY pv.order_index ASC, pv.added_at ASC");
$stmt_v->execute([$playlist_id]);
$videos = $stmt_v->fetchAll();

// Fallback: se não tiver vídeos na pivot table, tenta buscar pelo método antigo (videos.playlist_id)
if (empty($videos)) {
    $stmt_old = $pdo->prepare("SELECT * FROM videos WHERE playlist_id = ? AND status = 'approved' ORDER BY id ASC");
    $stmt_old->execute([$playlist_id]);
    $videos = $stmt_old->fetchAll();
}

if (empty($videos)) {
    // Continua permitindo ver a playlist mesmo vazia, apenas ajusta
}

// Vídeo atual (o primeiro se não especificado)
$video_atual_id = isset($_GET['v']) ? (int)$_GET['v'] : (isset($videos[0]) ? $videos[0]['id'] : 0);
$video_atual = null;
$video_atual_index = 0;
foreach ($videos as $idx => $v) {
    if ($v['id'] == $video_atual_id) {
        $video_atual = $v;
        $video_atual_index = $idx;
        break;
    }
}
if (!$video_atual && count($videos) > 0) {
    $video_atual = $videos[0];
    $video_atual_index = 0;
}

$nome_display = $playlist['canal_nome'] ? $playlist['canal_nome'] : $playlist['usuario_nome'];
$is_owner = isset($_SESSION['utilizador']) && $_SESSION['utilizador']['ID'] == $playlist['user_id'];
$total_videos = count($videos);
$ep_atual_num = $video_atual_index + 1;

// Monta array de IDs dos vídeos para JS
$video_ids_json = json_encode(array_column($videos, 'id'));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Assista à playlist <?= htmlspecialchars($playlist['name']) ?> na House Edu — plataforma educacional online.">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    <link rel="stylesheet" href="style.css?v=2.4">
    <?php include 'includes/theme_loader.php'; ?>
    <script src="assets/js/lucide.min.js"></script>
    <title><?= htmlspecialchars($playlist['name']) ?> - House Edu</title>
    <style>
        :root {
            --plyr-color-main: var(--primary, #004AAD);
        }
        
        [data-theme="dark"] .pl-main, [data-theme="dark"] .pl-list {
            background: #0F172A;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 4px 24px rgba(0,0,0,0.5);
        }
        [data-theme="dark"] .pl-sidebar {
            background: #0B1121;
        }
        [data-theme="dark"] .pl-sidebar-head {
            background: #0F172A;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: #F1F5F9;
        }
        [data-theme="dark"] .pl-title, [data-theme="dark"] .pl-ep-title {
            color: #F1F5F9 !important;
        }
        [data-theme="dark"] .pl-meta, [data-theme="dark"] .pl-ep-meta {
            color: #94A3B8 !important;
        }
        [data-theme="dark"] .pl-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        [data-theme="dark"] .pl-item.active {
            background: rgba(59, 130, 246, 0.15);
            border-color: rgba(59, 130, 246, 0.4);
        }
        [data-theme="dark"] .pl-playlist-chip, [data-theme="dark"] .pl-badge {
            background: rgba(59, 130, 246, 0.15);
            color: #60A5FA;
        }
        
        /* ── Layout ────────────────────────────────────────────── */
        .pl-container {
            margin-top: 80px;
            padding: 20px;
            max-width: 1400px;
            margin-left: auto;
            margin-right: auto;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 28px;
        }

        /* ── Player principal ──────────────────────────────────── */
        .pl-main {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06);
        }
        .pl-player-area {
            background: #000;
            aspect-ratio: 16 / 9;
            position: relative;
        }
        .pl-player-area video {
            width: 100%;
            height: 100%;
        }

        /* Badge de episódio sobre o player */
        .pl-ep-badge-player {
            position: absolute;
            top: 14px;
            left: 14px;
            background: rgba(0,0,0,0.72);
            backdrop-filter: blur(6px);
            color: #fff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 1.2px;
            padding: 4px 10px;
            border-radius: 20px;
            text-transform: uppercase;
            pointer-events: none;
        }

        .pl-content { padding: 24px; }

        /* Chip da playlist */
        .pl-playlist-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #EEF4FF;
            color: var(--primary);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .8px;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 20px;
            margin-bottom: 12px;
        }

        .pl-content h1 {
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 10px;
            color: #0F172A;
            line-height: 1.3;
        }
        .pl-meta {
            color: #64748B;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .pl-ep-counter {
            background: #F1F5F9;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
        }
        .pl-desc {
            background: #F8FAFC;
            padding: 18px 20px;
            border-radius: 14px;
            font-size: 14px;
            color: #334155;
            line-height: 1.7;
            border: 1px solid #E2E8F0;
        }

        /* ── Sidebar ───────────────────────────────────────────── */
        .pl-sidebar {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.06);
            display: flex;
            flex-direction: column;
            height: calc(100vh - 120px);
            position: sticky;
            top: 100px;
            overflow: hidden;
        }
        .pl-sidebar-header {
            padding: 18px 20px 14px;
            border-bottom: 1px solid #F1F5F9;
            flex-shrink: 0;
        }
        .pl-sidebar-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        .pl-sidebar-title {
            font-size: 15px;
            font-weight: 800;
            color: #0F172A;
            line-height: 1.2;
        }
        .pl-sidebar-sub {
            font-size: 12px;
            color: #94A3B8;
            margin-top: 3px;
        }

        /* Barra de progresso geral do curso */
        .pl-progress-wrap {
            margin-top: 4px;
        }
        .pl-progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #64748B;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .pl-progress-bar-bg {
            height: 6px;
            background: #E2E8F0;
            border-radius: 10px;
            overflow: hidden;
        }
        .pl-progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #004AAD, #2563EB);
            border-radius: 10px;
            transition: width 0.5s ease;
        }

        /* Lista de episódios */
        .pl-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }
        .pl-list::-webkit-scrollbar { width: 4px; }
        .pl-list::-webkit-scrollbar-track { background: transparent; }
        .pl-list::-webkit-scrollbar-thumb { background: #E2E8F0; border-radius: 4px; }

        /* Item de episódio */
        .pl-item {
            display: flex;
            gap: 12px;
            padding: 10px;
            border-radius: 14px;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            transition: background 0.2s, border-color 0.2s;
            margin-bottom: 4px;
            border: 1.5px solid transparent;
            position: relative;
        }
        .pl-item:hover { background: #F8FAFC; }
        .pl-item.active {
            background: #EEF4FF;
            border-color: rgba(0, 74, 173, 0.25);
        }
        .pl-item.watched:not(.active) {
            opacity: 0.75;
        }

        /* Thumbnail do episódio */
        .pl-item-thumb {
            width: 96px;
            aspect-ratio: 16/9;
            background: #0F172A;
            border-radius: 10px;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
        }
        .pl-item-thumb video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 10px;
        }

        /* Badge E1, E2... */
        .pl-ep-badge {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: rgba(0,0,0,0.85);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            padding: 2px 6px;
            border-radius: 6px;
            letter-spacing: .5px;
        }

        /* Ícone de check (assistido) */
        .pl-check-icon {
            position: absolute;
            top: 4px;
            left: 4px;
            width: 18px;
            height: 18px;
            background: #22C55E;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transform: scale(0.6);
            transition: opacity 0.3s, transform 0.3s;
        }
        .pl-check-icon svg {
            width: 10px;
            height: 10px;
            stroke: white;
            stroke-width: 3;
        }
        .pl-item.watched .pl-check-icon {
            opacity: 1;
            transform: scale(1);
        }

        /* Ícone de "reproduzindo agora" */
        .pl-playing-icon {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0,74,173,0.45);
            border-radius: 10px;
            opacity: 0;
            transition: opacity 0.2s;
        }
        .pl-playing-icon svg {
            width: 22px;
            height: 22px;
            fill: white;
            stroke: none;
        }
        .pl-item.active .pl-playing-icon { opacity: 1; }

        /* Info textual do episódio */
        .pl-item-info { flex: 1; min-width: 0; }
        .pl-item-ep {
            font-size: 10px;
            font-weight: 700;
            color: var(--primary);
            letter-spacing: .8px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .pl-item-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #0F172A;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.4;
            margin-bottom: 4px;
        }
        .pl-item-meta {
            font-size: 11px;
            color: #94A3B8;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Botão "Próximo episódio" */
        .pl-next-btn {
            display: none;
            margin: 16px 20px;
            padding: 10px 16px;
            background: linear-gradient(135deg, #004AAD, #2563EB);
            color: white;
            border: none;
            border-radius: 12px;
            font-family: 'Outfit', sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            transition: opacity 0.2s, transform 0.1s;
            flex-shrink: 0;
        }
        .pl-next-btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .pl-next-btn.visible { display: flex; }

        /* Responsivo */
        @media (max-width: 1100px) {
            .pl-container { grid-template-columns: 1fr; }
            .pl-sidebar { position: static; height: auto; max-height: 60vh; }
        }
        @media (max-width: 600px) {
            .pl-container { padding: 12px; gap: 16px; }
            .pl-content h1 { font-size: 18px; }
        }
    </style>
</head>
<body>
    <div class="navegacao">
        <div class="logo">
            <a href="meuCanal/playlists.php" style="display: flex; align-items: center; gap: 8px; color: var(--text-dark); text-decoration: none; font-weight: 700; background: #F1F5F9; padding: 6px 12px; border-radius: 20px; transition: 0.2s;">
                <i data-lucide="arrow-left" class="icon-sm"></i>
                <span>Voltar ao Canal</span>
            </a>
        </div>
        <div class="actions">
            <?php if (isset($_SESSION['utilizador'])): ?>
                <a href="perfil/index.php" style="font-weight: 700; color: var(--primary); text-decoration: none; margin-right: 20px;">Olá, <?= htmlspecialchars(explode(' ', $_SESSION['utilizador']['Nome'])[0]) ?></a>
            <?php endif; ?>
        </div>
    </div>

    <main class="pl-container">

        <!-- ── Player + Info ───────────────────────────── -->
        <div class="pl-main">
            <?php if ($video_atual): ?>
                <div class="pl-player-area">
                    <video id="videoplayer" controls autoplay>
                        <source src="<?= htmlspecialchars('Post/' . $video_atual['video_path']) ?>">
                    </video>
                    <div class="pl-ep-badge-player">Ep. <?= $ep_atual_num ?> de <?= $total_videos ?></div>
                </div>

                <div class="pl-content">
                    <div class="pl-playlist-chip">
                        <i data-lucide="list-video" style="width:13px;height:13px;"></i>
                        <?= htmlspecialchars($playlist['name']) ?>
                    </div>
                    <h1><?= htmlspecialchars($video_atual['title']) ?></h1>
                    <div class="pl-meta">
                        <span class="pl-ep-counter">E<?= $ep_atual_num ?></span>
                        <i data-lucide="user" style="width: 14px;"></i>
                        <?= htmlspecialchars($nome_display) ?>
                        <span>•</span>
                        <i data-lucide="calendar" style="width: 14px;"></i>
                        <?= date('d/m/Y', strtotime($playlist['created_at'])) ?>
                    </div>
                    <div class="pl-desc">
                        <?= nl2br(htmlspecialchars($video_atual['description'])) ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="pl-content" style="text-align: center; padding: 80px 20px;">
                    <i data-lucide="list-video" style="width: 64px; height: 64px; color: #CBD5E1; margin-bottom: 16px;"></i>
                    <h2>Playlist Vazia</h2>
                    <p style="color: #64748B;">Ainda não há vídeos adicionados nesta playlist.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ── Sidebar de episódios ────────────────────── -->
        <aside class="pl-sidebar">
            <div class="pl-sidebar-header">
                <div class="pl-sidebar-top">
                    <div>
                        <div class="pl-sidebar-title"><?= htmlspecialchars($playlist['name']) ?></div>
                        <div class="pl-sidebar-sub"><?= $total_videos ?> episódio<?= $total_videos != 1 ? 's' : '' ?></div>
                    </div>
                    <?php if ($is_owner): ?>
                        <a href="Post/index.php?playlist_id=<?= $playlist_id ?>" title="Adicionar Vídeo"
                           style="background: var(--blue-light); color: var(--blue); width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; transition: 0.2s; flex-shrink: 0;">
                            <i data-lucide="plus" style="width: 18px;"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- Barra de progresso do curso -->
                <div class="pl-progress-wrap">
                    <div class="pl-progress-label">
                        <span>Seu progresso</span>
                        <span id="progress-text">0 de <?= $total_videos ?> concluídos</span>
                    </div>
                    <div class="pl-progress-bar-bg">
                        <div class="pl-progress-bar-fill" id="progress-fill" style="width: 0%;"></div>
                    </div>
                </div>
            </div>

            <!-- Lista de episódios -->
            <div class="pl-list" id="pl-list">
                <?php foreach ($videos as $index => $v): ?>
                    <?php $ep_num = $index + 1; ?>
                    <a href="playlist.php?id=<?= $playlist_id ?>&v=<?= $v['id'] ?>"
                       class="pl-item <?= $v['id'] == $video_atual_id ? 'active' : '' ?>"
                       data-video-id="<?= $v['id'] ?>"
                       id="pl-item-<?= $v['id'] ?>">

                        <div class="pl-item-thumb">
                            <video muted preload="metadata">
                                <source src="<?= htmlspecialchars('Post/' . $v['video_path']) ?>">
                            </video>

                            <!-- Ícone check (assistido) -->
                            <div class="pl-check-icon">
                                <svg viewBox="0 0 12 12"><polyline points="2,6 5,9 10,3"/></svg>
                            </div>

                            <!-- Ícone "reproduzindo" (ativo) -->
                            <div class="pl-playing-icon">
                                <svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </div>

                            <!-- Badge E1, E2... -->
                            <div class="pl-ep-badge">E<?= $ep_num ?></div>
                        </div>

                        <div class="pl-item-info">
                            <div class="pl-item-ep">Episódio <?= $ep_num ?></div>
                            <div class="pl-item-title"><?= htmlspecialchars($v['title']) ?></div>
                            <div class="pl-item-meta">
                                <i data-lucide="play-circle" style="width:11px;height:11px;"></i>
                                Ep. <?= $ep_num ?> de <?= $total_videos ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Botão próximo episódio (aparece quando o vídeo termina) -->
            <?php
            $next_video = null;
            if ($video_atual_index + 1 < $total_videos) {
                $next_video = $videos[$video_atual_index + 1];
            }
            ?>
            <?php if ($next_video): ?>
                <a href="playlist.php?id=<?= $playlist_id ?>&v=<?= $next_video['id'] ?>"
                   class="pl-next-btn"
                   id="next-ep-btn">
                    <i data-lucide="skip-forward" style="width:16px;height:16px;"></i>
                    Próximo: E<?= $ep_atual_num + 1 ?> — <?= htmlspecialchars(mb_strimwidth($next_video['title'], 0, 30, '…')) ?>
                </a>
            <?php endif; ?>
        </aside>
    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        // ── Configuração de progresso via localStorage ──────────
        const PLAYLIST_KEY = 'pl_watched_<?= $playlist_id ?>';
        const VIDEO_IDS    = <?= $video_ids_json ?>;
        const TOTAL        = <?= $total_videos ?>;
        const CURRENT_ID   = <?= $video_atual_id ?>;

        function getWatched() {
            try { return JSON.parse(localStorage.getItem(PLAYLIST_KEY)) || []; }
            catch { return []; }
        }

        function saveWatched(list) {
            localStorage.setItem(PLAYLIST_KEY, JSON.stringify(list));
        }

        function markAsWatched(videoId) {
            const watched = getWatched();
            if (!watched.includes(videoId)) {
                watched.push(videoId);
                saveWatched(watched);
            }
        }

        function applyWatchedUI() {
            const watched = getWatched();
            const count   = watched.length;

            // Atualiza barra de progresso
            const pct = TOTAL > 0 ? Math.round((count / TOTAL) * 100) : 0;
            document.getElementById('progress-fill').style.width = pct + '%';
            document.getElementById('progress-text').textContent =
                count + ' de ' + TOTAL + ' concluído' + (count !== 1 ? 's' : '');

            // Marca items assistidos
            VIDEO_IDS.forEach(id => {
                const item = document.getElementById('pl-item-' + id);
                if (!item) return;
                if (watched.includes(id)) {
                    item.classList.add('watched');
                } else {
                    item.classList.remove('watched');
                }
            });
        }

        // ── Player events ───────────────────────────────────────
        const player  = document.getElementById('videoplayer');
        const nextBtn = document.getElementById('next-ep-btn');

        if (player) {
            // Marca como assistido quando chega em 90% do vídeo
            player.addEventListener('timeupdate', function () {
                if (player.duration && player.currentTime / player.duration >= 0.9) {
                    markAsWatched(CURRENT_ID);
                    applyWatchedUI();
                }
            });

            // Ao terminar: marca, mostra botão próximo e avança automaticamente
            player.addEventListener('ended', function () {
                markAsWatched(CURRENT_ID);
                applyWatchedUI();

                if (nextBtn) {
                    nextBtn.classList.add('visible');

                    // Auto-avança após 4 segundos
                    setTimeout(function () {
                        window.location.href = nextBtn.href;
                    }, 4000);
                }
            });
        }

        // ── Scroll para item ativo na sidebar ───────────────────
        (function () {
            const activeItem = document.querySelector('.pl-item.active');
            if (activeItem) {
                activeItem.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        })();

        // ── Aplica UI de progresso ao carregar ──────────────────
        applyWatchedUI();
    </script>
    <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const player = new Plyr('#videoplayer', {
                controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'captions', 'settings', 'pip', 'airplay', 'fullscreen'],
                settings: ['quality', 'speed', 'loop']
            });
        });
    </script>
</body>
</html>
