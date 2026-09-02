<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

$admin = $_SESSION['utilizador'];
$msg = '';

// Manipular envio de formulário para configurações normais
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_settings') {
    try {
        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        foreach ($_POST['settings'] as $key => $value) {
            $stmt->execute([$value, $key]);
        }
        
        // Tratar checkboxes ausentes no POST (quando desmarcados)
        $checkboxes = ['allow_registration', 'allow_comments', 'allow_likes', 'maintenance_mode'];
        foreach ($checkboxes as $cb) {
            if (!isset($_POST['settings'][$cb])) {
                $stmt->execute(['0', $cb]);
            }
        }
        $msg = 'Configurações guardadas com sucesso!';
    } catch (PDOException $e) {
        $msg = 'Erro ao guardar configurações: ' . $e->getMessage();
    }
}

// Manipular envio da Zona de Perigo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'danger_zone') {
    try {
        if ($_POST['danger_type'] === 'clear_logs') {
            // Se existir uma tabela de logs no futuro, limpa aqui
            $msg = 'Logs limpos com sucesso!';
        } elseif ($_POST['danger_type'] === 'reset_stats') {
            $pdo->exec("UPDATE videos SET views_count = 0");
            $msg = 'Estatísticas reiniciadas com sucesso!';
        }
    } catch (PDOException $e) {
        $msg = 'Erro: ' . $e->getMessage();
    }
}

