<?php
require_once "../includes/db.php";
startSecureSession($pdo);

// Proteção básica
if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

try {
    // Estatísticas Gerais
    $total_views   = $pdo->query("SELECT SUM(views_count) FROM videos")->fetchColumn() ?: 0;
    $total_videos  = $pdo->query("SELECT COUNT(*) FROM videos WHERE status = 'approved'")->fetchColumn() ?: 0;
    $total_users   = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id != 1")->fetchColumn() ?: 0;
    $total_channels= $pdo->query("SELECT COUNT(*) FROM channels")->fetchColumn() ?: 0;
    $total_pending = $pdo->query("SELECT COUNT(*) FROM videos WHERE status = 'pending'")->fetchColumn() ?: 0;
    $total_comments= $pdo->query("SELECT COUNT(*) FROM comments")->fetchColumn() ?: 0;

    // Engajamento médio
    $avg_views = $total_videos > 0 ? round($total_views / $total_videos, 1) : 0;

    // Vídeos mais vistos (top 5)
    $stmt_top = $pdo->query("SELECT v.title, v.views_count, c.name as channel_name
        FROM videos v
        LEFT JOIN channels c ON v.channel_id = c.id
        WHERE v.status = 'approved'
        ORDER BY v.views_count DESC LIMIT 5");
    $top_videos = $stmt_top->fetchAll();

    // Máximo de views para escala da barra
    $max_views = !empty($top_videos) ? max(array_column($top_videos, 'views_count')) : 1;

    // Últimas visualizações (Tempo Real)
    $stmt_recent = $pdo->query("SELECT vv.ip_address, vv.viewed_at, v.title
        FROM video_views vv
        INNER JOIN videos v ON vv.video_id = v.id
        ORDER BY vv.viewed_at DESC LIMIT 12");
    $recent_views = $stmt_recent->fetchAll();

    // Novos usuários nos últimos 7 dias
    $new_users_week = $pdo->query("SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND role_id != 1")->fetchColumn() ?: 0;

} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}

// Paleta de cores para o top 5
$bar_colors = ['#004AAD', '#0077F2', '#3B82F6', '#60A5FA', '#93C5FD'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estatísticas – House Edu Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="inteAdm.css">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <style>
        /* ── Reset extra ───────────────────────────── */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        /* ── Variáveis ─────────────────────────────── */
        :root {
            --blue-1: #004AAD;
            --blue-2: #0062E6;
            --blue-3: #0077F2;
            --accent:  #3B82F6;
            --green:   #10B981;
            --orange:  #F59E0B;
            --red:     #EF4444;
            --purple:  #8B5CF6;
            --bg:      #F0F4FF;
            --card:    #FFFFFF;
            --text:    #1B2559;
            --muted:   #7B8EC8;
            --border:  #E4EAFF;
            --shadow:  0 4px 24px rgba(0, 74, 173, 0.08);
            --shadow-lg: 0 8px 40px rgba(0, 74, 173, 0.14);
            --radius:  20px;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            min-height: 100vh;
        }

        /* ── Conteúdo principal ────────────────────── */
        .page-content {
            flex: 1;
            margin-left: 280px;
            padding: 36px 40px;
            width: calc(100% - 280px);
        }

        /* ── Cabeçalho ─────────────────────────────── */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 36px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-header-left a {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            transition: color .2s;
        }
        .page-header-left a:hover { color: var(--blue-1); }

        .page-title {
            font-size: 30px;
            font-weight: 800;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .live-badge {
            background: var(--red);
            color: #fff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 20px;
            animation: livePulse 1.8s ease-in-out infinite;
        }
        @keyframes livePulse {
            0%,100% { opacity: 1; box-shadow: 0 0 0 0 rgba(239,68,68,.4); }
            50%      { opacity: .85; box-shadow: 0 0 0 6px rgba(239,68,68,0); }
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .countdown-ring {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 50px;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            color: var(--muted);
            box-shadow: var(--shadow);
        }
        .countdown-ring span { color: var(--blue-1); font-weight: 800; }

        .btn-refresh {
            background: var(--blue-1);
            color: #fff;
            border: none;
            border-radius: 50px;
            padding: 10px 22px;
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background .2s, transform .15s, box-shadow .2s;
            box-shadow: 0 4px 14px rgba(0,74,173,.35);
        }
        .btn-refresh:hover {
            background: var(--blue-2);
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(0,74,173,.4);
        }
        .btn-refresh:active { transform: scale(.97); }

        /* ── KPI Cards ─────────────────────────────── */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .kpi-card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 24px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            gap: 14px;
            position: relative;
            overflow: hidden;
            transition: transform .25s, box-shadow .25s;
        }
        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            border-radius: var(--radius) var(--radius) 0 0;
        }
        .kpi-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        .kpi-card.blue::before   { background: linear-gradient(90deg, var(--blue-1), var(--blue-3)); }
        .kpi-card.green::before  { background: linear-gradient(90deg, var(--green), #34D399); }
        .kpi-card.orange::before { background: linear-gradient(90deg, var(--orange), #FCD34D); }
        .kpi-card.red::before    { background: linear-gradient(90deg, var(--red), #F87171); }
        .kpi-card.purple::before { background: linear-gradient(90deg, var(--purple), #A78BFA); }
        .kpi-card.teal::before   { background: linear-gradient(90deg, #0D9488, #2DD4BF); }

        .kpi-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .kpi-label {
            font-size: 12px;
            font-weight: 700;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .7px;
        }

        .kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .kpi-icon.blue   { background: rgba(0,74,173,.08);   color: var(--blue-1); }
        .kpi-icon.green  { background: rgba(16,185,129,.1);  color: var(--green); }
        .kpi-icon.orange { background: rgba(245,158,11,.1);  color: var(--orange); }
        .kpi-icon.red    { background: rgba(239,68,68,.1);   color: var(--red); }
        .kpi-icon.purple { background: rgba(139,92,246,.1);  color: var(--purple); }
        .kpi-icon.teal   { background: rgba(13,148,136,.1);  color: #0D9488; }

        .kpi-value {
            font-size: 34px;
            font-weight: 800;
            color: var(--text);
            line-height: 1;
        }
        .kpi-value small {
            font-size: 14px;
            font-weight: 600;
            color: var(--muted);
            margin-left: 4px;
        }

        .kpi-sub {
            font-size: 12px;
            font-weight: 600;
            color: var(--muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .kpi-sub.up   { color: var(--green); }
        .kpi-sub.warn { color: var(--orange); }

        /* ── Dois painéis lado a lado ─────────────── */
        .panels-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 24px;
        }

        @media (max-width: 1100px) {
            .panels-row { grid-template-columns: 1fr; }
        }

        /* ── Painel / Card ─────────────────────────── */
        .panel {
            background: var(--card);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .panel-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
        }

        .panel-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .panel-title-icon {
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: rgba(0,74,173,.08);
            color: var(--blue-1);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .panel-badge {
            font-size: 11px;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 20px;
            background: var(--bg);
            color: var(--muted);
        }

        .panel-body { padding: 20px 24px; }

        /* ── Gráfico de barras (Top Vídeos) ─────────── */
        .bar-chart { display: flex; flex-direction: column; gap: 18px; }

        .bar-item { display: flex; flex-direction: column; gap: 6px; }

        .bar-meta {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
        }

        .bar-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 60%;
        }

        .bar-channel {
            font-size: 11px;
            color: var(--muted);
            font-weight: 500;
        }

        .bar-views {
            font-size: 13px;
            font-weight: 800;
            color: var(--blue-1);
            white-space: nowrap;
        }

        .bar-track {
            height: 8px;
            background: var(--bg);
            border-radius: 20px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: 20px;
            transition: width 1s cubic-bezier(.4,0,.2,1);
        }

        .bar-rank {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            font-size: 11px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            flex-shrink: 0;
            color: #fff;
        }
        .bar-rank.gold   { background: #F59E0B; }
        .bar-rank.silver { background: #94A3B8; }
        .bar-rank.bronze { background: #B45309; }
        .bar-rank.fourth { background: #60A5FA; }
        .bar-rank.fifth  { background: #A78BFA; }

        /* ── Atividade em tempo real ─────────────── */
        .activity-feed { display: flex; flex-direction: column; gap: 0; }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border);
            transition: background .15s;
            animation: fadeSlide .4s ease both;
        }
        .activity-item:last-child { border-bottom: none; }

        @keyframes fadeSlide {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .activity-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--green);
            flex-shrink: 0;
            box-shadow: 0 0 0 3px rgba(16,185,129,.2);
            animation: dotPulse 2s ease-in-out infinite;
        }
        @keyframes dotPulse {
            0%,100% { box-shadow: 0 0 0 3px rgba(16,185,129,.2); }
            50%      { box-shadow: 0 0 0 6px rgba(16,185,129,.05); }
        }

        .activity-info { flex: 1; min-width: 0; }

        .activity-title {
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .activity-sub {
            font-size: 11px;
            color: var(--muted);
            margin-top: 2px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .activity-time {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            white-space: nowrap;
            background: var(--bg);
            padding: 3px 8px;
            border-radius: 20px;
        }

        .ip-badge {
            background: rgba(0,74,173,.07);
            color: var(--blue-1);
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            letter-spacing: .3px;
        }

        /* ── Painel completo (1 coluna) ─────────────── */
        .panel-full {
            background: var(--card);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 24px;
        }

        /* ── Barra de progresso circular (engajamento) ─ */
        .engagement-display {
            display: flex;
            align-items: center;
            gap: 24px;
        }

        .eng-ring {
            position: relative;
            width: 90px;
            height: 90px;
            flex-shrink: 0;
        }
        .eng-ring svg { transform: rotate(-90deg); }
        .eng-ring-track { fill: none; stroke: var(--bg); stroke-width: 8; }
        .eng-ring-fill  { fill: none; stroke: var(--blue-1); stroke-width: 8; stroke-linecap: round; transition: stroke-dashoffset 1.2s ease; }
        .eng-ring-label {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            font-weight: 800;
            color: var(--text);
        }
        .eng-ring-label small { font-size: 9px; color: var(--muted); font-weight: 600; }

        .eng-info h4 { font-size: 22px; font-weight: 800; color: var(--text); }
        .eng-info p  { font-size: 13px; color: var(--muted); margin-top: 4px; }

        /* ── Responsivo ─────────────────────────────── */
        @media (max-width: 900px) {
            .page-content { margin-left: 80px; width: calc(100% - 80px); padding: 24px 20px; }
            .kpi-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 600px) {
            .kpi-grid { grid-template-columns: 1fr; }
            .page-header { flex-direction: column; }
        }
    </style>
</head>
<body>

<!-- ═══════════ SIDEBAR ═══════════ -->
<?php include 'sidebar.php'; ?>

<!-- ═══════════ CONTEÚDO ═══════════ -->
<main class="page-content">

    <!-- Cabeçalho -->
    <div class="page-header">
        <div class="page-header-left">
            <h1 class="page-title">
                Estatísticas
                <span class="live-badge">Live</span>
            </h1>
        </div>
        <div class="header-actions">
            <div class="countdown-ring">
                <i data-lucide="clock" style="width:14px;height:14px;"></i>
                Atualiza em <span id="countdown">60</span>s
            </div>
            <button class="btn-refresh" onclick="window.location.reload()">
                <i data-lucide="refresh-cw" style="width:16px;height:16px;"></i>
                Atualizar
            </button>
        </div>
    </div>

    <!-- ── KPI Cards ── -->
    <div class="kpi-grid">

        <div class="kpi-card blue">
            <div class="kpi-header">
                <span class="kpi-label">Total de Visualizações</span>
                <div class="kpi-icon blue"><i data-lucide="eye" style="width:18px;"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($total_views) ?></div>
            <div class="kpi-sub up">
                <i data-lucide="trending-up" style="width:13px;"></i>
                Acumulado na plataforma
            </div>
        </div>

        <div class="kpi-card green">
            <div class="kpi-header">
                <span class="kpi-label">Aulas Ativas</span>
                <div class="kpi-icon green"><i data-lucide="play-circle" style="width:18px;"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($total_videos) ?></div>
            <div class="kpi-sub up">
                <i data-lucide="check-circle" style="width:13px;"></i>
                Conteúdo aprovado
            </div>
        </div>

        <div class="kpi-card purple">
            <div class="kpi-header">
                <span class="kpi-label">Alunos Cadastrados</span>
                <div class="kpi-icon purple"><i data-lucide="graduation-cap" style="width:18px;"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($total_users) ?></div>
            <div class="kpi-sub up">
                <i data-lucide="user-plus" style="width:13px;"></i>
                +<?= $new_users_week ?> esta semana
            </div>
        </div>

        <div class="kpi-card teal">
            <div class="kpi-header">
                <span class="kpi-label">Canais Educativos</span>
                <div class="kpi-icon teal"><i data-lucide="tv-2" style="width:18px;"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($total_channels) ?></div>
            <div class="kpi-sub">
                <i data-lucide="layers" style="width:13px;"></i>
                Canais na plataforma
            </div>
        </div>

        <div class="kpi-card orange">
            <div class="kpi-header">
                <span class="kpi-label">Pendentes Revisão</span>
                <div class="kpi-icon orange"><i data-lucide="clock" style="width:18px;"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($total_pending) ?></div>
            <div class="kpi-sub warn">
                <i data-lucide="alert-circle" style="width:13px;"></i>
                Aguardando aprovação
            </div>
        </div>

        <div class="kpi-card blue" style="--blue-1:#7C3AED;">
            <div class="kpi-header">
                <span class="kpi-label">Comentários</span>
                <div class="kpi-icon blue" style="background:rgba(124,58,237,.1);color:#7C3AED;"><i data-lucide="message-circle" style="width:18px;"></i></div>
            </div>
            <div class="kpi-value"><?= number_format($total_comments) ?></div>
            <div class="kpi-sub">
                <i data-lucide="users" style="width:13px;"></i>
                Interações dos alunos
            </div>
        </div>

    </div>

    <!-- ── Painéis: Top Vídeos + Atividade ── -->
    <div class="panels-row">

        <!-- Top 5 Vídeos -->
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">
                    <div class="panel-title-icon"><i data-lucide="award" style="width:16px;"></i></div>
                    Top 5 Aulas Mais Vistas
                </div>
                <span class="panel-badge">Este mês</span>
            </div>
            <div class="panel-body">
                <div class="bar-chart">
                    <?php
                    $rank_classes = ['gold','silver','bronze','fourth','fifth'];
                    foreach ($top_videos as $i => $v):
                        $pct = $max_views > 0 ? round(($v['views_count'] / $max_views) * 100) : 0;
                        $color = $bar_colors[$i] ?? '#93C5FD';
                    ?>
                    <div class="bar-item">
                        <div class="bar-meta">
                            <div style="display:flex;align-items:center;min-width:0;">
                                <span class="bar-rank <?= $rank_classes[$i] ?>"><?= $i+1 ?></span>
                                <div style="min-width:0;">
                                    <div class="bar-label"><?= htmlspecialchars($v['title'] ?? 'Sem título') ?></div>
                                    <div class="bar-channel"><?= htmlspecialchars($v['channel_name'] ?? 'House Edu') ?></div>
                                </div>
                            </div>
                            <span class="bar-views"><?= number_format($v['views_count']) ?> views</span>
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width:0%;background:<?= $color ?>;" data-width="<?= $pct ?>%"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($top_videos)): ?>
                        <p style="text-align:center;color:var(--muted);padding:24px 0;font-size:14px;">Nenhuma aula encontrada.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Atividade em Tempo Real -->
        <div class="panel">
            <div class="panel-head">
                <div class="panel-title">
                    <div class="panel-title-icon" style="background:rgba(16,185,129,.1);color:var(--green);">
                        <i data-lucide="activity" style="width:16px;"></i>
                    </div>
                    Atividade Recente
                </div>
                <span class="panel-badge" style="background:rgba(16,185,129,.1);color:var(--green);">Tempo Real</span>
            </div>
            <div class="panel-body" style="padding-top:8px;padding-bottom:8px;">
                <div class="activity-feed">
                    <?php foreach ($recent_views as $rv): ?>
                    <div class="activity-item">
                        <div class="activity-dot"></div>
                        <div class="activity-info">
                            <div class="activity-title"><?= htmlspecialchars($rv['title'] ?? 'Aula') ?></div>
                            <div class="activity-sub">
                                <span class="ip-badge"><?= htmlspecialchars($rv['ip_address'] ?? '–') ?></span>
                                assistiu à aula
                            </div>
                        </div>
                        <div class="activity-time"><?= date('H:i', strtotime($rv['viewed_at'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($recent_views)): ?>
                        <p style="text-align:center;color:var(--muted);padding:32px 0;font-size:14px;">Nenhuma atividade recente.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <!-- ── Painel de Engajamento ── -->
    <div class="panel-full">
        <div class="panel-head">
            <div class="panel-title">
                <div class="panel-title-icon" style="background:rgba(245,158,11,.1);color:var(--orange);">
                    <i data-lucide="zap" style="width:16px;"></i>
                </div>
                Índice de Engajamento
            </div>
        </div>
        <div class="panel-body">
            <div class="engagement-display">
                <!-- SVG Ring -->
                <div class="eng-ring" id="engRing">
                    <svg width="90" height="90" viewBox="0 0 90 90">
                        <circle class="eng-ring-track" cx="45" cy="45" r="37"/>
                        <circle class="eng-ring-fill" cx="45" cy="45" r="37"
                            stroke-dasharray="232.5"
                            stroke-dashoffset="232.5"
                            id="engFill"/>
                    </svg>
                    <div class="eng-ring-label">
                        <span id="engVal">0</span>
                        <small>views/aula</small>
                    </div>
                </div>
                <div class="eng-info">
                    <h4 id="engDisplay"><?= $avg_views ?> <span style="font-size:16px;color:var(--muted);font-weight:600;">views por aula</span></h4>
                    <p>Média de visualizações por aula publicada na plataforma.</p>
                    <div style="margin-top:16px;display:flex;gap:24px;flex-wrap:wrap;">
                        <div>
                            <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Total Views</div>
                            <div style="font-size:18px;font-weight:800;color:var(--text);"><?= number_format($total_views) ?></div>
                        </div>
                        <div>
                            <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Aulas Ativas</div>
                            <div style="font-size:18px;font-weight:800;color:var(--text);"><?= number_format($total_videos) ?></div>
                        </div>
                        <div>
                            <div style="font-size:11px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Interações</div>
                            <div style="font-size:18px;font-weight:800;color:var(--text);"><?= number_format($total_comments) ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</main>

<script>
    if (typeof lucide !== 'undefined') { lucide.createIcons(); }

    // ── Countdown de refresh ──
    let seconds = 60;
    const countdownEl = document.getElementById('countdown');
    const timer = setInterval(() => {
        seconds--;
        if (countdownEl) countdownEl.textContent = seconds;
        if (seconds <= 0) { clearInterval(timer); window.location.reload(); }
    }, 1000);

    // ── Animar barras do gráfico ──
    window.addEventListener('load', () => {
        document.querySelectorAll('.bar-fill').forEach((el, i) => {
            setTimeout(() => {
                el.style.width = el.dataset.width;
            }, 100 + i * 120);
        });

        // ── Animar ring de engajamento ──
        const avg = <?= $avg_views ?>;
        const maxEng = 500; // referência
        const pct = Math.min(avg / maxEng, 1);
        const circumference = 232.5;
        const offset = circumference - pct * circumference;
        const fill = document.getElementById('engFill');
        const valEl = document.getElementById('engVal');
        if (fill) {
            setTimeout(() => {
                fill.style.strokeDashoffset = offset;
                // Contador animado
                let current = 0;
                const step = avg / 40;
                const interval = setInterval(() => {
                    current = Math.min(current + step, avg);
                    if (valEl) valEl.textContent = current.toFixed(1);
                    if (current >= avg) clearInterval(interval);
                }, 30);
            }, 400);
        }
    });

    // ── Confirmar saída ──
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
        }).then((result) => {
            if (result.isConfirmed) window.location.href = url;
        });
    }
</script>
</body>
</html>
