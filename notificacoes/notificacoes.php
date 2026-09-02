<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

try {
    // Buscar vídeos do usuário com os novos status
    $query = "SELECT v.*, c.name as channel_name 
              FROM videos v 
              LEFT JOIN channels c ON v.channel_id = c.id 
              WHERE v.user_id = ? 
              ORDER BY v.id DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$user_id]);
    $meus_videos = $stmt->fetchAll();

    // Buscar mensagens da administração
    $query_msgs = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC";
    $stmt_msg = $pdo->prepare($query_msgs);
    $stmt_msg->execute([$user_id]);
    $mensagens = $stmt_msg->fetchAll();

    // Marcar como lidas ao entrar na página
    $query_read = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt_read = $pdo->prepare($query_read);
    $stmt_read->execute([$user_id]);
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
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="../assets/js/lucide.min.js"></script>
    <?php include '../includes/theme_loader.php'; ?>
    <title>Notificações — House Edu</title>
    <style>
        :root {
            --primary: #004AAD;
            --primary-dark: #003580;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --bg-main: #F8FAFC;
            --bg-card: #FFFFFF;
            --text-dark: #0F172A;
            --text-muted: #64748B;
            --border-color: #E2E8F0;
            --radius: 24px;
        }

        [data-theme="dark"] {
            --primary: #3B82F6;
            --primary-dark: #2563EB;
            --success: #10B981;
            --warning: #F59E0B;
            --danger: #EF4444;
            --bg-main: #0B1121;
            --bg-card: #0F172A;
            --text-dark: #F1F5F9;
            --text-muted: #94A3B8;
            --border-color: rgba(255, 255, 255, 0.05);
        }
        
        [data-theme="dark"] .nav-top {
            background: rgba(15, 23, 42, 0.98) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        [data-theme="dark"] .btn-back-home {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        [data-theme="dark"] .btn-back-home:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.2);
        }
        
        [data-theme="dark"] .badge-approved { background: rgba(16, 185, 129, 0.15); color: #34D399; }
        [data-theme="dark"] .badge-pending { background: rgba(245, 158, 11, 0.15); color: #FBBF24; }
        [data-theme="dark"] .badge-rejected { background: rgba(239, 68, 68, 0.15); color: #F87171; }
        
        [data-theme="dark"] .btn-link {
            background: rgba(59, 130, 246, 0.1);
            color: #60A5FA;
        }
        [data-theme="dark"] .btn-link:hover {
            background: rgba(59, 130, 246, 0.2);
            border-color: transparent;
            box-shadow: none;
        }
        
        [data-theme="dark"] .btn-disabled {
            background: transparent;
            border-color: rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
        }
        
        [data-theme="dark"] .empty-icon {
            background: rgba(255, 255, 255, 0.05);
        }


        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg-main);
            color: var(--text-dark);
            min-height: 100vh;
            padding-top: 90px;
            padding-bottom: 60px;
        }

        /* ── Header / NavBar ── */
        .nav-top {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 72px;
            background-color: var(--bg-card);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 40px;
            z-index: 1000;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.04);
            border-bottom: 1px solid var(--border-color);
        }
        .nav-logo {
            display: flex; align-items: center; gap: 12px;
            font-size: 22px; font-weight: 900;
            color: var(--text-dark); text-decoration: none;
            letter-spacing: -0.5px;
        }
        .nav-logo-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--primary), #0066FF);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            color: white;
            box-shadow: 0 4px 12px rgba(0,74,173,0.3);
        }
        .btn-back-home {
            display: flex; align-items: center; gap: 8px;
            background: #F1F5F9; color: var(--primary);
            padding: 10px 18px; border-radius: 14px;
            font-weight: 700; font-size: 14px; text-decoration: none;
            transition: 0.2s;
        }
        .btn-back-home:hover { background: #E2E8F0; }

        /* ── Main Container ── */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            flex-direction: column;
            gap: 40px;
        }

        .page-header {
            margin-bottom: 12px;
        }
        .page-title {
            font-size: 32px; font-weight: 800; color: var(--text-dark);
            letter-spacing: -0.5px; margin-bottom: 4px;
            display: flex; align-items: center; gap: 12px;
        }
        .page-sub {
            color: var(--text-muted); font-size: 15px; font-weight: 500;
        }

        /* ── Sections ── */
        .section-title {
            font-size: 16px; font-weight: 800; color: var(--text-dark);
            text-transform: uppercase; letter-spacing: 0.8px;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 10px;
        }
        .section-title i { color: var(--primary); }

        /* ── Notification Card ── */
        .notification-card {
            background: var(--bg-card);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .notification-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.06);
        }
        
        /* Left Accent Line */
        .notification-card::before {
            content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
            background: var(--primary);
        }
        .notification-card.approved::before { background: var(--success); }
        .notification-card.pending::before { background: var(--warning); }
        .notification-card.rejected::before { background: var(--danger); }

        /* Card Content */
        .notification-header {
            display: flex; justify-content: space-between; align-items: flex-start;
            margin-bottom: 12px;
        }
        .notification-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 800;
            text-transform: uppercase; letter-spacing: 0.5px;
        }
        .badge-approved { background: #DCFCE7; color: #166534; }
        .badge-pending { background: #FEF3C7; color: #92400E; }
        .badge-rejected { background: #FEE2E2; color: #991B1B; }

        .notification-title {
            font-size: 17px; font-weight: 800; color: var(--text-dark);
            margin-bottom: 8px; line-height: 1.4;
        }
        
        .notification-meta {
            display: flex; align-items: center; gap: 8px;
            font-size: 13px; font-weight: 600; color: var(--text-muted);
        }

        .notification-msg {
            font-size: 15px; color: var(--text-dark); font-weight: 500;
            line-height: 1.6; display: flex; align-items: flex-start; gap: 12px;
            margin-bottom: 12px;
        }
        
        /* Actions */
        .notification-actions {
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px dashed var(--border-color);
        }
        .btn-link {
            display: inline-flex; align-items: center; gap: 8px;
            color: var(--primary); text-decoration: none; font-weight: 800; font-size: 14px;
            padding: 10px 20px; border-radius: 12px;
            background: #F1F5F9; border: 1px solid transparent;
            transition: 0.2s; cursor: pointer;
        }
        .btn-link:hover {
            background: white; border-color: var(--primary); box-shadow: 0 4px 12px rgba(0,74,173,0.1);
        }
        .btn-disabled {
            display: inline-flex; align-items: center; gap: 8px;
            color: #94A3B8; font-weight: 700; font-size: 14px;
            padding: 10px 20px; border-radius: 12px;
            background: #F8FAFC; border: 1px dashed #CBD5E1;
            cursor: not-allowed;
        }

        /* Empty State */
        .empty-state {
            text-align: center; padding: 48px 20px;
            background: var(--bg-card); border-radius: var(--radius);
            box-shadow: 0 4px 20px rgba(0,0,0,0.03); border: 1px solid var(--border-color);
            display: flex; flex-direction: column; align-items: center; gap: 16px;
        }
        .empty-icon {
            width: 64px; height: 64px; border-radius: 50%;
            background: #F1F5F9; color: var(--text-muted);
            display: flex; align-items: center; justify-content: center;
        }
        .empty-text { font-size: 15px; font-weight: 600; color: var(--text-muted); }

        @media (max-width: 768px) {
            .nav-top { padding: 0 20px; }
            .container { padding: 0 16px; gap: 32px; }
            .notification-card { padding: 20px; }
        }
    </style>
</head>
<body>

    <div class="nav-top">
        <a class="nav-logo" href="../index.php">
            <img src="../ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
            House Edu.
        </a>
        <a href="../index.php" class="btn-back-home">
            <i data-lucide="home" style="width:16px;"></i> Início
        </a>
    </div>

    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i data-lucide="bell-ring" style="color: var(--primary); width: 28px; height: 28px;"></i>
                Avisos e Notificações
            </h1>
            <p class="page-sub">Mantenha-se atualizado sobre o estado do seu canal e mensagens do sistema</p>
        </div>

        <!-- Mensagens do Administrador -->
        <div class="section">
            <div class="section-title">
                <i data-lucide="mail"></i> Comunicações Oficiais
            </div>
            
            <?php if (empty($mensagens)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="inbox" style="width:32px; height:32px;"></i></div>
                    <p class="empty-text">A sua caixa de entrada está limpa.</p>
                </div>
            <?php else: ?>
                <?php foreach ($mensagens as $msg): ?>
                <?php 
                    $message = $msg['message'] ?? '';
                    $isSuccess = strpos($message, 'check-circle') !== false || strpos($message, 'verificado') !== false;
                    $isError = strpos($message, 'x-circle') !== false || strpos($message, 'não pôde') !== false;
                    
                    // Limpar as tags <i> injetadas pelas versões antigas
                    $message_limpa = preg_replace('/<i[^>]*><\/i>/i', '', $message);
                    
                    $cardClass = $isSuccess ? 'approved' : ($isError ? 'rejected' : '');
                ?>
                <div class="notification-card <?= $cardClass ?>">
                    <div class="notification-msg">
                        <?php if ($isSuccess): ?>
                            <i data-lucide="check-circle-2" style="color: var(--success); flex-shrink: 0; margin-top:2px;"></i>
                        <?php elseif ($isError): ?>
                            <i data-lucide="x-octagon" style="color: var(--danger); flex-shrink: 0; margin-top:2px;"></i>
                        <?php else: ?>
                            <i data-lucide="info" style="color: var(--primary); flex-shrink: 0; margin-top:2px;"></i>
                        <?php endif; ?>
                        <span><?= htmlspecialchars(trim($message_limpa)) ?></span>
                    </div>

                    <?php if (!empty($msg['link'])): ?>
                        <div style="margin-top: 10px;">
                            <a href="../<?= htmlspecialchars($msg['link']) ?>" class="btn btn-primary" style="padding: 6px 14px; font-size: 12px; border-radius: 20px; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; background: #EF4444; color: white;">
                                <i data-lucide="radio" style="width: 14px; height: 14px;"></i> Abrir Transmissão
                            </a>
                        </div>
                    <?php endif; ?>

                    <div class="notification-meta" style="margin-top: 10px;">
                        <i data-lucide="calendar" style="width: 14px;"></i> 
                        <?= date('d/m/Y \à\s H:i', strtotime($msg['created_at'])) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Status de Vídeos -->
        <div class="section">
            <div class="section-title">
                <i data-lucide="play-square"></i> Status dos Seus Vídeos
            </div>
            
            <?php if (empty($meus_videos)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i data-lucide="video-off" style="width:32px; height:32px;"></i></div>
                    <p class="empty-text">Ainda não enviou nenhum conteúdo educacional.</p>
                </div>
            <?php else: ?>
                <?php foreach ($meus_videos as $video): ?>
                <?php 
                    $status_class = '';
                    $badge_class = '';
                    $badge_text = '';
                    $icon_status = '';
                    
                    if ($video['status'] == 'approved') {
                        $status_class = 'approved';
                        $badge_class = 'badge-approved';
                        $badge_text = 'Publicado';
                        $icon_status = 'check-circle-2';
                    } elseif ($video['status'] == 'rejected') {
                        $status_class = 'rejected';
                        $badge_class = 'badge-rejected';
                        $badge_text = 'Recusado';
                        $icon_status = 'x-octagon';
                    } else {
                        $status_class = 'pending';
                        $badge_class = 'badge-pending';
                        $badge_text = 'Em Análise';
                        $icon_status = 'clock';
                    }
                ?>
                <div class="notification-card <?= $status_class ?>">
                    <div class="notification-header">
                        <span class="notification-badge <?= $badge_class ?>">
                            <i data-lucide="<?= $icon_status ?>" style="width:14px; height:14px;"></i>
                            <?= $badge_text ?>
                        </span>
                    </div>
                    
                    <div class="notification-title"><?= htmlspecialchars($video['title']) ?></div>
                    
                    <div class="notification-meta">
                        <i data-lucide="calendar" style="width: 14px;"></i> 
                        Enviado a <?= date('d/m/Y', strtotime($video['created_at'])) ?>
                    </div>
                    
                    <div class="notification-actions">
                        <?php if ($video['status'] == 'approved'): ?>
                            <a href="../post.php?id=<?= $video['id'] ?>" class="btn-link">
                                <i data-lucide="play"></i> Ver na Plataforma
                            </a>
                        <?php else: ?>
                            <div class="btn-disabled">
                                <i data-lucide="hourglass"></i> Aguardando Moderação
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>