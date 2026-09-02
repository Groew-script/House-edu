<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: usuarios.php");
    exit;
}

$id = (int)$_GET['id'];
$erro = '';

try {
    $stmt_l = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role_id != 1");
    $stmt_l->execute([$id]);
    $user = $stmt_l->fetch();

    if (!$user) {
        header("Location: usuarios.php?msg=nao_encontrado");
        exit;
    }

    $stmt_r = $pdo->query("SELECT * FROM roles WHERE id != 1 ORDER BY id ASC");
    $roles = $stmt_r->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $nome    = trim($_POST['nome']);
        $email   = trim($_POST['email']);
        $status  = $_POST['status'];
        $role_id = (int)$_POST['role_id'];

        $stmt_u = $pdo->prepare("UPDATE users SET name = ?, email = ?, status = ?, role_id = ? WHERE id = ?");
        if ($stmt_u->execute([$nome, $email, $status, $role_id, $id])) {
            header("Location: usuarios.php?msg=atualizado");
            exit;
        } else {
            $erro = "Erro ao atualizar utilizador.";
        }
    }
} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
}

$iniciais = mb_strtoupper(mb_substr($user['name'], 0, 2));
$statusMap = [
    'active'    => ['label' => 'Ativo',    'color' => '#166534', 'bg' => '#DCFCE7'],
    'suspended' => ['label' => 'Suspenso', 'color' => '#854D0E', 'bg' => '#FEF9C3'],
    'inactive'  => ['label' => 'Inativo',  'color' => '#9B1C1C', 'bg' => '#FEE2E2'],
];
$currentStatus = $statusMap[$user['status']] ?? $statusMap['inactive'];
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
    <title>Editar Utilizador — House Edu</title>
    <style>
        /* ── Page header ── */
        .eu-page-header {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 36px;
        }
        .eu-back-btn {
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
        .eu-back-btn:hover { background: #F1F5F9; color: #1B2559; border-color: #CBD5E1; }
        .eu-page-title { font-size: 28px; font-weight: 800; color: #1B2559; margin: 0; }
        .eu-page-sub   { font-size: 14px; color: #64748B; font-weight: 500; margin-top: 2px; }

        /* ── Layout ── */
        .eu-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 24px;
            align-items: start;
        }

        /* ── Profile card (left) ── */
        .eu-profile-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 20px rgba(0,74,173,0.06);
            overflow: hidden;
        }
        .eu-profile-top {
            background: linear-gradient(135deg, #004AAD 0%, #0077F2 100%);
            padding: 32px 24px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }
        .eu-avatar {
            width: 80px; height: 80px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            border: 3px solid rgba(255,255,255,0.5);
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; font-weight: 800;
            color: white;
            margin-bottom: 14px;
            letter-spacing: 1px;
        }
        .eu-profile-name {
            font-size: 18px; font-weight: 800;
            color: white; margin-bottom: 4px;
        }
        .eu-profile-email {
            font-size: 12px; color: rgba(255,255,255,0.75);
            word-break: break-all;
        }
        .eu-profile-body { padding: 20px 24px; }
        .eu-profile-row {
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #F1F5F9;
            font-size: 13px;
        }
        .eu-profile-row:last-child { border-bottom: none; }
        .eu-profile-row .key { color: #64748B; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .eu-profile-row .val { font-weight: 700; color: #1B2559; text-align: right; }
        .eu-badge {
            font-size: 11px; font-weight: 700;
            padding: 3px 10px; border-radius: 20px;
        }

        /* ── Form card (right) ── */
        .eu-form-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 20px rgba(0,74,173,0.06);
            overflow: hidden;
        }
        .eu-form-section {
            padding: 24px 28px;
            border-bottom: 1px solid #F1F5F9;
        }
        .eu-form-section:last-child { border-bottom: none; }
        .eu-section-title {
            font-size: 13px; font-weight: 800;
            color: #004AAD;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }
        .eu-field { margin-bottom: 18px; }
        .eu-field:last-child { margin-bottom: 0; }
        .eu-label {
            display: block;
            font-size: 13px; font-weight: 700;
            color: #1B2559;
            margin-bottom: 8px;
        }
        .eu-label span {
            color: #EF4444; margin-left: 3px;
        }
        .eu-input, .eu-select {
            width: 100%;
            padding: 13px 16px;
            border: 2px solid #E0E5F2;
            border-radius: 12px;
            background: #F8FAFC;
            font-family: inherit;
            font-size: 14px;
            color: #1B2559;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .eu-input:focus, .eu-select:focus {
            border-color: #004AAD;
            background: white;
            box-shadow: 0 0 0 4px rgba(0,74,173,0.08);
        }
        .eu-input-icon {
            position: relative;
        }
        .eu-input-icon .eu-input { padding-left: 44px; }
        .eu-input-icon .icon {
            position: absolute;
            left: 14px; top: 50%;
            transform: translateY(-50%);
            color: #A3AED0;
            width: 18px; height: 18px;
            pointer-events: none;
        }

        /* Status options styled */
        .eu-status-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }
        .eu-status-opt {
            position: relative;
        }
        .eu-status-opt input[type="radio"] {
            position: absolute; opacity: 0; width: 0; height: 0;
        }
        .eu-status-opt label {
            display: flex; flex-direction: column; align-items: center;
            gap: 6px; padding: 14px 8px;
            border: 2px solid #E2E8F0;
            border-radius: 12px;
            cursor: pointer;
            font-size: 12px; font-weight: 700;
            color: #64748B;
            transition: 0.2s;
            text-align: center;
        }
        .eu-status-opt input:checked + label {
            border-color: #004AAD;
            background: #EFF6FF;
            color: #004AAD;
        }
        .eu-status-opt.danger input:checked + label {
            border-color: #E11D48; background: #FFF1F2; color: #E11D48;
        }
        .eu-status-opt.warn input:checked + label {
            border-color: #D97706; background: #FFFBEB; color: #D97706;
        }
        .eu-status-icon { font-size: 20px; }

        /* Actions */
        .eu-actions {
            padding: 24px 28px;
            background: #F8FAFC;
            display: flex;
            gap: 12px;
            border-top: 1px solid #E2E8F0;
        }
        .eu-btn-save {
            flex: 1;
            background: linear-gradient(135deg, #004AAD 0%, #0066FF 100%);
            color: white;
            border: none;
            padding: 14px 24px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 15px;
            font-family: inherit;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            transition: 0.2s;
            box-shadow: 0 4px 16px rgba(0,74,173,0.25);
        }
        .eu-btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(0,74,173,0.35); }
        .eu-btn-cancel {
            background: white;
            color: #64748B;
            border: 2px solid #E2E8F0;
            padding: 14px 20px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 14px;
            font-family: inherit;
            cursor: pointer;
            text-decoration: none;
            display: flex; align-items: center; gap: 8px;
            transition: 0.2s;
        }
        .eu-btn-cancel:hover { background: #F1F5F9; border-color: #CBD5E1; color: #1B2559; }

        .eu-error {
            background: #FEE2E2; border: 1px solid #FECACA;
            color: #9B1C1C; padding: 14px 18px;
            border-radius: 12px; margin-bottom: 20px;
            font-weight: 600; font-size: 14px;
            display: flex; align-items: center; gap: 10px;
        }

        @media (max-width: 900px) {
            .eu-layout { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main class="caixasgeral">

        <!-- Page Header -->
        <div class="eu-page-header">
            <a href="usuarios.php" class="eu-back-btn" title="Voltar">
                <i data-lucide="arrow-left" style="width:18px;height:18px;"></i>
            </a>
            <div>
                <h1 class="eu-page-title">Editar Utilizador</h1>
                <p class="eu-page-sub">Altere os dados, estado e permissões do utilizador</p>
            </div>
        </div>

        <?php if ($erro): ?>
            <div class="eu-error">
                <i data-lucide="alert-circle" style="width:18px;height:18px;flex-shrink:0;"></i>
                <?= $erro ?>
            </div>
        <?php endif; ?>

        <div class="eu-layout">

            <!-- Left: Profile Card -->
            <div class="eu-profile-card">
                <div class="eu-profile-top">
                    <div class="eu-avatar"><?= $iniciais ?></div>
                    <div class="eu-profile-name"><?= htmlspecialchars($user['name']) ?></div>
                    <div class="eu-profile-email"><?= htmlspecialchars($user['email']) ?></div>
                </div>
                <div class="eu-profile-body">
                    <div class="eu-profile-row">
                        <span class="key"><i data-lucide="hash" style="width:14px;height:14px;"></i> ID</span>
                        <span class="val">#<?= $user['id'] ?></span>
                    </div>
                    <div class="eu-profile-row">
                        <span class="key"><i data-lucide="shield" style="width:14px;height:14px;"></i> Estado</span>
                        <span class="eu-badge" style="background:<?= $currentStatus['bg'] ?>;color:<?= $currentStatus['color'] ?>">
                            <?= $currentStatus['label'] ?>
                        </span>
                    </div>
                    <div class="eu-profile-row">
                        <span class="key"><i data-lucide="calendar" style="width:14px;height:14px;"></i> Registo</span>
                        <span class="val"><?= isset($user['created_at']) ? date('d/m/Y', strtotime($user['created_at'])) : 'N/A' ?></span>
                    </div>
                    <div class="eu-profile-row">
                        <span class="key"><i data-lucide="key-round" style="width:14px;height:14px;"></i> Role ID</span>
                        <span class="val"><?= $user['role_id'] ?></span>
                    </div>
                </div>
            </div>

            <!-- Right: Form Card -->
            <div class="eu-form-card">
                <form method="POST" id="formEditar">

                    <!-- Dados Pessoais -->
                    <div class="eu-form-section">
                        <div class="eu-section-title">
                            <i data-lucide="user" style="width:15px;height:15px;"></i>
                            Dados Pessoais
                        </div>
                        <div class="eu-field">
                            <label class="eu-label">Nome Completo <span>*</span></label>
                            <div class="eu-input-icon">
                                <i data-lucide="user-round" class="icon"></i>
                                <input type="text" name="nome" class="eu-input"
                                       value="<?= htmlspecialchars($user['name']) ?>"
                                       placeholder="Nome completo do utilizador" required>
                            </div>
                        </div>
                        <div class="eu-field">
                            <label class="eu-label">Endereço de Email <span>*</span></label>
                            <div class="eu-input-icon">
                                <i data-lucide="mail" class="icon"></i>
                                <input type="email" name="email" class="eu-input"
                                       value="<?= htmlspecialchars($user['email']) ?>"
                                       placeholder="email@exemplo.com" required>
                            </div>
                        </div>
                    </div>

                    <!-- Estado da Conta -->
                    <div class="eu-form-section">
                        <div class="eu-section-title">
                            <i data-lucide="activity" style="width:15px;height:15px;"></i>
                            Estado da Conta
                        </div>
                        <div class="eu-status-grid">
                            <div class="eu-status-opt">
                                <input type="radio" name="status" id="st_active" value="active"
                                       <?= $user['status'] === 'active' ? 'checked' : '' ?>>
                                <label for="st_active">
                                    <span class="eu-status-icon">✅</span>
                                    Ativo
                                </label>
                            </div>
                            <div class="eu-status-opt warn">
                                <input type="radio" name="status" id="st_suspended" value="suspended"
                                       <?= $user['status'] === 'suspended' ? 'checked' : '' ?>>
                                <label for="st_suspended">
                                    <span class="eu-status-icon">⏸️</span>
                                    Suspenso
                                </label>
                            </div>
                            <div class="eu-status-opt danger">
                                <input type="radio" name="status" id="st_inactive" value="inactive"
                                       <?= $user['status'] === 'inactive' ? 'checked' : '' ?>>
                                <label for="st_inactive">
                                    <span class="eu-status-icon">🚫</span>
                                    Inativo
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Nível de Acesso -->
                    <div class="eu-form-section">
                        <div class="eu-section-title">
                            <i data-lucide="key-round" style="width:15px;height:15px;"></i>
                            Nível de Acesso
                        </div>
                        <div class="eu-field">
                            <label class="eu-label">Perfil / Role</label>
                            <select name="role_id" class="eu-select">
                                <?php foreach ($roles as $r): ?>
                                    <option value="<?= $r['id'] ?>" <?= $user['role_id'] == $r['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($r['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="eu-actions">
                        <a href="usuarios.php" class="eu-btn-cancel">
                            <i data-lucide="x" style="width:16px;height:16px;"></i>
                            Cancelar
                        </a>
                        <button type="submit" class="eu-btn-save">
                            <i data-lucide="save" style="width:17px;height:17px;"></i>
                            Guardar Alterações
                        </button>
                    </div>

                </form>
            </div>

        </div>
    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        function confirmarSair(url) {
            Swal.fire({
                title: 'Encerrar Sessão?',
                text: 'Deseja realmente sair do painel administrativo?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#004AAD',
                cancelButtonColor: '#ef4444',
                confirmButtonText: 'Sim, sair!',
                cancelButtonText: 'Não, cancelar',
                borderRadius: '20px'
            }).then(r => { if (r.isConfirmed) window.location.href = url; });
        }
    </script>
</body>
</html>
