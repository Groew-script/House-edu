<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: usuarios.php");
    exit;
}

$id = (int)$_GET['id'];
$msg = '';

// Lidar com a ação de suspender/reativar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    if (!csrf_validate($_POST['csrf_token'] ?? '')) {
        $msg = 'Erro de validação (CSRF). Tente novamente.';
    } else {
        if ($_POST['acao'] === 'toggle_status') {
            $novo_status = $_POST['novo_status'];
            if (in_array($novo_status, ['active', 'suspended'])) {
                try {
                    $stmt_upd = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role_id != 1");
                    if ($stmt_upd->execute([$novo_status, $id])) {
                        header("Location: ver_usuario.php?id=$id&sucesso=1");
                        exit;
                    }
                } catch (PDOException $e) {
                    $msg = "Erro ao atualizar status: " . $e->getMessage();
                }
            }
        }
    }
}

try {
    // Carregar dados detalhados do utilizador
    $query = "SELECT u.*, r.name as role_name 
              FROM users u 
              INNER JOIN roles r ON u.role_id = r.id 
              WHERE u.id = ? AND u.role_id != 1";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        header("Location: usuarios.php?msg=nao_encontrado");
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao buscar utilizador: " . $e->getMessage());
}

$iniciais = mb_strtoupper(mb_substr($user['name'], 0, 2));
$statusMap = [
    'active'    => ['label' => 'Ativo',    'color' => '#166534', 'bg' => '#DCFCE7', 'icon' => 'check-circle'],
    'suspended' => ['label' => 'Suspenso', 'color' => '#854D0E', 'bg' => '#FEF9C3', 'icon' => 'pause-circle'],
    'inactive'  => ['label' => 'Inativo',  'color' => '#9B1C1C', 'bg' => '#FEE2E2', 'icon' => 'x-circle'],
];
$currentStatus = $statusMap[$user['status']] ?? $statusMap['inactive'];