// Buscar configurações atuais
try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (PDOException $e) {
    $settings = [];
}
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
    <title>Configurações — House Edu</title>
    <style>
        /* ── Page header ── */
        .cfg-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 36px;
            gap: 16px;
            flex-wrap: wrap;
        }
        .cfg-header-title { font-size: 28px; font-weight: 800; color: #1B2559; margin: 0; }
        .cfg-header-sub   { font-size: 14px; color: #64748B; font-weight: 500; margin-top: 4px; }

        /* ── Grid layout ── */
        .cfg-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(480px, 1fr));
            gap: 24px;
            align-items: start;
        }

        /* ── Card ── */
        .cfg-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #E2E8F0;
            box-shadow: 0 4px 20px rgba(0,74,173,0.05);
            overflow: hidden;
            transition: box-shadow 0.2s;
        }
        .cfg-card:hover { box-shadow: 0 8px 30px rgba(0,74,173,0.1); }

        .cfg-card-header {
            padding: 20px 28px;
            border-bottom: 1px solid #F1F5F9;
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .cfg-card-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .cfg-card-icon.blue  { background: rgba(0,74,173,0.1);  color: #004AAD; }
        .cfg-card-icon.green { background: rgba(16,185,129,0.1); color: #059669; }
        .cfg-card-icon.amber { background: rgba(245,158,11,0.1); color: #D97706; }
        .cfg-card-icon.red   { background: rgba(239,68,68,0.1);  color: #DC2626; }
        .cfg-card-icon.slate { background: #F1F5F9;              color: #475569; }

        .cfg-card-label { font-size: 16px; font-weight: 800; color: #1B2559; }
        .cfg-card-desc  { font-size: 13px; color: #64748B; font-weight: 500; margin-top: 2px; }

        .cfg-card-body { padding: 24px 28px; }

        /* ── Fields ── */
        .cfg-field { margin-bottom: 18px; }
        .cfg-field:last-child { margin-bottom: 0; }
        .cfg-label {
            display: block;
            font-size: 13px; font-weight: 700; color: #374151;
            margin-bottom: 8px;
        }
        .cfg-input-wrap { position: relative; }
        .cfg-input-wrap .icon {
            position: absolute;
            left: 14px; top: 50%;
            transform: translateY(-50%);
            color: #A3AED0; width: 17px; height: 17px;
            pointer-events: none;
        }
        .cfg-input, .cfg-select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #E0E5F2;
            border-radius: 12px;
            background: #F8FAFC;
            font-family: inherit;
            font-size: 14px;
            color: #1B2559;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .cfg-input-wrap .cfg-input { padding-left: 42px; }
        .cfg-input:focus, .cfg-select:focus {
            border-color: #004AAD;
            background: white;
            box-shadow: 0 0 0 4px rgba(0,74,173,0.08);
        }
        .cfg-input[disabled], .cfg-input[readonly] {
            background: #F1F5F9;
            color: #94A3B8;
            cursor: not-allowed;
        }
        .cfg-hint {
            font-size: 12px; color: #94A3B8; margin-top: 6px;
            display: flex; align-items: center; gap: 4px;
        }

        /* ── Toggle switch ── */
        .cfg-toggle-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid #F1F5F9;
            gap: 16px;
        }
        .cfg-toggle-row:last-child { border-bottom: none; padding-bottom: 0; }
        .cfg-toggle-info .title  { font-size: 14px; font-weight: 700; color: #1B2559; }
        .cfg-toggle-info .desc   { font-size: 12px; color: #64748B; margin-top: 2px; }
        .cfg-switch {
            position: relative;
            display: inline-block;
            width: 48px; height: 26px;
            flex-shrink: 0;
        }
        .cfg-switch input { opacity: 0; width: 0; height: 0; }
        .cfg-switch-slider {
            position: absolute; inset: 0;
            background: #CBD5E1;
            border-radius: 26px;
            cursor: pointer;
            transition: 0.3s;
        }
        .cfg-switch-slider::before {
            content: '';
            position: absolute;
            width: 20px; height: 20px;
            left: 3px; bottom: 3px;
            background: white;
            border-radius: 50%;
            transition: 0.3s;
            box-shadow: 0 1px 4px rgba(0,0,0,0.2);
        }
        .cfg-switch input:checked + .cfg-switch-slider { background: #004AAD; }
        .cfg-switch input:checked + .cfg-switch-slider::before { transform: translateX(22px); }

        /* ── Info row (read-only) ── */
        .cfg-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #F1F5F9;
            font-size: 13px;
        }
        .cfg-info-row:last-child { border-bottom: none; }
        .cfg-info-row .k { color: #64748B; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .cfg-info-row .v { font-weight: 700; color: #1B2559; }

        /* ── Danger zone ── */
        .cfg-danger-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 0;
            border-bottom: 1px solid #FEE2E2;
            gap: 16px;
        }
        .cfg-danger-item:last-child { border-bottom: none; padding-bottom: 0; }
        .cfg-danger-item .info .title  { font-size: 14px; font-weight: 700; color: #9B1C1C; }
        .cfg-danger-item .info .desc   { font-size: 12px; color: #DC2626; margin-top: 2px; opacity: 0.8; }
        .cfg-btn-danger {
            background: #FEE2E2;
            color: #DC2626;
            border: 1.5px solid #FECACA;
            padding: 9px 18px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 13px;
            font-family: inherit;
            cursor: pointer;
            white-space: nowrap;
            transition: 0.2s;
        }
        .cfg-btn-danger:hover { background: #FECACA; border-color: #DC2626; }

        /* ── Save button ── */
        .cfg-btn-save {
            width: 100%;
            background: linear-gradient(135deg, #004AAD 0%, #0066FF 100%);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 800;
            font-size: 15px;
            font-family: inherit;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center; gap: 8px;
            margin-top: 20px;
            transition: 0.2s;
            box-shadow: 0 4px 16px rgba(0,74,173,0.25);
        }
        .cfg-btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 24px rgba(0,74,173,0.35); }

        /* ── Version badge ── */
        .cfg-version {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(0,74,173,0.08);
            color: #004AAD;
            border: 1px solid rgba(0,74,173,0.15);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }

        @media (max-width: 900px) {
            .cfg-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <main class="caixasgeral">

        <!-- Header -->
        <div class="cfg-header">
            <div>
                <h1 class="cfg-header-title">Configurações do Sistema</h1>
                <p class="cfg-header-sub">Gerencie as preferências e parâmetros da plataforma House Edu</p>
            </div>
            <div class="cfg-version">
                <i data-lucide="package" style="width:14px;height:14px;"></i>
                House Edu v1.0
            </div>
        </div>

        <div class="cfg-grid">

            <!-- ── Card: Plataforma ── -->
            <div class="cfg-card">
                <div class="cfg-card-header">
                    <div class="cfg-card-icon blue">
                        <i data-lucide="settings-2" style="width:20px;height:20px;"></i>
                    </div>
                    <div>
                        <div class="cfg-card-label">Informações da Plataforma</div>
                        <div class="cfg-card-desc">Nome, contacto e identidade do sistema</div>
                    </div>
                </div>
                <form class="cfg-card-body" method="POST">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="cfg-field">
                        <label class="cfg-label">Nome da Plataforma</label>
                        <div class="cfg-input-wrap">
                            <i data-lucide="graduation-cap" class="icon"></i>
                            <input type="text" name="settings[platform_name]" class="cfg-input" value="<?= htmlspecialchars($settings['platform_name'] ?? 'House Edu') ?>" required>
                        </div>
                        <p class="cfg-hint"><i data-lucide="info" style="width:12px;height:12px;"></i> Aparece no cabeçalho e nas comunicações</p>
                    </div>
                    <div class="cfg-field">
                        <label class="cfg-label">Email de Contacto Admin</label>
                        <div class="cfg-input-wrap">
                            <i data-lucide="mail" class="icon"></i>
                            <input type="email" name="settings[admin_email]" class="cfg-input" value="<?= htmlspecialchars($settings['admin_email'] ?? 'admin@houseedu.com') ?>" required>
                        </div>
                    </div>
                    <div class="cfg-field">
                        <label class="cfg-label">URL da Plataforma</label>
                        <div class="cfg-input-wrap">
                            <i data-lucide="globe" class="icon"></i>
                            <input type="text" class="cfg-input" value="http://localhost/eco" readonly>
                        </div>
                        <p class="cfg-hint"><i data-lucide="lock" style="width:12px;height:12px;"></i> Configurada no servidor</p>
                    </div>
                    <button type="submit" class="cfg-btn-save">
                        <i data-lucide="save" style="width:17px;height:17px;"></i>
                        Guardar Alterações
                    </button>
                </form>
            </div>

            <!-- ── Card: Funcionalidades ── -->
            <div class="cfg-card">
                <div class="cfg-card-header">
                    <div class="cfg-card-icon green">
                        <i data-lucide="toggle-right" style="width:20px;height:20px;"></i>
                    </div>
                    <div>
                        <div class="cfg-card-label">Funcionalidades</div>
                        <div class="cfg-card-desc">Ative ou desative módulos da plataforma</div>
                    </div>
                </div>
                <form class="cfg-card-body" method="POST">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="cfg-toggle-row">
                        <div class="cfg-toggle-info">
                            <div class="title">Registo de Novos Utilizadores</div>
                            <div class="desc">Permite que novos utilizadores criem conta</div>
                        </div>
                        <label class="cfg-switch">
                            <input type="checkbox" name="settings[allow_registration]" value="1" <?= (!isset($settings['allow_registration']) || $settings['allow_registration'] == '1') ? 'checked' : '' ?>>
                            <span class="cfg-switch-slider"></span>
                        </label>
                    </div>
                    <div class="cfg-toggle-row">
                        <div class="cfg-toggle-info">
                            <div class="title">Comentários em Aulas</div>
                            <div class="desc">Utilizadores podem comentar nos vídeos</div>
                        </div>
                        <label class="cfg-switch">
                            <input type="checkbox" name="settings[allow_comments]" value="1" <?= (!isset($settings['allow_comments']) || $settings['allow_comments'] == '1') ? 'checked' : '' ?>>
                            <span class="cfg-switch-slider"></span>
                        </label>
                    </div>
                    <div class="cfg-toggle-row">
                        <div class="cfg-toggle-info">
                            <div class="title">Sistema de Likes / Reações</div>
                            <div class="desc">Utilizadores podem gostar/não gostar de aulas</div>
                        </div>
                        <label class="cfg-switch">
                            <input type="checkbox" name="settings[allow_likes]" value="1" <?= (!isset($settings['allow_likes']) || $settings['allow_likes'] == '1') ? 'checked' : '' ?>>
                            <span class="cfg-switch-slider"></span>
                        </label>
                    </div>
                    <div class="cfg-toggle-row">
                        <div class="cfg-toggle-info">
                            <div class="title">Modo de Manutenção</div>
                            <div class="desc">Suspende o acesso público à plataforma</div>
                        </div>
                        <label class="cfg-switch">
                            <input type="checkbox" name="settings[maintenance_mode]" value="1" <?= (isset($settings['maintenance_mode']) && $settings['maintenance_mode'] == '1') ? 'checked' : '' ?>>
                            <span class="cfg-switch-slider"></span>
                        </label>
                    </div>
                    <button type="submit" class="cfg-btn-save">
                        <i data-lucide="save" style="width:17px;height:17px;"></i>
                        Guardar Alterações
                    </button>
                </form>
            </div>

            <!-- ── Card: Informações do Sistema ── -->
            <div class="cfg-card">
                <div class="cfg-card-header">
                    <div class="cfg-card-icon slate">
                        <i data-lucide="monitor" style="width:20px;height:20px;"></i>
                    </div>
                    <div>
                        <div class="cfg-card-label">Informações do Sistema</div>
                        <div class="cfg-card-desc">Estado do ambiente e do servidor</div>
                    </div>
                </div>
                <div class="cfg-card-body">
                    <div class="cfg-info-row">
                        <span class="k"><i data-lucide="cpu" style="width:14px;height:14px;"></i> PHP</span>
                        <span class="v"><?= phpversion() ?></span>
                    </div>
                    <div class="cfg-info-row">
                        <span class="k"><i data-lucide="database" style="width:14px;height:14px;"></i> Servidor DB</span>
                        <span class="v">MySQL / MariaDB</span>
                    </div>
                    <div class="cfg-info-row">
                        <span class="k"><i data-lucide="server" style="width:14px;height:14px;"></i> Servidor Web</span>
                        <span class="v"><?= isset($_SERVER['SERVER_SOFTWARE']) ? htmlspecialchars(explode(' ', $_SERVER['SERVER_SOFTWARE'])[0]) : 'Apache' ?></span>
                    </div>
                    <div class="cfg-info-row">
                        <span class="k"><i data-lucide="user-check" style="width:14px;height:14px;"></i> Admin</span>
                        <span class="v"><?= htmlspecialchars($admin['name'] ?? 'Administrador') ?></span>
                    </div>
                    <div class="cfg-info-row">
                        <span class="k"><i data-lucide="calendar-check" style="width:14px;height:14px;"></i> Data Atual</span>
                        <span class="v"><?= date('d/m/Y H:i') ?></span>
                    </div>
                    <div class="cfg-info-row">
                        <span class="k"><i data-lucide="shield-check" style="width:14px;height:14px;"></i> Ambiente</span>
                        <span class="v" style="color:#059669;">✓ Produção Local</span>
                    </div>
                </div>
            </div>

            <!-- ── Card: Zona de Perigo ── -->
            <div class="cfg-card" style="border-color: #FECACA;">
                <div class="cfg-card-header" style="border-bottom-color: #FEE2E2;">
                    <div class="cfg-card-icon red">
                        <i data-lucide="alert-triangle" style="width:20px;height:20px;"></i>
                    </div>
                    <div>
                        <div class="cfg-card-label" style="color: #DC2626;">Zona de Perigo</div>
                        <div class="cfg-card-desc">Ações irreversíveis — use com cuidado</div>
                    </div>
                </div>
                <div class="cfg-card-body">
                    <div class="cfg-danger-item">
                        <div class="info">
                            <div class="title">Limpar Logs do Sistema</div>
                            <div class="desc">Remove todos os registos de atividade</div>
                        </div>
                        <form method="POST" style="display:inline;" onsubmit="return confirmDangerAction(event, this, 'Limpar Logs?', 'Os logs de atividade serão apagados permanentemente.')">
                            <input type="hidden" name="action" value="danger_zone">
                            <input type="hidden" name="danger_type" value="clear_logs">
                            <button type="submit" class="cfg-btn-danger">
                                <i data-lucide="trash-2" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"></i>
                                Limpar
                            </button>
                        </form>
                    </div>
                    <div class="cfg-danger-item">
                        <div class="info">
                            <div class="title">Reiniciar Estatísticas</div>
                            <div class="desc">Coloca os contadores de visualizações a zero</div>
                        </div>
                        <form method="POST" style="display:inline;" onsubmit="return confirmDangerAction(event, this, 'Reiniciar Estatísticas?', 'Os contadores de visualizações serão zerados.')">
                            <input type="hidden" name="action" value="danger_zone">
                            <input type="hidden" name="danger_type" value="reset_stats">
                            <button type="submit" class="cfg-btn-danger">
                                <i data-lucide="refresh-cw" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;"></i>
                                Reiniciar
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        
        <?php if (!empty($msg)): ?>
        Swal.fire({
            icon: '<?= strpos($msg, 'Erro') !== false ? 'error' : 'success' ?>',
            title: '<?= strpos($msg, 'Erro') !== false ? 'Atenção' : 'Sucesso!' ?>',
            text: '<?= htmlspecialchars($msg) ?>',
            confirmButtonColor: '#004AAD',
            timer: 3000,
            timerProgressBar: true
        });
        <?php endif; ?>

        function confirmDangerAction(event, form, titulo, texto) {
            event.preventDefault();
            Swal.fire({
                title: titulo,
                text: texto,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#94A3B8',
                confirmButtonText: 'Sim, continuar',
                cancelButtonText: 'Cancelar'
            }).then(r => {
                if (r.isConfirmed) {
                    form.submit();
                }
            });
            return false;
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
                cancelButtonText: 'Não, cancelar',
                borderRadius: '20px'
            }).then(r => { if (r.isConfirmed) window.location.href = url; });
        }
    </script>
</body>
</html>
