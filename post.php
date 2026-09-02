<?php
require_once "includes/db.php";
startSecureSession($pdo);
include_once("csrf.php");

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];

$query = "SELECT v.*, c.name as channel_name, c.description as channel_desc, c.profile_image as channel_avatar,
                 u.name as user_name, cat.name as category_name, c.id as channel_id_val
          FROM videos v
          LEFT JOIN channels c ON v.channel_id = c.id
          INNER JOIN users u ON v.user_id = u.id
          LEFT JOIN categories cat ON v.category_id = cat.id
          WHERE v.id = ?";

$stmt = $pdo->prepare($query);
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    header("Location: index.php");
    exit;
}

$user_session = $_SESSION['utilizador'] ?? null;
$pode_ver = true; // Permite assistir vídeos publicados

$nome_display = $post['channel_name'] ?: $post['user_name'];

// Comentários
$queryComentario = "SELECT c.id, c.content, u.name as user_name, u.id AS user_id
                    FROM comments c
                    INNER JOIN users u ON c.user_id = u.id
                    WHERE c.video_id = ?
                    ORDER BY c.created_at DESC";
$stmtC = $pdo->prepare($queryComentario);
$stmtC->execute([$id]);
$dadosComentarios = $stmtC->fetchAll();

// Reactions
$stmtL = $pdo->prepare("SELECT COUNT(*) AS total FROM reactions WHERE video_id = ? AND type = 'like'");
$stmtL->execute([$id]);
$likesCount = $stmtL->fetch()['total'] ?? 0;

$stmtD = $pdo->prepare("SELECT COUNT(*) AS total FROM reactions WHERE video_id = ? AND type = 'dislike'");
$stmtD->execute([$id]);
$dislikesCount = $stmtD->fetch()['total'] ?? 0;

// Progresso
$user_progress = null;
if ($user_session) {
    $stmt_p = $pdo->prepare("SELECT * FROM user_progress WHERE user_id = ? AND video_id = ?");
    $stmt_p->execute([$user_session['ID'], $id]);
    $user_progress = $stmt_p->fetch();
}