$is_active = $user['status'] === 'active';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="inteAdm.css">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <title>Perfil do Utilizador — House Edu</title>
    <style>
        /* ── Page header ── */
        .vu-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 36px;
            gap: 16px;
            flex-wrap: wrap;
        }
        .vu-header-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .vu-back-btn {
            width: 44px; height: 44px;
            border-radius: 12px;
            background: white;
            border: 1px solid #E2E8F0;
            display: flex; align-items: center; justify-content: center;
            color: #64748B;
            text-decoration: none;
            transition: 0.2s;
            flex-shrink: 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .vu-back-btn:hover { background: #F1F5F9; color: #1B2559; border-color: #CBD5E1; }
        .vu-page-title { font-size: 28px; font-weight: 800; color: #1B2559; margin: 0; }
        .vu-page-sub   { font-size: 14px; color: #64748B; font-weight: 500; margin-top: 2px; }

        .vu-header-actions { display: flex; gap: 12px; }
        .vu-btn-edit {
            background: white; color: #004AAD; border: 2px solid #004AAD;
            padding: 10px 20px; border-radius: 12px; font-weight: 700; cursor: pointer;
            text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-size: 14px;
            transition: 0.2s;
        }
        .vu-btn-edit:hover { background: #004AAD; color: white; }

        /* ── Profile Header Card ── */
        .vu-profile-hero {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 24px rgba(0,74,173,0.06);
            overflow: hidden;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 32px 40px;
            gap: 24px;
            flex-wrap: wrap;
        }
        .vu-hero-left {
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .vu-hero-avatar {
            width: 90px; height: 90px;
            border-radius: 50%;
            background: linear-gradient(135deg, #004AAD 0%, #0077F2 100%);
            color: white;
            display: flex; align-items: center; justify-content: center;
            font-size: 32px; font-weight: 800;
            box-shadow: 0 8px 24px rgba(0,74,173,0.25);
            flex-shrink: 0;
            border: 4px solid white;
        }
        .vu-hero-info h2 { font-size: 24px; font-weight: 800; color: #1B2559; margin-bottom: 4px; }
        .vu-hero-info p { color: #64748B; font-size: 15px; font-weight: 500; display: flex; align-items: center; gap: 6px; }

        .vu-hero-status {
            text-align: right;
            display: flex; flex-direction: column; align-items: flex-end; gap: 12px;
        }
        .vu-badge-status {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 20px; font-weight: 800; font-size: 13px;
        }
        
        .vu-btn-suspend {
            background: #FFF1F2; color: #E11D48; border: 1.5px solid #FECDD3;
            padding: 10px 18px; border-radius: 12px; font-weight: 700; cursor: pointer;
            display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-family: inherit; transition: 0.2s;
        }
        .vu-btn-suspend:hover { background: #FFE4E6; border-color: #E11D48; }

        .vu-btn-activate {
            background: #ECFDF5; color: #059669; border: 1.5px solid #A7F3D0;
            padding: 10px 18px; border-radius: 12px; font-weight: 700; cursor: pointer;
            display: inline-flex; align-items: center; gap: 8px; font-size: 13px; font-family: inherit; transition: 0.2s;
        }
        .vu-btn-activate:hover { background: #D1FAE5; border-color: #059669; }


        /* ── Grid Info ── */
        .vu-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .vu-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 20px rgba(0,74,173,0.05);
            padding: 28px;
        }
        .vu-card-title {
            font-size: 14px; font-weight: 800;
            color: #004AAD;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 24px;
            display: flex; align-items: center; gap: 8px;
            border-bottom: 1px solid #F1F5F9;
            padding-bottom: 16px;
        }
        .vu-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 0;
            border-bottom: 1px dashed #E2E8F0;
        }
        .vu-info-row:last-child { border-bottom: none; padding-bottom: 0; }
        .vu-info-key {
            color: #64748B; font-weight: 600; font-size: 14px;
            display: flex; align-items: center; gap: 8px;
        }
        .vu-info-val { font-weight: 700; color: #1B2559; font-size: 14px; text-align: right; }

        .alert-success { background: #DCFCE7; color: #166534; padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; display: flex; align-items: center; gap: 10px; border: 1px solid #BBF7D0; }
        .alert-error { background: #FEE2E2; color: #9B1C1C; padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-weight: 600; display: flex; align-items: center; gap: 10px; border: 1px solid #FECACA; }

        @media (max-width: 900px) {
            .vu-grid { grid-template-columns: 1fr; }
            .vu-profile-hero { flex-direction: column; align-items: flex-start; }
            .vu-hero-status { text-align: left; align-items: flex-start; margin-top: 10px; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main class="caixasgeral">
        <div class="vu-page-header">
            <div class="vu-header-left">
                <a href="usuarios.php" class="vu-back-btn" title="Voltar">
                    <i data-lucide="arrow-left" style="width:18px;height:18px;"></i>
                </a>
                <div>
                    <h1 class="vu-page-title">Perfil do Utilizador</h1>
                    <p class="vu-page-sub">Consulta detalhada de informações do membro</p>
                </div>
            </div>
            <div class="vu-header-actions">
                <a href="editar_usuario.php?id=<?= $user['id'] ?>" class="vu-btn-edit">
                    <i data-lucide="edit-3" style="width:16px;"></i> Editar Dados
                </a>
            </div>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert-success">
                <i data-lucide="check-circle" style="width:18px;"></i>
                Status do utilizador atualizado com sucesso!
            </div>
        <?php endif; ?>
        <?php if ($msg): ?>
            <div class="alert-error">
                <i data-lucide="alert-circle" style="width:18px;"></i>
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <!-- Hero Card -->
        <div class="vu-profile-hero">
            <div class="vu-hero-left">
                <div class="vu-hero-avatar"><?= $iniciais ?></div>
                <div class="vu-hero-info">
                    <h2><?= htmlspecialchars($user['name']) ?></h2>
                    <p><i data-lucide="mail" style="width:14px;"></i> <?= htmlspecialchars($user['email']) ?></p>
                </div>
            </div>
            
            <div class="vu-hero-status">
                <div class="vu-badge-status" style="background:<?= $currentStatus['bg'] ?>;color:<?= $currentStatus['color'] ?>">
                    <i data-lucide="<?= $currentStatus['icon'] ?>" style="width:15px;"></i>
                    <?= $currentStatus['label'] ?>
                </div>

                <form method="POST" id="formStatus" style="margin: 0;">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="acao" value="toggle_status">
                    
                    <?php if ($is_active): ?>
                        <input type="hidden" name="novo_status" value="suspended">
                        <button type="button" class="vu-btn-suspend" onclick="confirmarStatus('Suspender Utilizador', 'Esta conta não poderá fazer login até ser reativada.', 'Suspender', '#E11D48')">
                            <i data-lucide="pause-circle" style="width:16px;"></i> Suspender Acesso
                        </button>
                    <?php else: ?>
                        <input type="hidden" name="novo_status" value="active">
                        <button type="button" class="vu-btn-activate" onclick="confirmarStatus('Reativar Utilizador', 'O utilizador voltará a ter acesso total à plataforma.', 'Reativar', '#059669')">
                            <i data-lucide="play-circle" style="width:16px;"></i> Reativar Conta
                        </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="vu-grid">
            <!-- Card Esquerdo -->
            <div class="vu-card">
                <div class="vu-card-title">
                    <i data-lucide="file-text" style="width:16px;"></i> Informações de Registo
                </div>
                
                <div class="vu-info-row">
                    <span class="vu-info-key"><i data-lucide="hash" style="width:14px;"></i> ID Sistema</span>
                    <span class="vu-info-val">#<?= $user['id'] ?></span>
                </div>
                <div class="vu-info-row">
                    <span class="vu-info-key"><i data-lucide="calendar" style="width:14px;"></i> Data de Registo</span>
                    <span class="vu-info-val"><?= isset($user['created_at']) ? date('d/m/Y \à\s H:i', strtotime($user['created_at'])) : 'Desconhecida' ?></span>
                </div>
                <div class="vu-info-row">
                    <span class="vu-info-key"><i data-lucide="shield" style="width:14px;"></i> Perfil (Role)</span>
                    <span class="vu-info-val" style="color:#004AAD; background:#F4F7FE; padding: 2px 10px; border-radius: 10px;">
                        <?= htmlspecialchars(strtoupper($user['role_name'])) ?>
                    </span>
                </div>
            </div>

            <!-- Card Direito -->
            <div class="vu-card">
                <div class="vu-card-title">
                    <i data-lucide="lock" style="width:16px;"></i> Segurança e Contacto
                </div>
                
                <div class="vu-info-row">
                    <span class="vu-info-key"><i data-lucide="phone" style="width:14px;"></i> Telemóvel</span>
                    <span class="vu-info-val"><?= htmlspecialchars($user['phone'] ?: 'Não preenchido') ?></span>
                </div>
                <div class="vu-info-row">
                    <span class="vu-info-key"><i data-lucide="clock" style="width:14px;"></i> Último Acesso</span>
                    <span class="vu-info-val"><?= $user['last_access'] ? date('d/m/Y \à\s H:i', strtotime($user['last_access'])) : 'Nunca acedeu' ?></span>
                </div>
            </div>
        </div>

    </main>
    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        function confirmarStatus(titulo, texto, btnTexto, btnCor) {
            Swal.fire({
                title: titulo,
                text: texto,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: btnCor,
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, ' + btnTexto,
                cancelButtonText: 'Cancelar',
                borderRadius: '16px'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('formStatus').submit();
                }
            });
        }
    </script>
</body>
</html>
