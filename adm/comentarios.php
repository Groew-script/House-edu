<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

// Fetch list of videos for filter dropdown
try {
    $videosStmt = $pdo->query("SELECT id, title, thumbnail_path FROM videos ORDER BY title ASC");
    $videos = $videosStmt->fetchAll();
} catch (PDOException $e) {
    die("Erro ao buscar vídeos: " . $e->getMessage());
}

// Determine selected video (if any)
$selectedVideoId = isset($_GET['video_id']) && is_numeric($_GET['video_id']) ? (int)$_GET['video_id'] : null;

// Build comment query – optionally filter by video
try {
    $baseQuery = "SELECT c.*, u.name as author_name, v.title as video_title, v.thumbnail_path as video_thumb 
                  FROM comments c 
                  INNER JOIN users u ON c.user_id = u.id 
                  INNER JOIN videos v ON c.video_id = v.id";
    if ($selectedVideoId) {
        $baseQuery .= " WHERE v.id = $selectedVideoId";
    }
    $baseQuery .= " ORDER BY c.id DESC";
    $stmt = $pdo->query($baseQuery);
    $comentarios = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-BR" translate="no">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="inteAdm.css">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <title>Moderação de Comentários - House Edu</title>
    <style>
        /* ─── Stats ───────────────────────────────────────────── */
        .stats-comentarios {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        .stat-box {
            background: var(--bg-white);
            border-radius: 16px;
            padding: 24px 28px;
            box-shadow: 0px 18px 40px rgba(112, 144, 176, 0.12);
            border: 1px solid rgba(224, 230, 243, 0.4);
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: transform 0.3s;
        }
        .stat-box:hover { transform: translateY(-4px); }
        .stat-number {
            font-size: 36px;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
        }
        .stat-box .stat-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.8px;
        }

        /* ─── Filtro ───────────────────────────────────────────── */
        .filtro-container {
            background: white;
            padding: 20px 24px;
            border-radius: 16px;
            margin-bottom: 28px;
            border: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }
        .filtro-container label {
            font-weight: 700;
            font-size: 14px;
            color: var(--text-dark);
            white-space: nowrap;
        }
        .filtro-container select {
            flex: 1;
            min-width: 200px;
            padding: 11px 16px;
            border: 2px solid #E0E5F2;
            border-radius: 10px;
            background: #F4F7FE;
            font-family: inherit;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-dark);
            cursor: pointer;
            outline: none;
            transition: border-color 0.2s;
        }
        .filtro-container select:focus { border-color: var(--primary); }
        .filtro-container button {
            padding: 11px 22px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            font-family: inherit;
            transition: 0.2s;
            white-space: nowrap;
        }
        .filtro-container button:hover { background: #0062E6; transform: translateY(-1px); }

        /* ─── Cards ────────────────────────────────────────────── */
        .comentario-card {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            padding: 22px 24px;
            border-radius: 14px;
            margin-bottom: 16px;
            transition: all 0.3s;
        }
        .comentario-card:hover {
            box-shadow: 0 4px 16px rgba(0, 74, 173, 0.09);
            border-color: #CBD5E1;
        }
        .comentario-card.removido {
            opacity: 0.5;
            animation: removerCard 0.3s ease-out forwards;
        }
        @keyframes removerCard {
            from { opacity: 1; transform: translateX(0); }
            to   { opacity: 0; transform: translateX(20px); }
        }
        .comentario-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }
        .comentario-autor { font-weight: 800; color: var(--primary); font-size: 15px; }
        .comentario-data  { color: #64748B; font-size: 12px; font-weight: 600; margin-left: 10px; }
        .comentario-aula  { font-size: 13px; color: #64748B; }
        .comentario-texto { font-size: 15px; color: #1E293B; line-height: 1.65; margin: 12px 0 0; }
        .comentario-acoes {
            display: flex;
            gap: 10px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed #CBD5E1;
            flex-wrap: wrap;
        }
        .btn-remover, .btn-ver {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 9px;
            font-weight: 700;
            font-size: 12px;
            letter-spacing: 0.3px;
            transition: 0.25s;
            cursor: pointer;
        }
        .btn-remover { background: #FEE2E2; color: #EF4444; border: 1px solid #FECACA; }
        .btn-remover:hover { background: #FCA5A5; color: #991B1B; transform: translateY(-2px); }
        .btn-ver { background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; }
        .btn-ver:hover { background: #BFDBFE; color: #1D4ED8; transform: translateY(-2px); }

        /* ─── Video Banner ─────────────────────────────────────── */
        .video-banner { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
        .video-banner img { width: 120px; border-radius: 10px; object-fit: cover; }
        .video-banner h2 { margin: 0; font-size: 22px; color: var(--primary); font-weight: 800; }

        /* ─── Mensagem de sucesso ───────────────────────────────── */
        .success-msg {
            background: #DCFCE7;
            border: 1px solid #86EFAC;
            color: #166534;
            padding: 14px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            font-size: 14px;
        }

        /* ─── Empty state ──────────────────────────────────────── */
        .empty-state { text-align: center; padding: 60px 20px; color: #94A3B8; }
        .empty-state p:first-child { font-size: 16px; font-weight: 600; margin-bottom: 6px; color: #64748B; }
        .empty-state p:last-child  { font-size: 14px; }

        .icon-sm { width: 14px; height: 14px; }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <main class="caixasgeral">
        <h1>Moderação de Comentários</h1>

        <?php if (isset($_SESSION['msg_sucesso'])): ?>
            <div class="success-msg">
                <span><?= $_SESSION['msg_sucesso'] ?></span>
                <button onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-size:18px;">×</button>
            </div>
            <?php unset($_SESSION['msg_sucesso']); ?>
        <?php endif; ?>

        <!-- Filtro por vídeo -->
        <div class="filtro-container">
            <label for="video-select">Filtrar por vídeo:</label>
            <select id="video-select">
                <option value="">Todos os vídeos</option>
                <?php foreach ($videos as $v): ?>
                    <option value="<?= $v['id'] ?>" <?= ($selectedVideoId == $v['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($v['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button onclick="filtrarVideo()">Ver Comentários</button>
        </div>

        <!-- Banner do vídeo selecionado -->
        <?php if ($selectedVideoId): ?>
            <?php
                $selectedVideo = null;
                foreach ($videos as $v) {
                    if ($v['id'] == $selectedVideoId) { $selectedVideo = $v; break; }
                }
            ?>
            <?php if ($selectedVideo): ?>
                <div class="video-banner">
                    <?php if (!empty($selectedVideo['thumbnail_path'])): ?>
                        <img src="../media/<?= htmlspecialchars($selectedVideo['thumbnail_path']) ?>" alt="Thumbnail">
                    <?php endif; ?>
                    <h2><?= htmlspecialchars($selectedVideo['title']) ?></h2>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Estatísticas -->
        <div class="stats-comentarios">
            <div class="stat-box">
                <div class="stat-number"><?= count($comentarios) ?></div>
                <div class="stat-label">Total de Comentários</div>
            </div>
            <div class="stat-box">
                <div class="stat-number"><?= count(array_unique(array_column($comentarios, 'user_id'))) ?></div>
                <div class="stat-label">Utilizadores Comentando</div>
            </div>
        </div>

        <!-- Lista de comentários -->
        <section class="card-content">
            <?php if (empty($comentarios)): ?>
                <div class="empty-state">
                    <p>📭 Nenhum comentário para moderar</p>
                    <p>Novos comentários aparecerão aqui</p>
                </div>
            <?php else: ?>
                <?php foreach ($comentarios as $c): ?>
                    <div class="comentario-card" id="comentario-<?= $c['id'] ?>">
                        <div class="comentario-header">
                            <div>
                                <span class="comentario-autor"><?= htmlspecialchars($c['author_name']) ?></span>
                                <span class="comentario-data">em <?= date('d/m/Y H:i', strtotime($c['created_at'] ?? 'now')) ?></span>
                            </div>
                        </div>
                        <div class="comentario-aula">
                            💬 Comentou em: <b><?= htmlspecialchars($c['video_title']) ?></b>
                        </div>
                        <div class="comentario-texto">
                            <?= nl2br(htmlspecialchars($c['content'])) ?>
                        </div>
                        <div class="comentario-acoes">
                            <button class="btn-ver" onclick="window.open('../post.php?id=<?= $c['video_id'] ?>#comentario-<?= $c['id'] ?>', '_blank')">
                                <i data-lucide="eye" class="icon-sm"></i> Ver no Sistema
                            </button>
                            <button class="btn-remover" onclick="deletarComentario(<?= $c['id'] ?>, <?= $c['video_id'] ?>)">
                                <i data-lucide="trash-2" class="icon-sm"></i> Remover Comentário
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <script>
        function filtrarVideo() {
            const select = document.getElementById('video-select');
            const videoId = select.value;
            window.location.href = videoId ? `?video_id=${videoId}` : '?';
        }

        function deletarComentario(comentarioId, postId) {
            if (!confirm('Tem certeza que deseja remover este comentário?')) return;

            const form = new FormData();
            form.append('post', postId);
            form.append('id', comentarioId);
            form.append('csrf_token', '<?= csrf_token() ?? "" ?>');

            fetch('../comentario/deletar.php', { method: 'POST', body: form })
                .then(r => r.text())
                .then(() => {
                    const el = document.getElementById(`comentario-${comentarioId}`);
                    if (el) {
                        el.classList.add('removido');
                        setTimeout(() => el.remove(), 300);
                    }
                })
                .catch(err => {
                    alert('Erro ao remover comentário');
                    console.error(err);
                });
        }

        function confirmarSair(url) {
            Swal.fire({
                title: 'Encerrar Sessão?',
                text: 'Deseja realmente sair do painel administrativo?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#004AAD',
                cancelButtonColor: '#ef4444',
                confirmButtonText: 'Sim, sair!',
                cancelButtonText: 'Não, cancelar'
            }).then(r => { if (r.isConfirmed) window.location.href = url; });
        }

        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>