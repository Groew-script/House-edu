<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Home/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

try {
    // Busca informações do usuário
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $dados_usuario = $stmt->fetch();

    if (!$dados_usuario) {
        $dados_usuario = [
            'name' => 'Utilizador',
            'email' => $_SESSION['utilizador']['Email'] ?? 'N/A',
            'phone' => 'N/A',
            'created_at' => null
        ];
    }

    // Busca o canal do usuário
    $stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
    $stmt_c->execute([$user_id]);
    $canal = $stmt_c->fetch();
} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}

$iniciais = mb_strtoupper(mb_substr($dados_usuario['name'], 0, 2));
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
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <title>Meu Perfil — House Edu</title>
    <?php include '../includes/theme_loader.php'; ?>
    <style>
        :root {
            --primary: #004AAD;
            --primary-dark: #003580;
            --primary-light: #E0E5F2;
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
            --primary-light: #60A5FA;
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

        [data-theme="dark"] .profile-hero::before {
            background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%);
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        [data-theme="dark"] .avatar {
            background: #0B1121;
            border-color: #0B1121;
        }
        
        [data-theme="dark"] .card-icon {
            background: rgba(255, 255, 255, 0.05);
        }
        
        [data-theme="dark"] .channel-card {
            background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
        }
        
        [data-theme="dark"] .btn-manage-channel {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        [data-theme="dark"] .btn-manage-channel:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        [data-theme="dark"] .btn-edit {
            background: transparent;
            color: var(--primary);
            border-color: rgba(59, 130, 246, 0.5);
        }
        [data-theme="dark"] .btn-edit:hover {
            background: rgba(59, 130, 246, 0.1);
        }
        
        [data-theme="dark"] .btn-logout {
            background: transparent;
            color: #F87171;
            border-color: rgba(239, 68, 68, 0.3);
        }
        [data-theme="dark"] .btn-logout:hover {
            background: rgba(239, 68, 68, 0.1);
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
            gap: 24px;
        }

        /* ── Profile Hero Card ── */
        .profile-hero {
            background: var(--bg-card);
            border-radius: var(--radius);
            padding: 40px;
            text-align: center;
            box-shadow: 0 8px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
            position: relative;
            overflow: hidden;
        }
        .profile-hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 120px;
            background: linear-gradient(135deg, #004AAD 0%, #0077F2 100%);
            z-index: 0;
        }

        .avatar-container {
            position: relative;
            z-index: 1;
            margin-bottom: 20px;
        }
        .avatar {
            width: 140px; height: 140px;
            border-radius: 50%;
            background: white;
            border: 6px solid white;
            color: var(--primary);
            display: flex; justify-content: center; align-items: center;
            font-size: 48px; font-weight: 800;
            margin: 0 auto;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }
        .hero-name {
            font-size: 32px; font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 6px;
            position: relative; z-index: 1;
            letter-spacing: -0.5px;
        }
        .hero-email {
            font-size: 16px; font-weight: 500;
            color: var(--text-muted);
            position: relative; z-index: 1;
        }

        /* ── Info Cards ── */
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }

        .card {
            background: var(--bg-card);
            border-radius: var(--radius);
            padding: 32px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
        }
        .card-header {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px dashed var(--border-color);
        }
        .card-icon {
            width: 40px; height: 40px;
            background: #F1F5F9; color: var(--primary);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
        }
        .card-title {
            font-size: 18px; font-weight: 800;
            color: var(--text-dark);
        }

        .info-list {
            display: flex; flex-direction: column; gap: 20px;
        }
        .info-item {
            display: flex; flex-direction: column; gap: 4px;
        }
        .info-label {
            font-size: 13px; font-weight: 700;
            color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;
        }
        .info-val {
            font-size: 16px; font-weight: 600;
            color: var(--text-dark);
        }

        /* ── Channel Card (Special) ── */
        .channel-card {
            background: linear-gradient(135deg, #004AAD 0%, #0066FF 100%);
            color: white;
            border: none;
            position: relative;
            overflow: hidden;
        }
        .channel-card::after {
            content: '';
            position: absolute; right: -20px; bottom: -20px;
            width: 150px; height: 150px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0) 70%);
            border-radius: 50%;
            pointer-events: none;
        }
        .channel-card .card-header { border-bottom-color: rgba(255,255,255,0.2); }
        .channel-card .card-icon { background: rgba(255,255,255,0.2); color: white; }
        .channel-card .card-title { color: white; }
        .channel-card .info-label { color: rgba(255,255,255,0.7); }
        .channel-card .info-val { color: white; }

        .btn-manage-channel {
            background: white; color: var(--primary);
            padding: 12px 20px; border-radius: 12px;
            font-weight: 800; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            margin-top: 24px; width: 100%;
            transition: 0.2s;
        }
        .btn-manage-channel:hover { background: #F8FAFC; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }

        /* ── Actions ── */
        .actions-area {
            display: flex; gap: 16px;
            margin-top: 8px;
        }
        .btn-action {
            flex: 1;
            padding: 16px;
            border-radius: 16px;
            font-weight: 800; font-size: 15px;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            text-decoration: none;
            transition: 0.2s;
            cursor: pointer; border: none; font-family: inherit;
        }
        .btn-edit {
            background: white; color: var(--primary);
            border: 2px solid var(--border-color);
        }
        .btn-edit:hover { border-color: var(--primary); background: #F8FAFC; }
        
        .btn-logout {
            background: #FFF1F2; color: #E11D48;
            border: 2px solid #FFE4E6;
        }
        .btn-logout:hover { background: #FFE4E6; border-color: #FECDD3; }

        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
            .nav-top { padding: 0 20px; }
            .profile-hero { padding: 30px 20px; }
            .actions-area { flex-direction: column; }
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
            <i data-lucide="home" style="width:16px;"></i> Ir para Início
        </a>
    </div>

    <div class="container">
        
        <div class="profile-hero">
            <div class="avatar-container">
                <div class="avatar"><?= $iniciais ?></div>
            </div>
            <h1 class="hero-name"><?= htmlspecialchars($dados_usuario['name']) ?></h1>
            <p class="hero-email"><?= htmlspecialchars($dados_usuario['email']) ?></p>
        </div>

        <div class="info-grid">
            <!-- Dados Pessoais -->
            <div class="card">
                <div class="card-header">
                    <div class="card-icon"><i data-lucide="user"></i></div>
                    <div class="card-title">Dados Pessoais</div>
                </div>
                <div class="info-list">
                    <div class="info-item">
                        <span class="info-label">Nome Completo</span>
                        <span class="info-val"><?= htmlspecialchars($dados_usuario['name']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Telemóvel</span>
                        <span class="info-val"><?= htmlspecialchars($dados_usuario['phone'] ?: 'Não definido') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Membro Desde</span>
                        <span class="info-val"><?= !empty($dados_usuario['created_at']) ? date('d/m/Y', strtotime($dados_usuario['created_at'])) : 'N/A' ?></span>
                    </div>
                </div>
            </div>

            <!-- Canal -->
            <?php if ($canal): ?>
            <div class="card channel-card">
                <div class="card-header">
                    <div class="card-icon"><i data-lucide="tv-2"></i></div>
                    <div class="card-title">O Meu Canal</div>
                </div>
                <div class="info-list">
                    <div class="info-item">
                        <span class="info-label">Nome do Canal</span>
                        <span class="info-val" style="font-size: 18px;"><?= htmlspecialchars($canal['name']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Descrição</span>
                        <span class="info-val" style="font-size: 14px; line-height: 1.4; opacity: 0.9;">
                            <?= htmlspecialchars($canal['description'] ?: 'Sem descrição') ?>
                        </span>
                    </div>
                </div>
                <a href="../meuCanal/" class="btn-manage-channel">
                    <i data-lucide="layout-dashboard" style="width: 18px;"></i>
                    Gerir o Meu Canal
                </a>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <div class="card-icon" style="background: #F1F5F9; color: #64748B;"><i data-lucide="tv"></i></div>
                    <div class="card-title" style="color: #64748B;">Canal de Ensino</div>
                </div>
                <div style="text-align: center; padding: 20px 0; color: #64748B;">
                    <i data-lucide="video-off" style="width:48px; height:48px; opacity:0.3; margin-bottom:12px;"></i>
                    <p style="font-size: 14px; font-weight: 500;">Ainda não possui um canal na plataforma.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="actions-area">
            <a href="editar.php" class="btn-action btn-edit">
                <i data-lucide="settings-2"></i> Editar Perfil
            </a>
            <button onclick="confirmarSair('../Logout/index.php')" class="btn-action btn-logout">
                <i data-lucide="log-out"></i> Encerrar Sessão
            </button>
        </div>

    </div>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        function confirmarSair(url) {
            Swal.fire({
                title: 'Terminar Sessão?',
                text: "Tem a certeza que deseja sair da sua conta?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#004AAD',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, sair!',
                cancelButtonText: 'Cancelar',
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