// Curso / Aulas
$lesson_info = null;
$course_modules = [];
$stmt_check_l = $pdo->prepare("SELECT l.*, m.course_id, c.title as course_title
                               FROM lessons l
                               JOIN modules m ON l.module_id = m.id
                               JOIN courses c ON m.course_id = c.id
                               WHERE l.video_id = ? LIMIT 1");
$stmt_check_l->execute([$id]);
$lesson_info = $stmt_check_l->fetch();

if ($lesson_info) {
    $stmt_struct = $pdo->prepare("SELECT m.id as module_id, m.title as module_title,
                                 l.id as lesson_id, l.video_id as lesson_video_id, l.title as lesson_title
                                 FROM modules m
                                 LEFT JOIN lessons l ON m.id = l.module_id
                                 WHERE m.course_id = ?
                                 ORDER BY m.order_index ASC, l.order_index ASC");
    $stmt_struct->execute([$lesson_info['course_id']]);
    while($row = $stmt_struct->fetch()) {
        $course_modules[$row['module_id']]['title'] = $row['module_title'];
        if ($row['lesson_id']) {
            $course_modules[$row['module_id']]['lessons'][] = $row;
        }
    }
}

// Relacionados
$relacionados = [];
if (empty($course_modules)) {
    if ($post['category_id']) {
        $queryRel = "SELECT v.*, c.name as channel_name
                     FROM videos v
                     LEFT JOIN channels c ON v.channel_id = c.id
                     WHERE v.category_id = ? AND v.id != ? AND v.status = 'approved'
                     ORDER BY v.views_count DESC LIMIT 8";
        $stmtRel = $pdo->prepare($queryRel);
        $stmtRel->execute([$post['category_id'], $id]);
        $relacionados = $stmtRel->fetchAll();
    }
    if (empty($relacionados)) {
        $queryRecent = "SELECT v.*, c.name as channel_name
                        FROM videos v
                        LEFT JOIN channels c ON v.channel_id = c.id
                        WHERE v.id != ? AND v.status = 'approved'
                        ORDER BY v.views_count DESC LIMIT 8";
        $stmtRecent = $pdo->prepare($queryRecent);
        $stmtRecent->execute([$id]);
        $relacionados = $stmtRecent->fetchAll();
    }
}

// Seguidores
$seguindo = false;
if ($user_session && $post['channel_id']) {
    $stmt_seg = $pdo->prepare("SELECT id FROM follows WHERE channel_id = ? AND user_id = ?");
    $stmt_seg->execute([$post['channel_id'], $user_session['ID']]);
    if ($stmt_seg->fetch()) $seguindo = true;
}

$is_completed = ($user_progress && $user_progress['status'] == 'completed');
$progress_pct = 0;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($post['title']) ?> — House Edu</title>
    <meta name="description" content="<?= htmlspecialchars(substr($post['description'], 0, 155)) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <?php include 'includes/theme_loader.php'; ?>
    <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    <script src="assets/js/lucide.min.js"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --blue:       #004AAD;
            --blue-dark:  #003380;
            --blue-mid:   #0055CC;
            --plyr-color-main: var(--blue);
            --blue-light: #EEF4FF;
            --teal:       #0EA5A0;
            --teal-light: #E0F7F6;
            --text:       #0D1B2A;
            --muted:      #64748B;
            --line:       #E2E8F0;
            --white:      #FFFFFF;
            --bg:         #F1F5FB;
            --success:    #16A34A;
            --error:      #DC2626;
            --nav-h:      64px;
        }

        [data-theme="dark"] {
            --blue:       #3B82F6;
            --blue-dark:  #2563EB;
            --blue-mid:   #60A5FA;
            --plyr-color-main: var(--blue);
            --blue-light: rgba(59, 130, 246, 0.15);
            --teal:       #38BDF8;
            --teal-light: rgba(56, 189, 248, 0.15);
            --text:       #F1F5F9;
            --muted:      #94A3B8;
            --line:       rgba(255, 255, 255, 0.05);
            --white:      #0F172A;
            --bg:         #0B1121;
        }
        
        [data-theme="dark"] .topbar {
            background: rgba(15, 23, 42, 0.98) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ══ TOPBAR ══ */
        .topbar {
            position: fixed; top: 0; left: 0; right: 0; z-index: 200;
            height: var(--nav-h);
            background: var(--white);
            border-bottom: 1px solid var(--line);
            box-shadow: 0 1px 8px rgba(0,0,0,0.06);
            display: flex; align-items: center;
            padding: 0 24px;
            gap: 16px;
        }
        .topbar-logo {
            display: flex; align-items: center; gap: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800; font-size: 17px; color: var(--blue);
            text-decoration: none; flex-shrink: 0;
        }
        .topbar-logo-icon {
            width: 34px; height: 34px; border-radius: 9px;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 15px;
        }
        .topbar-divider {
            width: 1px; height: 28px; background: var(--line);
            margin: 0 4px;
        }
        .topbar-course-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 600; color: var(--muted);
            flex: 1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .topbar-right { display: flex; align-items: center; gap: 10px; margin-left: auto; flex-shrink: 0; }

        .topbar-progress-wrap {
            display: flex; align-items: center; gap: 10px;
        }
        .topbar-progress-bar {
            width: 120px; height: 5px; background: var(--line); border-radius: 3px; overflow: hidden;
        }
        .topbar-progress-fill {
            height: 100%; background: var(--teal); border-radius: 3px;
            transition: width 0.5s ease;
        }
        .topbar-progress-label {
            font-size: 12px; font-weight: 600; color: var(--muted);
        }

        .btn-topbar {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: 8px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 600;
            cursor: pointer; transition: all 0.2s; text-decoration: none; border: none;
        }
        .btn-topbar-ghost {
            background: var(--bg); color: var(--text);
            border: 1px solid var(--line);
        }
        .btn-topbar-ghost:hover { background: var(--line); color: var(--blue); }
        .btn-topbar-teal { background: var(--teal); color: white; }
        .btn-topbar-teal:hover { background: #0b8c88; }

        /* ══ LAYOUT ══ */
        .watch-layout {
            display: flex;
            margin-top: var(--nav-h);
            min-height: calc(100vh - var(--nav-h));
        }

        /* ══ SIDEBAR (currículo) ══ */
        .curriculum-sidebar {
            width: 360px;
            flex-shrink: 0;
            background: var(--white);
            border-left: 1px solid var(--line);
            position: fixed;
            top: var(--nav-h);
            right: 0;
            bottom: 0;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .curriculum-sidebar::-webkit-scrollbar { width: 4px; }
        .curriculum-sidebar::-webkit-scrollbar-track { background: transparent; }
        .curriculum-sidebar::-webkit-scrollbar-thumb { background: var(--line); border-radius: 2px; }

        .sidebar-head {
            padding: 20px;
            border-bottom: 1px solid var(--line);
            position: sticky; top: 0; background: var(--white); z-index: 2;
        }
        .sidebar-head h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 700; color: var(--text);
            margin-bottom: 4px;
        }
        .sidebar-head p {
            font-size: 12px; color: var(--muted);
        }

        /* Módulo */
        .module-group { border-bottom: 1px solid var(--line); }
        .module-title {
            display: flex; align-items: center; justify-content: space-between;
            padding: 14px 20px; cursor: pointer;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 12px; font-weight: 700;
            color: var(--muted);
            text-transform: uppercase; letter-spacing: 0.6px;
            user-select: none;
            transition: color 0.2s;
            background: var(--bg);
        }
        .module-title:hover { color: var(--text); }

        /* Aula item */
        .lesson-item {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 20px 12px 36px;
            text-decoration: none;
            transition: background 0.15s;
            cursor: pointer;
        }
        .lesson-item:hover { background: var(--bg); }
        .lesson-item.active {
            background: var(--blue-light);
            border-left: 3px solid var(--blue);
        }
        .lesson-item.completed .lesson-status-icon { color: var(--teal); }
        .lesson-status-icon { width: 18px; height: 18px; flex-shrink: 0; color: var(--line); }
        .lesson-item-info { flex: 1; min-width: 0; }
        .lesson-item-title {
            font-size: 13px; font-weight: 600;
            color: var(--text);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            transition: color 0.15s;
        }
        .lesson-item.active .lesson-item-title { color: var(--blue); font-weight: 700; }
        .lesson-item:hover .lesson-item-title { color: var(--blue); }
        .lesson-item-meta { font-size: 11px; color: var(--muted); margin-top: 2px; }

        /* ══ MAIN CONTENT AREA ══ */
        .watch-main {
            flex: 1;
            margin-right: 360px; /* sidebar width */
            display: flex;
            flex-direction: column;
            background: var(--bg);
        }

        /* Player */
        .player-wrap {
            background: #000;
            width: 100%;
            aspect-ratio: 16/9;
            max-height: calc(100vh - var(--nav-h) - 20px);
            position: relative;
        }
        #videoplayer {
            width: 100%; height: 100%;
            display: block;
        }

        /* Progress bar overlay */
        .player-progress-overlay {
            position: absolute; bottom: 0; left: 0; right: 0;
            height: 3px; background: rgba(255,255,255,0.2); pointer-events: none;
        }
        .player-progress-fill-overlay {
            height: 100%; background: var(--teal); width: 0%;
            transition: width 1s linear;
        }

        /* Completed banner */
        .completed-banner {
            display: none;
            position: absolute; top: 20px; right: 20px;
            background: rgba(22,163,74,0.92);
            backdrop-filter: blur(8px);
            color: white; padding: 10px 18px; border-radius: 12px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 700;
            display: flex; align-items: center; gap: 7px;
            animation: fadeInDown 0.5s ease;
            z-index: 5;
        }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ══ INFO SECTION ══ */
        .info-section {
            background: var(--white);
            padding: 28px 36px;
            border-bottom: 1px solid var(--line);
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex; align-items: center; gap: 6px;
            font-size: 12px; color: var(--muted);
            margin-bottom: 14px;
        }
        .breadcrumb a { color: var(--blue); text-decoration: none; font-weight: 600; }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb-sep { color: var(--line); }

        /* Status badge */
        .status-row {
            display: flex; align-items: center; gap: 8px; margin-bottom: 10px;
        }
        .badge-category {
            display: inline-flex; align-items: center; gap: 5px;
            background: var(--blue-light); color: var(--blue);
            padding: 4px 12px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .badge-completed {
            display: inline-flex; align-items: center; gap: 5px;
            background: #DCFCE7; color: var(--success);
            padding: 4px 12px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .badge-pending {
            display: inline-flex; align-items: center; gap: 5px;
            background: #FEF3C7; color: #D97706;
            padding: 4px 12px; border-radius: 20px;
            font-size: 11px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .video-title-main {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 24px; font-weight: 800;
            color: var(--text); letter-spacing: -0.5px;
            margin-bottom: 18px; line-height: 1.3;
        }

        /* Toolbar */
        .video-toolbar {
            display: flex; align-items: center; gap: 12px;
            flex-wrap: wrap;
        }

        /* Channel info */
        .channel-info-strip {
            display: flex; align-items: center; gap: 12px;
            flex: 1; min-width: 220px;
        }
        .channel-avatar-sm {
            width: 44px; height: 44px; border-radius: 12px;
            background: linear-gradient(135deg, var(--blue-dark), var(--teal));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 18px; font-weight: 800; color: white;
            background-size: cover; background-position: center;
            flex-shrink: 0;
        }
        .channel-info-text {}
        .channel-name-sm {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px; font-weight: 700; color: var(--text);
        }
        .channel-sub-sm {
            display: flex; align-items: center; gap: 5px;
            font-size: 12px; color: var(--muted); margin-top: 1px;
        }
        .channel-verified-dot {
            width: 14px; height: 14px; color: var(--teal);
        }

        /* Action buttons */
        .action-btns { display: flex; align-items: center; gap: 8px; }
        .btn-action {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 40px; border: none;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 700;
            cursor: pointer; transition: all 0.2s; text-decoration: none;
        }
        .btn-action-light {
            background: var(--bg); color: var(--text);
            border: 1px solid var(--line);
        }
        .btn-action-light:hover { background: var(--line); }
        .btn-action-light.active { background: var(--blue-light); color: var(--blue); border-color: var(--blue); }

        .btn-follow {
            background: var(--blue); color: white;
            border: 1px solid var(--blue);
        }
        .btn-follow:hover { background: var(--blue-dark); }
        .btn-follow.following { background: var(--bg); color: var(--muted); border-color: var(--line); }
        .btn-follow.following:hover { border-color: var(--error); color: var(--error); background: #FEF2F2; }

        .btn-focus {
            background: var(--bg); color: var(--text);
            border: 1px solid var(--line);
        }
        .btn-focus:hover { background: var(--line); color: var(--blue); }

        /* ══ DESCRIPTION ══ */
        .desc-section {
            background: var(--white);
            padding: 0 36px 28px;
        }
        .desc-box {
            background: var(--bg);
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 20px 24px;
        }
        .desc-meta-row {
            display: flex; align-items: center; gap: 20px;
            margin-bottom: 14px; flex-wrap: wrap;
        }
        .desc-meta-item {
            display: flex; align-items: center; gap: 6px;
            font-size: 13px; font-weight: 600; color: var(--muted);
        }
        .desc-text {
            font-size: 14px; color: var(--text); line-height: 1.7;
        }
        .desc-text.collapsed {
            display: -webkit-box;
            -webkit-line-clamp: 4;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .btn-show-more {
            background: none; border: none; padding: 0;
            font-size: 13px; font-weight: 700; color: var(--blue);
            cursor: pointer; margin-top: 10px; display: block;
        }
        .btn-show-more:hover { text-decoration: underline; }

        /* ══ COMMENTS ══ */
        .comments-section {
            background: var(--white);
            padding: 28px 36px 48px;
        }
        .comments-header {
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 24px;
        }
        .comments-header h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 18px; font-weight: 800; color: var(--text);
        }
        .comments-count-badge {
            background: var(--blue-light); color: var(--blue);
            padding: 3px 10px; border-radius: 20px;
            font-size: 12px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        /* New comment form */
        .comment-form-wrap {
            display: flex; gap: 14px;
            margin-bottom: 32px;
            padding-bottom: 28px;
            border-bottom: 1px solid var(--line);
        }
        .comment-avatar {
            width: 40px; height: 40px; border-radius: 10px;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 16px; font-weight: 800; color: white;
            flex-shrink: 0;
        }
        .comment-input-wrap { flex: 1; }
        .comment-textarea {
            width: 100%; padding: 12px 16px;
            border: 1.5px solid var(--line); border-radius: 12px;
            font-family: 'DM Sans', sans-serif; font-size: 14px;
            color: var(--text); background: var(--bg);
            resize: none; outline: none; transition: all 0.2s;
            min-height: 80px;
        }
        .comment-textarea:focus {
            border-color: var(--blue); background: var(--white);
            box-shadow: 0 0 0 3px rgba(0,74,173,0.08);
        }
        .comment-form-actions {
            display: flex; justify-content: flex-end; gap: 8px; margin-top: 10px;
        }
        .btn-comment-submit {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 20px; border-radius: 10px; border: none;
            background: var(--blue); color: white;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 700; cursor: pointer;
            transition: all 0.2s;
        }
        .btn-comment-submit:hover { background: var(--blue-dark); transform: translateY(-1px); }
        .btn-comment-cancel {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 9px 16px; border-radius: 10px;
            background: var(--bg); color: var(--muted);
            border: 1px solid var(--line);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 600; cursor: pointer;
            transition: all 0.2s;
        }
        .btn-comment-cancel:hover { background: var(--line); }

        /* Comment items */
        .comment-item {
            display: flex; gap: 14px;
            padding: 18px 0;
            border-bottom: 1px solid var(--bg);
            transition: background 0.3s;
        }
        .comment-item:last-child { border-bottom: none; }
        .comment-item-avatar {
            width: 38px; height: 38px; border-radius: 10px;
            background: linear-gradient(135deg, var(--muted), #94A3B8);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px; font-weight: 800; color: white;
            flex-shrink: 0;
        }
        .comment-item-body { flex: 1; }
        .comment-item-user {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 700; color: var(--blue);
            margin-bottom: 4px;
        }
        .comment-item-text {
            font-size: 14px; color: var(--text); line-height: 1.6;
        }
        .comment-item-actions {
            display: flex; align-items: center; gap: 12px; margin-top: 8px;
        }
        .btn-del-comment {
            background: none; border: none; padding: 0;
            font-size: 12px; font-weight: 700; color: var(--muted);
            cursor: pointer; transition: color 0.2s;
            display: flex; align-items: center; gap: 4px;
        }
        .btn-del-comment:hover { color: var(--error); }

        /* ══ RELATED SIDEBAR ══ */
        .related-sidebar {
            width: 360px;
            flex-shrink: 0;
            background: var(--white);
            border-left: 1px solid var(--line);
            position: fixed;
            top: var(--nav-h);
            right: 0;
            bottom: 0;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .related-sidebar::-webkit-scrollbar { width: 4px; }
        .related-sidebar::-webkit-scrollbar-thumb { background: var(--line); border-radius: 2px; }

        .related-head {
            padding: 20px 20px 14px;
            border-bottom: 1px solid var(--line);
            position: sticky; top: 0; background: var(--white); z-index: 2;
        }
        .related-head h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 700; color: var(--text);
        }

        .rel-item {
            display: flex; gap: 12px; padding: 14px 16px;
            text-decoration: none; transition: background 0.15s;
            border-bottom: 1px solid var(--line);
        }
        .rel-item:hover { background: var(--bg); }
        .rel-thumb-wrap {
            width: 120px; aspect-ratio: 16/9;
            background: #000; border-radius: 8px;
            overflow: hidden; flex-shrink: 0; position: relative;
        }
        .rel-thumb-wrap video { width: 100%; height: 100%; object-fit: cover; }
        .rel-duration {
            position: absolute; bottom: 4px; right: 4px;
            background: rgba(0,0,0,0.75); color: white;
            font-size: 10px; font-weight: 700; padding: 2px 5px;
            border-radius: 4px;
        }
        .rel-info { flex: 1; min-width: 0; }
        .rel-title {
            font-size: 13px; font-weight: 700;
            color: var(--text);
            display: -webkit-box; -webkit-line-clamp: 2;
            -webkit-box-orient: vertical; overflow: hidden;
            line-height: 1.4; margin-bottom: 6px;
        }
        .rel-channel {
            font-size: 11px; color: var(--muted);
            font-weight: 500;
        }
        .rel-views {
            font-size: 11px; color: var(--muted);
            margin-top: 3px;
        }

        /* ══ FOCUS MODE ══ */
        body.focus-mode {
            background: #0D1B2A !important;
            overflow: hidden;
        }
        body.focus-mode .topbar { background: #0D1B2A; border-bottom-color: rgba(255,255,255,0.1); }
        body.focus-mode .topbar-logo { color: white; }
        body.focus-mode .topbar-course-title { color: rgba(255,255,255,0.6); }
        body.focus-mode .topbar-divider { background: rgba(255,255,255,0.12); }
        body.focus-mode .topbar-progress-label { color: rgba(255,255,255,0.6); }
        body.focus-mode .topbar-progress-bar { background: rgba(255,255,255,0.15); }
        body.focus-mode .btn-topbar-ghost { background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.8); border-color: rgba(255,255,255,0.12); }
        body.focus-mode .btn-topbar-ghost:hover { background: rgba(255,255,255,0.15); color: white; }
        body.focus-mode .watch-layout { background: #0D1B2A; }
        body.focus-mode .watch-main { margin-right: 0; background: #000; }
        body.focus-mode .curriculum-sidebar,
        body.focus-mode .related-sidebar { display: none; }
        body.focus-mode .info-section,
        body.focus-mode .desc-section,
        body.focus-mode .comments-section { display: none; }
        body.focus-mode .player-wrap {
            max-height: calc(100vh - var(--nav-h));
            aspect-ratio: unset;
            height: calc(100vh - var(--nav-h));
        }

        /* ══ RESPONSIVE ══ */
        @media (max-width: 1200px) {
            .curriculum-sidebar, .related-sidebar { width: 300px; }
            .watch-main { margin-right: 300px; }
        }
        @media (max-width: 900px) {
            .curriculum-sidebar, .related-sidebar {
                position: static; width: 100%; height: auto;
            }
            .watch-main { margin-right: 0; }
            .watch-layout { flex-direction: column; }
            .info-section, .desc-section, .comments-section { padding-left: 20px; padding-right: 20px; }
            .player-wrap { max-height: none; }
        }
        @media (max-width: 600px) {
            .topbar-course-title { display: none; }
            .topbar-divider { display: none; }
            .video-title-main { font-size: 18px; }
            .video-toolbar { gap: 8px; }
            .action-btns { flex-wrap: wrap; }
        }
    </style>
</head>
<body>

<!-- ══ TOPBAR ══ -->
<header class="topbar">
    <a class="topbar-logo" href="index.php">
        <img src="ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
        House Edu.
    </a>
    <div class="topbar-divider"></div>
    <span class="topbar-course-title">
        <?= $lesson_info ? htmlspecialchars($lesson_info['course_title']) : htmlspecialchars($post['title']) ?>
    </span>

    <div class="topbar-right">
        <?php if ($user_session): ?>
            <div class="topbar-progress-wrap">
                <div class="topbar-progress-bar">
                    <div class="topbar-progress-fill" id="topbar-progress" style="width: 0%"></div>
                </div>
                <span class="topbar-progress-label" id="topbar-progress-label">0%</span>
            </div>
        <?php endif; ?>

        <button class="btn-topbar btn-topbar-ghost" id="toggleFocus" title="Modo Foco">
            <i data-lucide="maximize-2" style="width:14px;height:14px;"></i>
            <span class="focus-label">Modo Foco</span>
        </button>

        <?php if ($user_session): ?>
            <a href="index.php" class="btn-topbar btn-topbar-ghost">
                <i data-lucide="grid-2x2" style="width:14px;height:14px;"></i>
                Explorar
            </a>
        <?php else: ?>
            <a href="Login/" class="btn-topbar btn-topbar-teal">Iniciar Sessão</a>
        <?php endif; ?>
    </div>
</header>

<!-- ══ WATCH LAYOUT ══ -->
<div class="watch-layout">

    <!-- ══ MAIN: PLAYER + INFO ══ -->
    <div class="watch-main">

        <!-- Player -->
        <div class="player-wrap">
            <video id="videoplayer" controls autoplay>
                <source src="<?= htmlspecialchars('Post/' . $post['video_path']) ?>">
            </video>
            <div class="player-progress-overlay">
                <div class="player-progress-fill-overlay" id="player-prog-fill"></div>
            </div>
            <?php if ($is_completed): ?>
            <div class="completed-banner" style="display:flex;">
                <i data-lucide="check-circle" style="width:16px;height:16px;"></i>
                Aula concluída
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="info-section">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <a href="index.php">Início</a>
                <span class="breadcrumb-sep"><i data-lucide="chevron-right" style="width:12px;height:12px;"></i></span>
                <?php if ($lesson_info): ?>
                    <span><?= htmlspecialchars($lesson_info['course_title']) ?></span>
                    <span class="breadcrumb-sep"><i data-lucide="chevron-right" style="width:12px;height:12px;"></i></span>
                <?php endif; ?>
                <span style="color:var(--muted);"><?= htmlspecialchars($post['title']) ?></span>
            </div>

            <!-- Status badges -->
            <div class="status-row">
                <?php if ($post['category_name']): ?>
                    <span class="badge-category">
                        <i data-lucide="tag" style="width:10px;height:10px;"></i>
                        <?= htmlspecialchars($post['category_name']) ?>
                    </span>
                <?php endif; ?>
                <?php if ($user_session): ?>
                    <?php if ($is_completed): ?>
                        <span class="badge-completed" id="completion-badge">
                            <i data-lucide="check-circle" style="width:11px;height:11px;"></i>
                            Concluída
                        </span>
                    <?php else: ?>
                        <span class="badge-pending" id="completion-badge">
                            <i data-lucide="clock" style="width:11px;height:11px;"></i>
                            Em progresso
                        </span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <h1 class="video-title-main"><?= htmlspecialchars($post['title']) ?></h1>

            <div class="video-toolbar">
                <!-- Channel strip -->
                <div class="channel-info-strip">
                    <div class="channel-avatar-sm"
                         <?php if (!empty($post['channel_avatar'])): ?>
                         style="background-image:url('meuCanal/imagens/<?= htmlspecialchars($post['channel_avatar']) ?>');background-size:cover;background-position:center;font-size:0;"
                         <?php endif; ?>>
                        <?php if (empty($post['channel_avatar'])): ?>
                            <?= mb_substr($nome_display, 0, 1) ?>
                        <?php endif; ?>
                    </div>
                    <div class="channel-info-text">
                        <div class="channel-name-sm"><?= htmlspecialchars($nome_display) ?></div>
                        <div class="channel-sub-sm">
                            <i data-lucide="check-circle" style="width:13px;height:13px;color:var(--teal);"></i>
                            Canal Verificado
                            &nbsp;·&nbsp;
                            <i data-lucide="eye" style="width:12px;height:12px;"></i>
                            <?= number_format($post['views_count'] ?? 0) ?> visualizações
                        </div>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="action-btns">
                    <?php if ($user_session && $user_session['ID'] != $post['user_id']): ?>
                        <button id="btn-seguir" data-canal="<?= $post['channel_id'] ?>"
                                class="btn-action btn-follow <?= $seguindo ? 'following' : '' ?>">
                            <i data-lucide="<?= $seguindo ? 'user-check' : 'user-plus' ?>" style="width:14px;height:14px;" id="follow-icon"></i>
                            <span id="follow-label"><?= $seguindo ? 'Seguindo' : 'Seguir' ?></span>
                        </button>
                    <?php endif; ?>

                    <button type="button" id="btn-like" class="btn-action btn-action-light">
                        <i data-lucide="thumbs-up" style="width:14px;height:14px;"></i>
                        <span id="like-count"><?= $likesCount ?></span>
                    </button>
                    <button type="button" id="btn-dislike" class="btn-action btn-action-light">
                        <i data-lucide="thumbs-down" style="width:14px;height:14px;"></i>
                        <span id="dislike-count"><?= $dislikesCount ?></span>
                    </button>
                    <button onclick="compartilhar()" class="btn-action btn-action-light">
                        <i data-lucide="share-2" style="width:14px;height:14px;"></i>
                        Partilhar
                    </button>
                </div>
            </div>
        </div>

        <!-- Description -->
        <div class="desc-section">
            <div class="desc-box">
                <div class="desc-meta-row">
                    <span class="desc-meta-item">
                        <i data-lucide="calendar" style="width:14px;height:14px;color:var(--blue);"></i>
                        <?= date('d M Y', strtotime($post['created_at'] ?? 'now')) ?>
                    </span>
                    <span class="desc-meta-item">
                        <i data-lucide="eye" style="width:14px;height:14px;color:var(--blue);"></i>
                        <?= number_format($post['views_count'] ?? 0) ?> visualizações
                    </span>
                    <span class="desc-meta-item">
                        <i data-lucide="thumbs-up" style="width:14px;height:14px;color:var(--blue);"></i>
                        <?= $likesCount ?> gostos
                    </span>
                    <span class="desc-meta-item">
                        <i data-lucide="message-circle" style="width:14px;height:14px;color:var(--blue);"></i>
                        <?= count($dadosComentarios) ?> comentários
                    </span>
                </div>
                <div class="desc-text collapsed" id="desc-text">
                    <?= nl2br(htmlspecialchars($post['description'])) ?>
                </div>
                <button class="btn-show-more" id="btn-show-more" onclick="toggleDesc()">Mostrar mais</button>
            </div>
        </div>

        <!-- Comments -->
        <div class="comments-section">
            <div class="comments-header">
                <h2>Comentários</h2>
                <span class="comments-count-badge"><?= count($dadosComentarios) ?></span>
            </div>

            <?php if ($user_session): ?>
            <div class="comment-form-wrap">
                <div class="comment-avatar"><?= mb_substr($user_session['Nome'], 0, 1) ?></div>
                <form class="comment-input-wrap" method="POST" action="comentario/controlador.php">
                    <?= csrf_field() ?>
                    <textarea
                        class="comment-textarea"
                        name="texto"
                        placeholder="Partilha a tua dúvida ou contribuição sobre esta aula..."
                        required
                        rows="3"
                    ></textarea>
                    <input type="hidden" name="id_post" value="<?= $id ?>">
                    <div class="comment-form-actions">
                        <button type="reset" class="btn-comment-cancel">Cancelar</button>
                        <button type="submit" class="btn-comment-submit">
                            <i data-lucide="send" style="width:13px;height:13px;"></i>
                            Comentar
                        </button>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <div style="background:var(--bg);border:1px solid var(--line);border-radius:12px;padding:20px;text-align:center;margin-bottom:28px;">
                <p style="font-size:14px;color:var(--muted);margin-bottom:12px;">Inicia sessão para comentar e interagir com a comunidade.</p>
                <a href="Login/" style="display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:var(--blue);color:white;border-radius:10px;text-decoration:none;font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;font-size:13px;">
                    <i data-lucide="log-in" style="width:14px;height:14px;"></i>
                    Iniciar Sessão
                </a>
            </div>
            <?php endif; ?>

            <!-- Comment list -->
            <div class="comment-list">
                <?php foreach ($dadosComentarios as $comentario): ?>
                    <div id="comentario-<?= $comentario['id'] ?>" class="comment-item">
                        <div class="comment-item-avatar"><?= mb_substr($comentario['user_name'], 0, 1) ?></div>
                        <div class="comment-item-body">
                            <div class="comment-item-user">@<?= htmlspecialchars($comentario['user_name']) ?></div>
                            <div class="comment-item-text"><?= nl2br(htmlspecialchars($comentario['content'])) ?></div>
                            <div class="comment-item-actions">
                                <?php if ($user_session && ($comentario['user_id'] == $user_session['ID'] || $user_session['role_id'] == 1)): ?>
                                    <form method="POST" action="comentario/deletar.php" style="display:inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="post" value="<?= $id ?>">
                                        <input type="hidden" name="id" value="<?= (int)$comentario['id'] ?>">
                                        <button type="submit" class="btn-del-comment">
                                            <i data-lucide="trash-2" style="width:12px;height:12px;"></i>
                                            Excluir
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (empty($dadosComentarios)): ?>
                    <div style="text-align:center;padding:40px 20px;color:var(--muted);">
                        <div style="font-size:36px;margin-bottom:12px;">💬</div>
                        <p style="font-size:14px;font-weight:600;">Ainda não há comentários. Sê o primeiro!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div><!-- /watch-main -->

    <!-- ══ SIDEBAR: CURRÍCULO OU RELACIONADOS ══ -->
    <?php if (!empty($course_modules)): ?>
    <aside class="curriculum-sidebar">
        <div class="sidebar-head">
            <h2><i data-lucide="book-open" style="width:14px;height:14px;display:inline;vertical-align:middle;margin-right:6px;color:var(--teal);"></i><?= htmlspecialchars($lesson_info['course_title']) ?></h2>
            <p>Estrutura do curso</p>
        </div>
        <?php foreach ($course_modules as $mid => $module): ?>
            <div class="module-group">
                <div class="module-title">
                    <span><?= htmlspecialchars($module['title']) ?></span>
                    <i data-lucide="chevron-down" style="width:14px;height:14px;"></i>
                </div>
                <?php foreach (($module['lessons'] ?? []) as $less):
                    $isActive = ($less['lesson_video_id'] == $id);
                    $stmt_lp = $pdo->prepare("SELECT status FROM user_progress WHERE user_id = ? AND video_id = ?");
                    $stmt_lp->execute([$user_session['ID'] ?? 0, $less['lesson_video_id']]);
                    $lp = $stmt_lp->fetch();
                    $lessonDone = ($lp && $lp['status'] == 'completed');
                ?>
                    <a href="post.php?id=<?= $less['lesson_video_id'] ?>"
                       class="lesson-item <?= $isActive ? 'active' : '' ?> <?= $lessonDone ? 'completed' : '' ?>">
                        <?php if ($isActive): ?>
                            <i data-lucide="play-circle" style="width:18px;height:18px;color:var(--blue);flex-shrink:0;"></i>
                        <?php elseif ($lessonDone): ?>
                            <i data-lucide="check-circle-2" style="width:18px;height:18px;color:var(--teal);flex-shrink:0;"></i>
                        <?php else: ?>
                            <i data-lucide="circle" style="width:18px;height:18px;color:rgba(255,255,255,0.2);flex-shrink:0;"></i>
                        <?php endif; ?>
                        <div class="lesson-item-info">
                            <div class="lesson-item-title"><?= htmlspecialchars($less['lesson_title'] ?: 'Aula sem título') ?></div>
                            <div class="lesson-item-meta"><?= $lessonDone ? '✓ Concluída' : ($isActive ? '▶ A ver agora' : 'Pendente') ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </aside>

    <?php else: ?>
    <!-- Related videos -->
    <aside class="related-sidebar">
        <div class="related-head">
            <h2><i data-lucide="layers" style="width:14px;height:14px;display:inline;vertical-align:middle;margin-right:6px;color:var(--teal);"></i>Aulas Relacionadas</h2>
        </div>
        <?php if (empty($relacionados)): ?>
            <div style="padding:32px 20px;text-align:center;color:rgba(255,255,255,0.3);font-size:13px;">
                Não há mais aulas nesta categoria.
            </div>
        <?php else: ?>
            <?php foreach ($relacionados as $rel): ?>
                <a href="post.php?id=<?= $rel['id'] ?>" class="rel-item">
                    <div class="rel-thumb-wrap">
                        <video muted onmouseover="this.play()" onmouseout="this.pause();this.currentTime=0;">
                            <source src="<?= htmlspecialchars('Post/' . $rel['video_path']) ?>">
                        </video>
                    </div>
                    <div class="rel-info">
                        <div class="rel-title"><?= htmlspecialchars($rel['title']) ?></div>
                        <div class="rel-channel"><?= htmlspecialchars($rel['channel_name'] ?? 'House Edu') ?></div>
                        <div class="rel-views"><i data-lucide="eye" style="width:10px;height:10px;display:inline;vertical-align:middle;"></i> <?= number_format($rel['views_count'] ?? 0) ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </aside>
    <?php endif; ?>

</div><!-- /watch-layout -->

<script>
const postId = <?= $id ?>;
const video  = document.getElementById('videoplayer');
const lastPos = <?= (int)($user_progress['last_position'] ?? 0) ?>;

// Restaurar posição
if (lastPos > 0 && lastPos < video.duration) {
    video.currentTime = lastPos;
}

// Barra de progresso inline + topbar
function updateProgressUI() {
    if (!video.duration) return;
    const pct = (video.currentTime / video.duration) * 100;
    document.getElementById('player-prog-fill').style.width = pct + '%';
    const topP = document.getElementById('topbar-progress');
    const topL = document.getElementById('topbar-progress-label');
    if (topP) topP.style.width = pct + '%';
    if (topL) topL.textContent = Math.round(pct) + '%';
}
video.addEventListener('timeupdate', updateProgressUI);

// Heartbeat de progresso
function saveProgress() {
    if (!video.duration) return;
    const pct  = video.currentTime / video.duration;
    const status = (video.ended || pct > 0.9) ? 'completed' : 'watching';
    const fd   = new FormData();
    fd.append('video_id', postId);
    fd.append('position', Math.floor(video.currentTime));
    fd.append('status', status);
    fetch('api/progress.php', { method: 'POST', body: fd });

    if (status === 'completed') {
        const badge = document.getElementById('completion-badge');
        if (badge) {
            badge.className = 'badge-completed';
            badge.innerHTML = '<i data-lucide="check-circle" style="width:11px;height:11px;"></i> Concluída';
            if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        }
        const cb = document.querySelector('.completed-banner');
        if (cb) cb.style.display = 'flex';
    }
}
setInterval(saveProgress, 10000);
video.addEventListener('ended', saveProgress);

// Registar view
setTimeout(() => {
    const fd = new FormData();
    fd.append('id', postId);
    fetch('views/registrar.php', { method: 'POST', body: fd });
}, 10000);

// Modo Foco
const btnFocus = document.getElementById('toggleFocus');
btnFocus.addEventListener('click', () => {
    document.body.classList.toggle('focus-mode');
    const isFocus = document.body.classList.contains('focus-mode');
    btnFocus.querySelector('.focus-label').textContent = isFocus ? 'Sair do Foco' : 'Modo Foco';
    btnFocus.querySelector('i').setAttribute('data-lucide', isFocus ? 'minimize-2' : 'maximize-2');
    if (typeof lucide !== 'undefined') { lucide.createIcons(); }
});

// Partilhar
function compartilhar() {
    const url = window.location.href;
    navigator.clipboard.writeText(url)
        .then(() => {
            const btn = document.querySelector('[onclick="compartilhar()"]');
            const orig = btn.innerHTML;
            btn.innerHTML = '<i data-lucide="check" style="width:14px;height:14px;"></i> Copiado!';
            btn.style.background = '#DCFCE7'; btn.style.color = '#16A34A';
            if (typeof lucide !== 'undefined') { lucide.createIcons(); }
            setTimeout(() => { btn.innerHTML = orig; btn.style.background = ''; btn.style.color = ''; if (typeof lucide !== 'undefined') { lucide.createIcons(); } }, 2000);
        })
        .catch(() => alert('Link: ' + url));
}

// Seguir canal
const btnSeguir = document.getElementById('btn-seguir');
if (btnSeguir) {
    let seguindo = <?= $seguindo ? 'true' : 'false' ?>;
    btnSeguir.onclick = function() {
        const fd = new FormData();
        fd.append('canal_id', this.getAttribute('data-canal'));
        fetch('seguir_controlador.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    seguindo = d.action === 'followed';
                    document.getElementById('follow-label').textContent = seguindo ? 'Seguindo' : 'Seguir';
                    btnSeguir.className = 'btn-action btn-follow' + (seguindo ? ' following' : '');
                    document.getElementById('follow-icon').setAttribute('data-lucide', seguindo ? 'user-check' : 'user-plus');
                    if (typeof lucide !== 'undefined') { lucide.createIcons(); }
                }
            });
    };
}

// Reactions
async function enviarVoto(tipo) {
    const fd = new FormData();
    fd.append('video_id', postId);
    fd.append('tipo', tipo);
    try {
        const r = await fetch('meuCanal/toggle_like.php', { method: 'POST', body: fd });
        const d = await r.json();
        if (d.success) {
            document.getElementById('like-count').textContent = d.likes;
            document.getElementById('dislike-count').textContent = d.dislikes;
            const likeBtn = document.getElementById('btn-like');
            const disBtn  = document.getElementById('btn-dislike');
            likeBtn.classList.toggle('active', tipo === 'like');
            disBtn.classList.toggle('active', tipo === 'dislike');
        }
    } catch(e) { console.error(e); }
}
document.getElementById('btn-like')?.addEventListener('click', () => enviarVoto('like'));
document.getElementById('btn-dislike')?.addEventListener('click', () => enviarVoto('dislike'));

// Mostrar mais / menos descrição
function toggleDesc() {
    const d   = document.getElementById('desc-text');
    const btn = document.getElementById('btn-show-more');
    d.classList.toggle('collapsed');
    btn.textContent = d.classList.contains('collapsed') ? 'Mostrar mais' : 'Mostrar menos';
}

// Highlight comentário via hash
window.addEventListener('DOMContentLoaded', () => {
    if (window.location.hash?.startsWith('#comentario-')) {
        const el = document.querySelector(window.location.hash);
        if (el) {
            el.style.background = '#FEF3C7';
            el.style.borderRadius = '12px';
            el.style.padding = '12px';
            setTimeout(() => { el.style.background = ''; el.style.borderRadius = ''; el.style.padding = ''; }, 3000);
        }
    }
});

// Gatilho secreto Admin (5 cliques logo)
let logoClicks = 0, logoTimer;
const logoEl = document.querySelector('.topbar-logo');
if (logoEl) {
    logoEl.addEventListener('click', (e) => {
        e.preventDefault();
        logoClicks++;
        clearTimeout(logoTimer);
        if (logoClicks >= 5) { window.location.href = 'adm-login/'; logoClicks = 0; }
        else {
            logoTimer = setTimeout(() => {
                if (logoClicks === 1) window.location.href = 'index.php';
                logoClicks = 0;
            }, 400);
        }
    });
}

if (typeof lucide !== 'undefined') { lucide.createIcons(); }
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