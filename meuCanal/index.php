<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$meu_canal = $stmt_c->fetch();

if (!$meu_canal) {
    header("Location: ../index.php?info=criar_canal");
    exit;
}

$canal_id = $meu_canal['id'];

$stmt_v = $pdo->prepare("SELECT * FROM videos WHERE channel_id = ? ORDER BY created_at DESC");
$stmt_v->execute([$canal_id]);
$videos = $stmt_v->fetchAll();

function tempoRelativo($data) {
    if (!$data) return "recentemente";
    $d = new DateTime($data);
    $agora = new DateTime();
    $diff = $agora->diff($d);
    if ($diff->y > 0) return "há " . $diff->y . " anos";
    if ($diff->m > 0) return "há " . $diff->m . " meses";
    if ($diff->d > 0) return "há " . $diff->d . " dias";
    if ($diff->h > 0) return "há " . $diff->h . " horas";
    return "há alguns minutos";
}

function getLikeCounts($videoId, $pdo) {
    $stmtL = $pdo->prepare("SELECT COUNT(*) as total FROM reactions WHERE video_id = ? AND type = 'like'");
    $stmtL->execute([$videoId]);
    $likes = $stmtL->fetch()['total'] ?? 0;
    $stmtD = $pdo->prepare("SELECT COUNT(*) as total FROM reactions WHERE video_id = ? AND type = 'dislike'");
    $stmtD->execute([$videoId]);
    $dislikes = $stmtD->fetch()['total'] ?? 0;
    return ['likes' => $likes, 'dislikes' => $dislikes];
}

$total_views = array_sum(array_column($videos, 'views_count'));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=3.1">
    <link rel="stylesheet" href="meuCanal.css?v=7.2">
    <title>House Edu - Meu Canal</title>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>

<nav>
  <a class="nav-logo" href="../index.php">
    <img src="../ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
    House Edu.
  </a>
  <div class="nav-badge"><?= htmlspecialchars($meu_canal['name']) ?></div>
</nav>

