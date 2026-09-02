<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

try {
    $stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
    $stmt_c->execute([$user_id]);
    $meu_canal = $stmt_c->fetch();

    if (!$meu_canal) {
        header("Location: ../index.php?info=criar_canal");
        exit;
    }

    $canal_id = $meu_canal['id'];

    // Stats do canal
    $stmt_v = $pdo->prepare("SELECT COUNT(*) as total, COALESCE(SUM(views_count),0) as views FROM videos WHERE channel_id = ?");
    $stmt_v->execute([$canal_id]);
    $stats = $stmt_v->fetch();

} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}

$erros_msg = [
    'campo_vazio'          => 'O nome do canal não pode estar vazio.',
    'tipo_arquivo_invalido'=> 'Tipo de ficheiro inválido. Use JPG, PNG ou WebP.',
    'arquivo_muito_grande' => 'Ficheiro demasiado grande (máx. 5MB para perfil, 10MB para banner).',
    'falha_upload'         => 'Erro ao fazer upload da imagem.',
    'falha_atualizacao'    => 'Erro ao guardar as alterações. Tente novamente.',
    'canal_nao_encontrado' => 'Canal não encontrado.',
];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>House Edu — Editar Canal</title>
    <meta name="description" content="Personalize o seu canal educativo na plataforma House Edu.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --blue:        #004AAD;
            --blue-dark:   #003380;
            --blue-mid:    #0055CC;
            --blue-light:  #EEF4FF;
            --teal:        #0EA5A0;
            --teal-light:  #E0F7F6;
            --text:        #0D1B2A;
            --muted:       #64748B;
            --line:        #E2E8F0;
            --white:       #FFFFFF;
            --bg:          #F1F5FB;
            --success:     #16A34A;
            --success-bg:  #DCFCE7;
            --error:       #DC2626;
            --error-bg:    #FEF2F2;
            --radius-sm:   10px;
            --radius-md:   16px;
            --radius-lg:   24px;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
        }

        /* ── NAV ── */
        nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            height: 64px;
            background: var(--white);
            border-bottom: 1px solid var(--line);
            display: flex; align-items: center;
            padding: 0 32px;
            gap: 16px;
            box-shadow: 0 1px 8px rgba(0,0,0,0.05);
        }
        .nav-logo {
            display: flex; align-items: center; gap: 10px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800; font-size: 18px; color: var(--blue);
            text-decoration: none; margin-right: auto;
        }
        .nav-logo-icon {
            width: 36px; height: 36px;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 16px;
        }
        .nav-back {
            display: flex; align-items: center; gap: 7px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 600; font-size: 13px;
            color: var(--muted); text-decoration: none;
            padding: 8px 16px; border-radius: var(--radius-sm);
            border: 1px solid var(--line);
            transition: all 0.2s;
        }
        .nav-back:hover { color: var(--blue); border-color: var(--blue); background: var(--blue-light); }
        .nav-pill {
            background: var(--blue-light); color: var(--blue);
            padding: 6px 14px; border-radius: 20px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700; font-size: 12px;
            border: 1px solid #C7DDF9;
        }

        /* ── LAYOUT ── */
        .page-wrap {
            max-width: 1100px;
            margin: 0 auto;
            padding: 88px 24px 60px;
        }

        /* ── PAGE HEADER ── */
        .page-header {
            margin-bottom: 32px;
        }
        .page-header-top {
            display: flex; align-items: center; gap: 18px;
            margin-bottom: 8px;
        }
        .page-icon {
            width: 52px; height: 52px; border-radius: 16px;
            background: linear-gradient(135deg, var(--blue), var(--teal));
            display: flex; align-items: center; justify-content: center;
            color: white; font-size: 22px;
            box-shadow: 0 4px 16px rgba(0,74,173,0.25);
            flex-shrink: 0;
        }
        .page-header h1 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 28px; font-weight: 800;
            color: var(--text); letter-spacing: -0.5px;
        }
        .page-header p {
            font-size: 14px; color: var(--muted);
            margin-left: 70px;
        }

        /* ── ALERTS ── */
        .alert {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 18px; border-radius: var(--radius-sm);
            font-size: 14px; font-weight: 600;
            margin-bottom: 24px;
            border-left: 4px solid;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .alert-success { background: var(--success-bg); color: var(--success); border-color: var(--success); }
        .alert-error   { background: var(--error-bg);   color: var(--error);   border-color: var(--error); }

        /* ── GRID ── */
        .edit-grid {
            display: grid;
            grid-template-columns: 340px 1fr;
            gap: 24px;
            align-items: start;
        }

        /* ── CARDS ── */
        .card {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid var(--line);
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
            overflow: hidden;
        }
        .card-head {
            padding: 20px 24px 16px;
            border-bottom: 1px solid var(--line);
            display: flex; align-items: center; gap: 10px;
        }
        .card-head-icon {
            width: 34px; height: 34px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 15px;
        }
        .icon-blue  { background: var(--blue-light); color: var(--blue); }
        .icon-teal  { background: var(--teal-light); color: var(--teal); }
        .icon-warn  { background: #FEF3C7; color: #D97706; }
        .card-head h2 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 15px; font-weight: 700; color: var(--text);
        }
        .card-head p {
            font-size: 12px; color: var(--muted); margin-top: 1px;
        }
        .card-body {
            padding: 24px;
        }

        /* ── PREVIEW SIDEBAR ── */
        .preview-wrap { position: sticky; top: 84px; }

        /* Canal preview card */
        .preview-channel {
            border-radius: var(--radius-md);
            overflow: hidden;
        }
        .preview-banner {
            height: 110px;
            background: linear-gradient(125deg, #003380 0%, #004AAD 50%, #0EA5A0 100%);
            position: relative;
            transition: all 0.3s;
        }
        .preview-banner img {
            width: 100%; height: 100%; object-fit: cover;
        }
        .preview-body {
            padding: 0 16px 20px;
        }
        .preview-avatar-row {
            display: flex; align-items: flex-end; gap: 12px;
            margin-top: -32px; margin-bottom: 12px;
        }
        .preview-avatar {
            width: 64px; height: 64px; border-radius: 14px;
            background: linear-gradient(135deg, var(--blue-dark), var(--teal));
            border: 3px solid var(--white);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 24px; font-weight: 800; color: white;
            background-size: cover; background-position: center;
            flex-shrink: 0;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .preview-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .preview-verified {
            display: inline-flex; align-items: center; gap: 4px;
            background: linear-gradient(90deg, var(--blue-light), var(--teal-light));
            border: 1px solid #C7DDF9;
            color: var(--blue);
            padding: 3px 10px; border-radius: 20px;
            font-size: 10px; font-weight: 700;
            font-family: 'Plus Jakarta Sans', sans-serif;
            letter-spacing: 0.5px; text-transform: uppercase;
            margin-bottom: 6px;
        }
        .preview-name {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 16px; font-weight: 800; color: var(--text);
            margin-bottom: 4px; white-space: nowrap;
            overflow: hidden; text-overflow: ellipsis;
        }
        .preview-desc {
            font-size: 12px; color: var(--muted);
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2; -webkit-box-orient: vertical;
            overflow: hidden;
        }

        /* Stats mini */
        .preview-stats {
            display: flex; gap: 8px; margin-top: 14px;
        }
        .mini-stat {
            flex: 1; background: var(--bg);
            border: 1px solid var(--line);
            border-radius: var(--radius-sm);
            padding: 10px 8px; text-align: center;
        }
        .mini-stat-num {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 17px; font-weight: 800; color: var(--blue);
            display: block;
        }
        .mini-stat-lbl {
            font-size: 10px; color: var(--muted); font-weight: 500;
        }

        /* Dicas card */
        .tips-list {
            list-style: none;
            display: flex; flex-direction: column; gap: 10px;
        }
        .tips-list li {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 13px; color: var(--muted); line-height: 1.5;
        }
        .tip-icon {
            width: 24px; height: 24px; border-radius: 7px;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; flex-shrink: 0; margin-top: 1px;
        }

        /* ── FORM ── */
        .form-section {
            margin-bottom: 28px;
        }
        .form-section:last-of-type { margin-bottom: 0; }

        .section-divider {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 20px;
        }
        .section-divider-icon {
            width: 30px; height: 30px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; flex-shrink: 0;
        }
        .section-divider h3 {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px; font-weight: 700;
            color: var(--text); text-transform: uppercase; letter-spacing: 0.6px;
        }
        .section-divider-line {
            flex: 1; height: 1px; background: var(--line);
        }

        .form-group { margin-bottom: 20px; }
        .form-group:last-child { margin-bottom: 0; }

        .form-group label {
            display: flex; align-items: center; justify-content: space-between;
            font-size: 13px; font-weight: 700;
            color: var(--text);
            margin-bottom: 8px;
        }
        .char-count {
            font-size: 11px; font-weight: 500; color: var(--muted);
            font-family: 'DM Sans', sans-serif;
        }
        .char-count.warn { color: #D97706; }
        .char-count.danger { color: var(--error); }

        .form-group input[type="text"],
        .form-group textarea {
            width: 100%;
            padding: 13px 16px;
            border: 1.5px solid var(--line);
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: var(--text);
            background: var(--bg);
            transition: all 0.2s;
        }
        .form-group input[type="text"]:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--blue);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(0,74,173,0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 110px;
            line-height: 1.6;
        }
        .form-hint {
            font-size: 12px; color: var(--muted);
            margin-top: 6px; display: flex; align-items: center; gap: 5px;
        }

        /* ── UPLOAD ── */
        .upload-label-row {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 10px;
        }
        .upload-label-row span {
            font-size: 13px; font-weight: 700; color: var(--text);
        }
        .upload-badge {
            font-size: 11px; font-weight: 600; color: var(--muted);
            background: var(--bg); border: 1px solid var(--line);
            padding: 3px 10px; border-radius: 20px;
        }

        .upload-zone {
            border: 2px dashed var(--line);
            border-radius: var(--radius-md);
            padding: 28px 24px;
            text-align: center;
            cursor: pointer;
            transition: all 0.25s;
            position: relative;
            background: var(--bg);
        }
        .upload-zone:hover, .upload-zone.drag-over {
            border-color: var(--blue);
            background: var(--blue-light);
        }
        .upload-zone input[type="file"] {
            position: absolute; inset: 0;
            opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .upload-zone-icon {
            width: 48px; height: 48px; border-radius: 14px;
            background: var(--white); border: 1px solid var(--line);
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; margin: 0 auto 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .upload-zone-title {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 14px; font-weight: 700; color: var(--text);
            margin-bottom: 4px;
        }
        .upload-zone-sub {
            font-size: 12px; color: var(--muted);
        }
        .upload-zone-sub b { color: var(--blue); }

        /* Current image strip */
        .current-img-strip {
            display: flex; align-items: center; gap: 12px;
            margin-top: 14px;
            padding: 12px 14px;
            background: var(--bg); border: 1px solid var(--line);
            border-radius: var(--radius-sm);
        }
        .current-img-thumb {
            width: 56px; height: 56px; border-radius: 10px;
            object-fit: cover; flex-shrink: 0;
            border: 1px solid var(--line);
        }
        .current-img-thumb.banner {
            width: 100px; height: 52px; border-radius: 8px;
        }
        .current-img-info { flex: 1; }
        .current-img-info span {
            display: block;
            font-size: 12px; font-weight: 700; color: var(--text);
            margin-bottom: 2px;
        }
        .current-img-info small { font-size: 11px; color: var(--muted); }

        /* New preview */
        .new-preview-strip {
            display: flex; align-items: center; gap: 12px;
            margin-top: 10px;
            padding: 10px 14px;
            background: #F0FDF4; border: 1px solid #BBF7D0;
            border-radius: var(--radius-sm);
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.97); }
            to   { opacity: 1; transform: scale(1); }
        }
        .new-preview-strip img {
            width: 56px; height: 56px; border-radius: 10px;
            object-fit: cover; flex-shrink: 0;
            border: 1px solid #BBF7D0;
        }
        .new-preview-strip img.banner {
            width: 100px; height: 52px; border-radius: 8px;
        }
        .new-preview-strip span {
            font-size: 12px; font-weight: 700; color: var(--success);
        }
        .new-preview-strip small { font-size: 11px; color: var(--muted); display: block; }

        /* ── ACTIONS BAR ── */
        .actions-bar {
            display: flex; align-items: center; gap: 12px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--line);
        }
        .btn-save {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 13px 32px;
            background: linear-gradient(135deg, var(--blue), var(--blue-mid));
            color: white; border: none; border-radius: var(--radius-sm);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 700; font-size: 14px;
            cursor: pointer; transition: all 0.2s;
            box-shadow: 0 4px 16px rgba(0,74,173,0.3);
        }
        .btn-save:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,74,173,0.4); }
        .btn-save:active { transform: translateY(0); }

        .btn-cancel {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 13px 24px;
            background: var(--white); color: var(--text);
            border: 1.5px solid var(--line); border-radius: var(--radius-sm);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 600; font-size: 14px;
            cursor: pointer; transition: all 0.2s;
            text-decoration: none;
        }
        .btn-cancel:hover { border-color: var(--blue); color: var(--blue); background: var(--blue-light); }

        .btn-danger {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 13px 20px;
            background: var(--white); color: var(--error);
            border: 1.5px solid #FECACA; border-radius: var(--radius-sm);
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 600; font-size: 14px;
            cursor: pointer; transition: all 0.2s;
            text-decoration: none; margin-left: auto;
        }
        .btn-danger:hover { background: var(--error-bg); border-color: var(--error); }

        .saving-spinner {
            display: none; width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,0.4);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .edit-grid { grid-template-columns: 1fr; }
            .preview-wrap { position: static; }
        }
        @media (max-width: 600px) {
            nav { padding: 0 16px; }
            .page-wrap { padding: 76px 16px 40px; }
            .page-header h1 { font-size: 22px; }
            .page-header p { margin-left: 0; }
            .card-body { padding: 16px; }
            .actions-bar { flex-wrap: wrap; }
            .btn-save { flex: 1; justify-content: center; }
            .btn-cancel { flex: 1; justify-content: center; }
            .btn-danger { width: 100%; justify-content: center; margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- NAV -->
<nav>
    <a class="nav-logo" href="../index.php">
        <img src="../ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
        House Edu.
    </a>
    <span class="nav-pill">✏️ Editar Canal</span>
    <a href="./" class="nav-back">
        <i data-lucide="arrow-left" style="width:14px;height:14px;"></i>
        Voltar ao canal
    </a>
</nav>

<div class="page-wrap">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="page-header-top">
            <div class="page-icon"><i data-lucide="settings-2"></i></div>
            <h1>Configurações do Canal</h1>
        </div>
        <p>Personalize a identidade do seu canal educativo e atraia mais alunos.</p>
    </div>

    <!-- ALERTS -->
    <?php if (isset($_GET['sucesso'])): ?>
        <div class="alert alert-success">
            <i data-lucide="check-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
            As alterações foram guardadas com sucesso!
        </div>
    <?php endif; ?>
    <?php if (isset($_GET['erro'])): ?>
        <div class="alert alert-error">
            <i data-lucide="alert-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
            <?= htmlspecialchars($erros_msg[$_GET['erro']] ?? 'Erro desconhecido. Tente novamente.') ?>
        </div>
    <?php endif; ?>

    <div class="edit-grid">

        <!-- ══ SIDEBAR: PREVIEW + TIPS ══ -->
        <div class="preview-wrap">

            <!-- Pré-visualização -->
            <div class="card" style="margin-bottom:20px;">
                <div class="card-head">
                    <div class="card-head-icon icon-blue"><i data-lucide="eye" style="width:16px;height:16px;"></i></div>
                    <div>
                        <h2>Pré-visualização</h2>
                        <p>Assim ficará o teu canal</p>
                    </div>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="preview-channel">
                        <div class="preview-banner" id="preview-banner">
                            <?php if ($meu_canal['cover_image']): ?>
                                <img id="preview-banner-img" src="imagens/<?= htmlspecialchars($meu_canal['cover_image']) ?>" alt="Banner">
                            <?php else: ?>
                                <img id="preview-banner-img" src="" alt="Banner" style="display:none;">
                            <?php endif; ?>
                        </div>
                        <div class="preview-body">
                            <div class="preview-avatar-row">
                                <div class="preview-avatar" id="preview-avatar"
                                     <?php if($meu_canal['profile_image']): ?>
                                     style="background-image:url('imagens/<?= htmlspecialchars($meu_canal['profile_image']) ?>');background-size:cover;background-position:center;font-size:0;"
                                     <?php endif; ?>>
                                    <?php if(!$meu_canal['profile_image']): ?>
                                        <span id="preview-avatar-letter"><?= mb_substr($meu_canal['name'],0,1) ?></span>
                                    <?php else: ?>
                                        <span id="preview-avatar-letter" style="display:none;"><?= mb_substr($meu_canal['name'],0,1) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="preview-verified"><i data-lucide="check-circle" style="width:10px;height:10px;"></i> Canal Verificado</div>
                                </div>
                            </div>
                            <div class="preview-name" id="preview-name"><?= htmlspecialchars($meu_canal['name']) ?></div>
                            <div class="preview-desc" id="preview-desc"><?= htmlspecialchars($meu_canal['description'] ?? 'Sem descrição ainda...') ?></div>
                        </div>
                    </div>

                    <div class="preview-stats">
                        <div class="mini-stat">
                            <span class="mini-stat-num"><?= number_format($stats['total']) ?></span>
                            <span class="mini-stat-lbl">Vídeos</span>
                        </div>
                        <div class="mini-stat">
                            <span class="mini-stat-num"><?= number_format($stats['views']) ?></span>
                            <span class="mini-stat-lbl">Visualizações</span>
                        </div>
                        <div class="mini-stat">
                            <span class="mini-stat-num">✓</span>
                            <span class="mini-stat-lbl">Verificado</span>
                        </div>
                    </div>
                    <div style="padding:16px;">
                        <p style="font-size:11px;color:var(--muted);text-align:center;">
                            A pré-visualização atualiza em tempo real enquanto editas.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Dicas -->
            <div class="card">
                <div class="card-head">
                    <div class="card-head-icon icon-teal"><i data-lucide="lightbulb" style="width:16px;height:16px;"></i></div>
                    <div>
                        <h2>Dicas de Educador</h2>
                        <p>Para um canal com mais impacto</p>
                    </div>
                </div>
                <div class="card-body">
                    <ul class="tips-list">
                        <li>
                            <div class="tip-icon icon-blue"><i data-lucide="type" style="width:11px;height:11px;"></i></div>
                            <span>Use um <b>nome claro e descritivo</b> que reflita a área de ensino do canal.</span>
                        </li>
                        <li>
                            <div class="tip-icon icon-teal"><i data-lucide="align-left" style="width:11px;height:11px;"></i></div>
                            <span>A descrição deve indicar <b>o que os alunos irão aprender</b> e a quem se destina.</span>
                        </li>
                        <li>
                            <div class="tip-icon icon-blue"><i data-lucide="image" style="width:11px;height:11px;"></i></div>
                            <span>Use uma <b>foto de perfil profissional</b> — ajuda a criar confiança com os alunos.</span>
                        </li>
                        <li>
                            <div class="tip-icon" style="background:#FEF3C7;color:#D97706;"><i data-lucide="layout" style="width:11px;height:11px;"></i></div>
                            <span>O banner ideal tem <b>1280×320px</b> e deve representar visualmente a temática do canal.</span>
                        </li>
                    </ul>
                </div>
            </div>

        </div>

        <!-- ══ MAIN FORM ══ -->
        <div class="card">
            <div class="card-head">
                <div class="card-head-icon icon-blue"><i data-lucide="edit-3" style="width:16px;height:16px;"></i></div>
                <div>
                    <h2>Informações do Canal</h2>
                    <p>Edite o perfil público do teu canal</p>
                </div>
            </div>
            <div class="card-body">
                <form action="controlador_canal.php" method="POST" enctype="multipart/form-data" id="edit-form">

                    <!-- ── IDENTIDADE ── -->
                    <div class="form-section">
                        <div class="section-divider">
                            <div class="section-divider-icon icon-blue"><i data-lucide="user-circle" style="width:14px;height:14px;"></i></div>
                            <h3>Identidade</h3>
                            <div class="section-divider-line"></div>
                        </div>

                        <div class="form-group">
                            <label for="nome">
                                Nome do Canal
                                <span class="char-count" id="nome-count">0 / 100</span>
                            </label>
                            <input
                                type="text"
                                id="nome"
                                name="nome"
                                value="<?= htmlspecialchars($meu_canal['name']) ?>"
                                required
                                maxlength="100"
                                placeholder="Ex: Programação com João Silva"
                                autocomplete="off"
                            >
                            <p class="form-hint">
                                <i data-lucide="info" style="width:12px;height:12px;color:var(--blue);"></i>
                                Este nome aparece na página do canal e nos vídeos.
                            </p>
                        </div>

                        <div class="form-group">
                            <label for="descricao">
                                Descrição do Canal
                                <span class="char-count" id="desc-count">0 / 500</span>
                            </label>
                            <textarea
                                id="descricao"
                                name="descricao"
                                placeholder="Olá! Neste canal ensino Matemática para o Ensino Secundário, com foco em exercícios práticos e exames nacionais..."
                                maxlength="500"
                            ><?= htmlspecialchars($meu_canal['description'] ?? '') ?></textarea>
                            <p class="form-hint">
                                <i data-lucide="info" style="width:12px;height:12px;color:var(--blue);"></i>
                                Descreve o que o canal ensina e a quem se destina (máx. 500 caracteres).
                            </p>
                        </div>
                    </div>

                    <!-- ── IMAGENS ── -->
                    <div class="form-section">
                        <div class="section-divider">
                            <div class="section-divider-icon icon-teal"><i data-lucide="image" style="width:14px;height:14px;"></i></div>
                            <h3>Imagens do Canal</h3>
                            <div class="section-divider-line"></div>
                        </div>

                        <!-- Foto de Perfil -->
                        <div class="form-group">
                            <div class="upload-label-row">
                                <span>Foto de Perfil</span>
                                <span class="upload-badge">PNG, JPG, WebP · Máx. 5MB</span>
                            </div>
                            <label class="upload-zone" for="profile_image" id="profile-zone">
                                <input type="file" id="profile_image" name="profile_image" accept="image/*">
                                <div class="upload-zone-icon"><i data-lucide="camera" style="width:22px;height:22px;color:var(--blue);"></i></div>
                                <div class="upload-zone-title">Clica ou arrasta para carregar</div>
                                <div class="upload-zone-sub">Recomendado: <b>400×400px</b> · formato quadrado</div>
                            </label>
                            <?php if ($meu_canal['profile_image']): ?>
                                <div class="current-img-strip" id="current-profile">
                                    <img class="current-img-thumb" src="imagens/<?= htmlspecialchars($meu_canal['profile_image']) ?>" alt="Foto atual">
                                    <div class="current-img-info">
                                        <span>Foto atual</span>
                                        <small>Seleciona uma nova foto para substituir</small>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="current-img-strip" id="current-profile" style="display:none;">
                                    <img class="current-img-thumb" src="" alt="">
                                    <div class="current-img-info"><span>Foto atual</span></div>
                                </div>
                            <?php endif; ?>
                            <div id="new-profile-preview" style="display:none;" class="new-preview-strip">
                                <img id="new-profile-img" src="" alt="Nova foto" style="width:56px;height:56px;border-radius:10px;object-fit:cover;border:1px solid #BBF7D0;">
                                <div>
                                    <span>✓ Nova foto selecionada</span>
                                    <small id="new-profile-name"></small>
                                </div>
                            </div>
                        </div>

                        <!-- Banner -->
                        <div class="form-group">
                            <div class="upload-label-row">
                                <span>Imagem de Banner</span>
                                <span class="upload-badge">PNG, JPG, WebP · Máx. 10MB</span>
                            </div>
                            <label class="upload-zone" for="cover_image" id="cover-zone">
                                <input type="file" id="cover_image" name="cover_image" accept="image/*">
                                <div class="upload-zone-icon"><i data-lucide="layout-template" style="width:22px;height:22px;color:var(--teal);"></i></div>
                                <div class="upload-zone-title">Clica ou arrasta para carregar</div>
                                <div class="upload-zone-sub">Recomendado: <b>1280×320px</b> · formato panorâmico</div>
                            </label>
                            <?php if ($meu_canal['cover_image']): ?>
                                <div class="current-img-strip" id="current-cover">
                                    <img class="current-img-thumb banner" src="imagens/<?= htmlspecialchars($meu_canal['cover_image']) ?>" alt="Banner atual">
                                    <div class="current-img-info">
                                        <span>Banner atual</span>
                                        <small>Seleciona uma nova imagem para substituir</small>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="current-img-strip" id="current-cover" style="display:none;"></div>
                            <?php endif; ?>
                            <div id="new-cover-preview" style="display:none;" class="new-preview-strip">
                                <img id="new-cover-img" src="" alt="Novo banner" style="width:100px;height:52px;border-radius:8px;object-fit:cover;border:1px solid #BBF7D0;">
                                <div>
                                    <span>✓ Novo banner selecionado</span>
                                    <small id="new-cover-name"></small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ── ZONA PERIGOSA ── -->
                    <div class="form-section">
                        <div class="section-divider">
                            <div class="section-divider-icon icon-warn"><i data-lucide="shield-alert" style="width:14px;height:14px;"></i></div>
                            <h3>Zona de Risco</h3>
                            <div class="section-divider-line"></div>
                        </div>
                        <div style="background:#FFF7ED;border:1px solid #FED7AA;border-radius:var(--radius-sm);padding:16px 18px;display:flex;align-items:center;gap:14px;">
                            <i data-lucide="trash-2" style="width:20px;height:20px;color:#D97706;flex-shrink:0;"></i>
                            <div style="flex:1;">
                                <div style="font-size:13px;font-weight:700;color:#92400E;margin-bottom:3px;">Eliminar Canal</div>
                                <div style="font-size:12px;color:#B45309;">Esta ação é irreversível. Todos os vídeos e dados do canal serão apagados permanentemente.</div>
                            </div>
                            <a href="deletar_canal.php" id="btn-delete-canal"
                               style="display:inline-flex;align-items:center;gap:6px;padding:9px 16px;background:white;color:#DC2626;border:1.5px solid #FECACA;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;transition:all 0.2s;white-space:nowrap;"
                               onmouseover="this.style.background='#FEF2F2';this.style.borderColor='#DC2626';"
                               onmouseout="this.style.background='white';this.style.borderColor='#FECACA';">
                                <i data-lucide="trash-2" style="width:13px;height:13px;"></i>
                                Eliminar
                            </a>
                        </div>
                    </div>

                    <!-- ── ACTIONS ── -->
                    <div class="actions-bar">
                        <button type="submit" class="btn-save" id="btn-save">
                            <span class="saving-spinner" id="save-spinner"></span>
                            <i data-lucide="save" style="width:16px;height:16px;" id="save-icon"></i>
                            Guardar Alterações
                        </button>
                        <a href="./" class="btn-cancel">
                            <i data-lucide="x" style="width:15px;height:15px;"></i>
                            Cancelar
                        </a>
                    </div>

                </form>
            </div>
        </div>

    </div><!-- /edit-grid -->
</div><!-- /page-wrap -->

<script>
if (typeof lucide !== 'undefined') { lucide.createIcons(); }

/* ── Pré-visualização em tempo real ── */
const nomeInput  = document.getElementById('nome');
const descInput  = document.getElementById('descricao');
const previewName = document.getElementById('preview-name');
const previewDesc = document.getElementById('preview-desc');
const previewAvatar = document.getElementById('preview-avatar');
const previewAvatarLetter = document.getElementById('preview-avatar-letter');
const nomeCount  = document.getElementById('nome-count');
const descCount  = document.getElementById('desc-count');

function updateCharCount(input, counter, max) {
    const len = input.value.length;
    counter.textContent = len + ' / ' + max;
    counter.className = 'char-count';
    if (len > max * 0.85) counter.classList.add('warn');
    if (len > max * 0.95) counter.classList.add('danger');
}

nomeInput.addEventListener('input', function() {
    previewName.textContent = this.value || 'Nome do Canal';
    // Atualiza letra do avatar se sem imagem de perfil
    if (previewAvatarLetter.style.display !== 'none') {
        previewAvatarLetter.textContent = this.value.charAt(0).toUpperCase() || '?';
    }
    updateCharCount(this, nomeCount, 100);
});

descInput.addEventListener('input', function() {
    previewDesc.textContent = this.value || 'Sem descrição ainda...';
    updateCharCount(this, descCount, 500);
});

// Init counters
updateCharCount(nomeInput, nomeCount, 100);
updateCharCount(descInput, descCount, 500);

/* ── Preview Foto de Perfil ── */
document.getElementById('profile_image').addEventListener('change', function() {
    if (!this.files || !this.files[0]) return;
    const file = this.files[0];
    const reader = new FileReader();
    reader.onload = (e) => {
        // Atualiza preview sidebar
        previewAvatar.style.backgroundImage = `url('${e.target.result}')`;
        previewAvatar.style.backgroundSize = 'cover';
        previewAvatar.style.backgroundPosition = 'center';
        previewAvatar.style.fontSize = '0';
        previewAvatarLetter.style.display = 'none';

        // Mostra strip nova imagem
        document.getElementById('new-profile-img').src = e.target.result;
        document.getElementById('new-profile-name').textContent = file.name + ' · ' + (file.size / 1024 / 1024).toFixed(2) + ' MB';
        document.getElementById('new-profile-preview').style.display = 'flex';
    };
    reader.readAsDataURL(file);
});

/* ── Preview Banner ── */
document.getElementById('cover_image').addEventListener('change', function() {
    if (!this.files || !this.files[0]) return;
    const file = this.files[0];
    const reader = new FileReader();
    reader.onload = (e) => {
        // Atualiza banner no preview
        const bannerImg = document.getElementById('preview-banner-img');
        bannerImg.src = e.target.result;
        bannerImg.style.display = 'block';

        // Mostra strip nova imagem
        document.getElementById('new-cover-img').src = e.target.result;
        document.getElementById('new-cover-name').textContent = file.name + ' · ' + (file.size / 1024 / 1024).toFixed(2) + ' MB';
        document.getElementById('new-cover-preview').style.display = 'flex';
    };
    reader.readAsDataURL(file);
});

/* ── Drag & Drop visual feedback ── */
['profile-zone', 'cover-zone'].forEach(id => {
    const zone = document.getElementById(id);
    zone.addEventListener('dragover', (e) => { e.preventDefault(); zone.classList.add('drag-over'); });
    zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
    zone.addEventListener('drop', () => zone.classList.remove('drag-over'));
});

/* ── Submit com loading ── */
document.getElementById('edit-form').addEventListener('submit', function() {
    const btn = document.getElementById('btn-save');
    const spinner = document.getElementById('save-spinner');
    const icon = document.getElementById('save-icon');
    btn.disabled = true;
    btn.style.opacity = '0.8';
    spinner.style.display = 'inline-block';
    icon.style.display = 'none';
});

/* ── Confirmar eliminação ── */
document.getElementById('btn-delete-canal').addEventListener('click', function(e) {
    e.preventDefault();
    const href = this.getAttribute('href');

    Swal.fire({
        title: 'Zona de Perigo',
        text: 'Isto irá levá-lo à página de exclusão definitiva do canal. Tem a certeza que deseja prosseguir?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#EE5D50',
        cancelButtonColor: '#64748B',
        confirmButtonText: 'Prosseguir para exclusão',
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        customClass: {
            popup: 'swal2-custom-popup'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = href;
        }
    });
});
</script>
</body>
</html>
