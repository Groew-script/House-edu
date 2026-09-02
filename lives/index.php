<?php
require_once "../includes/db.php";
require_once "../includes/url_helper.php";
startSecureSession($pdo);

// AUTENTICAÇÃO OBRIGATÓRIA: Se não estiver logado, redireciona para login
if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/?redirect=" . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$role_id = $_SESSION['utilizador']['role_id'];

// Busca canal do usuário
$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$meu_canal = $stmt_c->fetch();

// Busca transmissões ao vivo ativas
$stmt_live = $pdo->query("SELECT l.*, c.name as channel_name, c.profile_image, u.name as user_name 
                          FROM lives l 
                          JOIN channels c ON l.channel_id = c.id 
                          JOIN users u ON l.user_id = u.id 
                          WHERE l.status = 'live' 
                          ORDER BY l.started_at DESC");
$lives_ativas = $stmt_live->fetchAll();

// Busca transmissões anteriores encerradas
$stmt_ended = $pdo->query("SELECT l.*, c.name as channel_name, c.profile_image 
                           FROM lives l 
                           JOIN channels c ON l.channel_id = c.id 
                           WHERE l.status = 'ended' 
                           ORDER BY l.ended_at DESC LIMIT 10");
$lives_encerradas = $stmt_ended->fetchAll();

$lan_url = getLanAccessUrl();
$qr_code_url = getQrCodeUrl($lan_url);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=4.5">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <?php include '../includes/theme_loader.php'; ?>
    <title>Transmissões ao Vivo - House Edu</title>
    <style>
        .lives-container {
            max-width: 1300px;
            margin: 100px auto 40px;
            padding: 0 24px;
        }
        .lives-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            flex-wrap: wrap;
            gap: 16px;
        }
        .live-badge-pulse {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #EF4444;
            color: white;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 800;
            text-transform: uppercase;
            animation: pulseBg 2s infinite;
        }
        @keyframes pulseBg {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.6); }
            70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        .lives-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 24px;
            margin-bottom: 48px;
        }
        .live-card {
            background: var(--color-bg-card);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: var(--shadow-soft);
            transition: 0.3s;
            cursor: pointer;
        }
        .live-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-elevated);
        }
        .live-thumb {
            position: relative;
            aspect-ratio: 16/9;
            background: #000;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .live-thumb-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            background: #EF4444;
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 800;
        }
        .live-viewers {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            display: flex;
            align-items: center;
            gap: 4px;
            backdrop-filter: blur(4px);
        }
        .live-info {
            padding: 18px;
        }
        .live-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--color-text-main);
            margin-bottom: 8px;
        }
        .channel-name {
            font-size: 13px;
            color: var(--color-text-muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .wifi-banner {
            background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
            color: white;
            border-radius: 20px;
            padding: 24px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 20px;
        }
        .wifi-banner h3 {
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 6px;
        }
        .wifi-banner p {
            font-size: 14px;
            opacity: 0.9;
        }
    </style>
</head>
<body>

    <div class="navegacao">
        <div class="logo">
            <a href="../index.php">
                <img src="../ini_elementos_icon.png" alt="Logo" class="main-logo">
                <span>House Edu.</span>
            </a>
        </div>
        <aside class="sidebar">
            <button id="themeToggle" class="btn btn-primary" style="background: transparent; border: 1px solid var(--color-bg-filter-active); color: var(--color-text-main);">
                <i data-lucide="moon"></i>
            </button>
            <a href="../index.php" class="btn btn-outline"><i data-lucide="home"></i> Início</a>
        </aside>
    </div>

    <main class="lives-container">

        <!-- Banner de Acesso Wi-Fi por IP & QR Code -->
        <div class="wifi-banner">
            <div>
                <h3>📡 Transmitir e Assistir no Wi-Fi Local</h3>
                <p>Abra o navegador do celular conectado no mesmo Wi-Fi e digite: <strong><?= htmlspecialchars($lan_url) ?></strong></p>
            </div>
            <button onclick="mostrarQrCodeModal()" class="btn" style="background: white; color: #1E3A8A; font-weight: 800; border-radius: 50px; padding: 12px 24px; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px;">
                <i data-lucide="qr-code"></i> Mostrar QR Code
            </button>
        </div>

        <div class="lives-header">
            <div>
                <h1 style="font-size: 28px; font-weight: 800; color: var(--color-text-main);">
                    🔴 Transmissões ao Vivo
                </h1>
                <p style="color: var(--color-text-muted); font-size: 14px;">Assista a aulas ao vivo com professores e interaja pelo chat em tempo real.</p>
            </div>

            <?php if ($meu_canal): ?>
                <a href="transmitir.php" class="btn btn-primary" style="background: #EF4444; border-color: #EF4444; color: white; padding: 12px 24px; border-radius: 50px; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                    <i data-lucide="radio"></i> Iniciar Transmissão Ao Vivo
                </a>
            <?php else: ?>
                <button onclick="window.location.href='../index.php?abrir_modal_canal=1'" class="btn btn-primary" style="background: var(--color-primary); color: white; border-radius: 50px; font-weight: 800; padding: 12px 24px; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="plus-circle"></i> Criar Canal para Transmitir
                </button>
            <?php endif; ?>
        </div>

        <!-- Lista de Lives Ao Vivo -->
        <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 20px; color: var(--color-text-main); display: flex; align-items: center; gap: 10px;">
            <span class="live-badge-pulse">● AO VIVO</span> Transmissões Acontecendo Agora (<?= count($lives_ativas) ?>)
        </h2>

        <?php if (count($lives_ativas) > 0): ?>
            <div class="lives-grid">
                <?php foreach ($lives_ativas as $l): ?>
                    <div class="live-card" onclick="window.location.href='assistir.php?id=<?= $l['id'] ?>'">
                        <div class="live-thumb">
                            <i data-lucide="video" style="width: 48px; height: 48px; opacity: 0.7;"></i>
                            <span class="live-thumb-badge">🔴 AO VIVO</span>
                            <span class="live-viewers"><i data-lucide="users" style="width: 12px; height: 12px;"></i> <?= (int)$l['viewer_count'] ?> assistindo</span>
                        </div>
                        <div class="live-info">
                            <h3 class="live-title"><?= htmlspecialchars($l['title']) ?></h3>
                            <div class="channel-name">
                                <i data-lucide="tv" style="width: 14px; height: 14px;"></i> <?= htmlspecialchars($l['channel_name']) ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="background: var(--color-bg-card); padding: 48px 24px; border-radius: 20px; text-align: center; margin-bottom: 48px; border: 1px dashed rgba(255,255,255,0.1);">
                <i data-lucide="video-off" style="width: 48px; height: 48px; color: var(--color-text-muted); margin-bottom: 16px;"></i>
                <h3 style="font-size: 18px; font-weight: 800; color: var(--color-text-main); margin-bottom: 6px;">Nenhuma Live acontecendo no momento</h3>
                <p style="color: var(--color-text-muted); font-size: 14px;">Seja o primeiro a iniciar uma aula ao vivo para os alunos!</p>
            </div>
        <?php endif; ?>

        <!-- Transmissões Recentes Encerradas -->
        <?php if (count($lives_encerradas) > 0): ?>
            <h2 style="font-size: 20px; font-weight: 800; margin-bottom: 20px; color: var(--color-text-main);">
                🎬 Transmissões Recentes
            </h2>
            <div class="lives-grid">
                <?php foreach ($lives_encerradas as $le): ?>
                    <div class="live-card" style="opacity: 0.8;">
                        <div class="live-thumb" style="background: #111;">
                            <i data-lucide="check-circle" style="width: 36px; height: 36px; color: #10B981;"></i>
                            <span style="position: absolute; bottom: 12px; right: 12px; background: rgba(0,0,0,0.6); padding: 2px 8px; border-radius: 4px; font-size: 11px;">Encerrada</span>
                        </div>
                        <div class="live-info">
                            <h3 class="live-title"><?= htmlspecialchars($le['title']) ?></h3>
                            <div class="channel-name"><?= htmlspecialchars($le['channel_name']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        function mostrarQrCodeModal() {
            Swal.fire({
                title: 'Escaneie para Acessar pelo Celular',
                html: `
                    <div style="text-align: center; padding: 10px;">
                        <img src="<?= $qr_code_url ?>" alt="QR Code Acesso Wi-Fi" style="width: 200px; height: 200px; border-radius: 12px; margin-bottom: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                        <p style="font-size: 14px; color: #475569; margin-bottom: 8px;">Conecte o seu celular no mesmo Wi-Fi e abra:</p>
                        <code style="font-size: 15px; background: #F1F5F9; padding: 6px 12px; border-radius: 6px; color: #1E3A8A; font-weight: 700;"><?= htmlspecialchars($lan_url) ?></code>
                    </div>
                `,
                showCloseButton: true,
                confirmButtonText: 'Fechar',
                confirmButtonColor: '#3B82F6'
            });
        }
    </script>
</body>
</html>