<main class="canal-page">

    <!-- FEEDBACK -->
    <?php if (isset($_GET['sucesso'])): ?>
        <div class="feedback-bar success">
            <span><?php
                $mensagens = ['video_atualizado' => '<i data-lucide="check-circle" class="icon-sm"></i> Vídeo atualizado com sucesso!', 'video_deletado' => '<i data-lucide="check-circle" class="icon-sm"></i> Vídeo deletado com sucesso.'];
                echo $mensagens[$_GET['sucesso']] ?? '<i data-lucide="check-circle" class="icon-sm"></i> Operação realizada com sucesso!';
            ?></span>
            <button onclick="this.parentElement.style.display='none'">✕</button>
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['erro'])): ?>
        <div class="feedback-bar error">
            <span><?php
                $erros = ['video_nao_encontrado' => '<i data-lucide="x-circle" class="icon-sm"></i> Vídeo não encontrado.', 'falha_delecao' => '<i data-lucide="x-circle" class="icon-sm"></i> Erro ao deletar o vídeo.'];
                echo $erros[$_GET['erro']] ?? '<i data-lucide="x-circle" class="icon-sm"></i> Ocorreu um erro. Tente novamente.';
            ?></span>
            <button onclick="this.parentElement.style.display='none'">✕</button>
        </div>
    <?php endif; ?>

    <!-- ══ 1. HERO BANNER (apenas o fundo) ══ -->
    <div class="channel-hero"
         <?php if ($meu_canal['cover_image']): ?>
         style="background-image:url('imagens/<?= htmlspecialchars($meu_canal['cover_image']) ?>');background-size:cover;background-position:center;"
         <?php endif; ?>>
    </div>

    <!-- ══ 2. INFO DO CANAL (avatar sobrepõe banner) ══ -->
    <div class="channel-info-wrap">
        <div class="channel-info">

            <!-- Avatar -->
            <div class="channel-avatar"
                 <?php if ($meu_canal['profile_image']): ?>
                 style="background-image:url('imagens/<?= htmlspecialchars($meu_canal['profile_image']) ?>');background-size:cover;background-position:center;font-size:0;"
                 <?php endif; ?>>
                <?php if (!$meu_canal['profile_image']): ?>
                    <?= mb_substr($meu_canal['name'], 0, 1) ?>
                <?php endif; ?>
            </div>

            <!-- Metadados -->
            <div class="channel-meta">
                <div class="channel-badge"><i data-lucide="check-circle" class="icon-sm"></i> Canal Verificado</div>
                <h1 class="channel-name"><?= htmlspecialchars($meu_canal['name']) ?></h1>
                <div class="channel-handle-row">
                    <span class="channel-handle">@<?= htmlspecialchars(strtolower(str_replace(' ', '', $meu_canal['name']))) ?></span>
                    <span class="sep">•</span>
                    <span><?= htmlspecialchars($_SESSION['utilizador']['Nome']) ?></span>
                    <span class="sep">•</span>
                    <span><?= count($videos) ?> vídeos</span>
                </div>
                <p class="channel-desc">
                    <?= htmlspecialchars($meu_canal['description'] ?? 'Partilhe conhecimento com o mundo.') ?>
                </p>
                <div class="channel-actions">
                    <button class="btn-primary-action" onclick="window.location.href='../Post/'">＋ Novo Vídeo</button>
                    <a href="editar_canal.php" class="btn-secondary-action"><i data-lucide="edit-2" class="icon-sm"></i> Editar perfil</a>
                </div>
            </div>

            <!-- Stats -->
            <div class="channel-stats">
                <div class="stat-pill">
                    <span class="stat-icon"><i data-lucide="eye" class="icon-sm"></i></span>
                    <span class="stat-num"><?= number_format($total_views) ?></span>
                    <span style="color:#64748B;font-weight:400">visualizações</span>
                </div>
                <div class="stat-pill">
                    <span class="stat-icon"><i data-lucide="clapperboard" class="icon-sm"></i></span>
                    <span class="stat-num"><?= count($videos) ?></span>
                    <span style="color:#64748B;font-weight:400">vídeos</span>
                </div>
            </div>

        </div>
    </div>

    <!-- ══ 3. ABAS ══ -->
    <div class="channel-tabs-wrap">
        <div class="channel-tabs">
            <a href="index.php"     class="tab active">Vídeos</a>
            <a href="playlists.php" class="tab">Playlists</a>
        </div>

        <!-- ══ 4. GRID DE VÍDEOS ══ -->
        <div class="videos-wrap">
            
            <?php if (count($videos) > 0): ?>
                
                <!-- Destaque (Sugerido para Plataforma de Ensino) -->
                <?php $featured = $videos[0]; ?>
                <div class="featured-course">
                    <div class="featured-course-info">
                        <span class="featured-badge"><i data-lucide="award" class="icon-sm"></i> Destaque do Canal</span>
                        <h2 class="featured-title"><?= htmlspecialchars($featured['title']) ?></h2>
                        <p class="featured-desc"><?= htmlspecialchars(substr($featured['description'], 0, 150)) ?>...</p>
                        <a href="../post.php?id=<?= $featured['id'] ?>" class="btn-featured-play"><i data-lucide="play" class="icon-sm"></i> Começar Agora</a>
                    </div>
                    <div class="featured-thumb">
                        <video muted onmouseover="this.play()" onmouseout="this.pause(); this.currentTime=0;">
                            <source src="../Post/<?= htmlspecialchars($featured['video_path']) ?>">
                        </video>
                    </div>
                </div>

                <div class="videos-grid">
                    <?php foreach ($videos as $video):
                        $counts = getLikeCounts($video['id'], $pdo);
                        // Mocking visual elements that are just visual (progress and duration)
                        $progresso = rand(0, 100);
                        $duracao = rand(5, 45) . ':' . str_pad(rand(0, 59), 2, '0', STR_PAD_LEFT);
                    ?>
                        <div class="video-card">
                            <div class="video-thumb">
                                <video muted onmouseover="this.play()" onmouseout="this.pause(); this.currentTime=0;">
                                    <source src="../Post/<?= htmlspecialchars($video['video_path']) ?>">
                                </video>
                                <div class="thumb-overlay">
                                    <a href="../post.php?id=<?= $video['id'] ?>" class="play-btn"><i data-lucide="play" class="icon-sm"></i></a>
                                </div>
                                <span class="video-duration"><?= $duracao ?></span>
                                <div class="video-progress-bg">
                                    <div class="video-progress-fill" style="width: <?= $progresso ?>%;"></div>
                                </div>
                                <?php if ($video['status'] === 'approved'): ?>
                                    <div class="verified-badge"><i data-lucide="check-circle" class="icon-sm"></i> Verificado</div>
                                <?php elseif ($video['status'] === 'pending'): ?>
                                    <span class="status-badge status-pending"><i data-lucide="clock" class="icon-sm"></i> Pendente</span>
                                <?php else: ?>
                                    <span class="status-badge status-rejected"><i data-lucide="x-circle" class="icon-sm"></i> Recusado</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?= htmlspecialchars($video['title']) ?></h3>
                                <p class="card-desc"><?= htmlspecialchars(substr($video['description'], 0, 100)) ?></p>
                                <div class="card-stats">
                                    <span class="card-stat"><i data-lucide="eye" class="icon-sm"></i> <?= number_format($video['views_count']) ?></span>
                                    <span class="card-stat"><i data-lucide="calendar" class="icon-sm"></i> <?= tempoRelativo($video['created_at']) ?></span>
                                </div>
                                <div class="card-reactions">
                                    <button class="reaction-btn" onclick="toggleLike(<?= $video['id'] ?>, 'like')"><i data-lucide="thumbs-up" class="icon-sm"></i> <?= $counts['likes'] > 0 ? $counts['likes'] : '' ?></button>
                                    <button class="reaction-btn" onclick="toggleLike(<?= $video['id'] ?>, 'dislike')"><i data-lucide="thumbs-down" class="icon-sm"></i> <?= $counts['dislikes'] > 0 ? $counts['dislikes'] : '' ?></button>
                                    <button class="reaction-btn share" onclick="compartilharVideo(<?= $video['id'] ?>, '<?= htmlspecialchars($video['title'], ENT_QUOTES) ?>')"><i data-lucide="link" class="icon-sm"></i> Partilhar</button>
                                </div>
                                <div class="card-actions">
                                    <a href="editar_video.php?id=<?= $video['id'] ?>" class="btn-edit-card"><i data-lucide="edit-2" class="icon-sm"></i> Editar</a>
                                    <button onclick="confirmarDelecao(<?= $video['id'] ?>)" class="btn-del-card"><i data-lucide="trash-2" class="icon-sm"></i> Deletar</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="clapperboard" class="icon-sm"></i></div>
                    <h3>Nenhum vídeo publicado ainda</h3>
                    <p>Comece a partilhar o seu conhecimento agora mesmo!</p>
                    <a href="../Post/" class="btn-create">Criar Primeiro Vídeo</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

</main>

<script>
    function confirmarDelecao(videoId) {
        if (confirm('Tem certeza que deseja deletar este vídeo? Esta ação não pode ser desfeita.')) {
            window.location.href = 'deletar_video.php?id=' + videoId;
        }
    }
    function toggleLike(videoId, type) {
        const fd = new FormData();
        fd.append('video_id', videoId);
        fd.append('tipo', type);
        fetch('toggle_like.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => { if (d.success) location.reload(); })
            .catch(e => console.error(e));
    }
    function compartilharVideo(videoId, titulo) {
        const url = `${window.location.origin}/eco/post.php?id=${videoId}`;
        navigator.clipboard?.writeText(url)
            .then(() => alert('<i data-lucide="check-circle" class="icon-sm"></i> Link copiado!\n' + url))
            .catch(() => alert('Link: ' + url));
    }
</script>
<script>lucide.createIcons();</script>
</body>
</html>