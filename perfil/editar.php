<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$mensagem = '';
$tipo_msg = '';

try {
    // Busca dados do usuário
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$user_id]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        die("Usuário não encontrado.");
    }

    // Processa formulário
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_validate($_POST['csrf_token'] ?? '')) {
            $mensagem = 'Erro de segurança. Tente novamente.';
            $tipo_msg = 'erro';
        } else {
            $acao = $_POST['acao'] ?? '';

            if ($acao === 'atualizar_dados') {
                $nome  = trim($_POST['nome']  ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');

                if (empty($nome) || empty($email)) {
                    $mensagem = 'Nome e email são obrigatórios!';
                    $tipo_msg = 'erro';
                } else {
                    // Verifica se email já existe (para outro usuário)
                    $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                    $stmt_check->execute([$email, $user_id]);

                    if ($stmt_check->fetch()) {
                        $mensagem = 'Este email já está em uso!';
                        $tipo_msg = 'erro';
                    } else {
                        $stmt_update = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                        if ($stmt_update->execute([$nome, $email, $phone, $user_id])) {
                            $_SESSION['utilizador']['Nome']  = $nome;
                            $_SESSION['utilizador']['Email'] = $email;
                            $usuario['name']  = $nome;
                            $usuario['email'] = $email;
                            $usuario['phone'] = $phone;
                            $mensagem = 'Dados atualizados com sucesso!';
                            $tipo_msg = 'sucesso';
                        } else {
                            $mensagem = 'Erro ao atualizar dados. Tente novamente.';
                            $tipo_msg = 'erro';
                        }
                    }
                }

            } elseif ($acao === 'alterar_senha') {
                $senha_atual    = $_POST['senha_atual']    ?? '';
                $senha_nova     = $_POST['senha_nova']     ?? '';
                $confirmar_senha = $_POST['confirmar_senha'] ?? '';

                // Verifica senha atual
                if (!password_verify($senha_atual, $usuario['password'])) {
                    $mensagem = 'Senha atual incorreta!';
                    $tipo_msg = 'erro';
                } elseif (empty($senha_nova) || strlen($senha_nova) < 6) {
                    $mensagem = 'A nova senha deve ter no mínimo 6 caracteres!';
                    $tipo_msg = 'erro';
                } elseif ($senha_nova !== $confirmar_senha) {
                    $mensagem = 'As senhas não coincidem!';
                    $tipo_msg = 'erro';
                } else {
                    $hash = password_hash($senha_nova, PASSWORD_DEFAULT);
                    $stmt_senha = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    if ($stmt_senha->execute([$hash, $user_id])) {
                        $mensagem = 'Senha alterada com sucesso!';
                        $tipo_msg = 'sucesso';
                    } else {
                        $mensagem = 'Erro ao alterar senha. Tente novamente.';
                        $tipo_msg = 'erro';
                    }
                }
            }
        }
    }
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
    <title>Editar Perfil — House Edu</title>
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
        
        [data-theme="dark"] input {
            background: #0B1121 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
            color: #F1F5F9 !important;
        }
        [data-theme="dark"] input:focus {
            border-color: #3B82F6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2) !important;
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

        .page-header {
            margin-bottom: 8px;
        }
        .page-title {
            font-size: 32px; font-weight: 800; color: var(--text-dark);
            letter-spacing: -0.5px; margin-bottom: 4px;
        }
        .page-sub {
            color: var(--text-muted); font-size: 15px; font-weight: 500;
        }

        /* ── Alerts ── */
        .alert {
            padding: 16px 20px;
            border-radius: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            font-size: 14px;
            animation: slideIn 0.3s ease-out forwards;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .alert.sucesso {
            background: #DCFCE7; border: 1px solid #BBF7D0; color: #166534;
        }
        .alert.erro {
            background: #FEE2E2; border: 1px solid #FECACA; color: #991B1B;
        }
        .alert button {
            background: none; border: none; color: inherit; cursor: pointer;
            opacity: 0.6; transition: 0.2s;
        }
        .alert button:hover { opacity: 1; }

        /* ── Cards ── */
        .card {
            background: var(--bg-card);
            border-radius: var(--radius);
            padding: 36px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.03);
            border: 1px solid var(--border-color);
        }
        .card-header {
            display: flex; align-items: center; gap: 12px;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 1px dashed var(--border-color);
        }
        .card-icon {
            width: 44px; height: 44px;
            background: #F1F5F9; color: var(--primary);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
        }
        .card-title {
            font-size: 18px; font-weight: 800; color: var(--text-dark);
        }

        /* ── Form Elements ── */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group.full-width { grid-column: 1 / -1; }
        
        .form-label {
            display: block; font-weight: 700; font-size: 13px; color: var(--text-dark);
            margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .form-label span { color: #EF4444; margin-left: 4px; }
        
        .input-wrap {
            position: relative;
        }
        .input-wrap .icon {
            position: absolute;
            left: 16px; top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }
        .form-input {
            width: 100%;
            padding: 14px 16px 14px 46px;
            border: 2px solid var(--border-color);
            border-radius: 14px;
            background: var(--bg-main);
            font-family: inherit; font-size: 15px; color: var(--text-dark); font-weight: 500;
            transition: all 0.2s;
            outline: none;
        }
        .form-input:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(0,74,173,0.08);
        }
        .form-input:focus + .icon { color: var(--primary); }
        
        .help-text {
            font-size: 12px; color: var(--text-muted); margin-top: 6px; font-weight: 500;
            display: flex; align-items: center; gap: 4px;
        }

        .btn-submit {
            background: linear-gradient(135deg, var(--primary) 0%, #0066FF 100%);
            color: white;
            border: none;
            padding: 16px 28px;
            border-radius: 14px;
            font-weight: 800; font-size: 15px; font-family: inherit;
            cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            transition: 0.2s;
            box-shadow: 0 4px 16px rgba(0,74,173,0.25);
            margin-top: 12px;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,74,173,0.35);
        }

        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .nav-top { padding: 0 20px; }
            .container { padding: 0 16px; }
            .card { padding: 24px; }
            .btn-submit { width: 100%; }
        }
    </style>
</head>
<body>

    <div class="nav-top">
        <a class="nav-logo" href="../index.php">
            <img src="../ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
            House Edu.
        </a>
        <a href="index.php" class="btn-back-home">
            <i data-lucide="arrow-left" style="width:16px;"></i> Meu Perfil
        </a>
    </div>

    <div class="container">
        
        <div class="page-header">
            <h1 class="page-title">Configurações de Perfil</h1>
            <p class="page-sub">Atualize os seus dados pessoais e preferências de segurança</p>
        </div>

        <?php if (!empty($mensagem)): ?>
            <div class="alert <?= $tipo_msg ?>">
                <div style="display:flex; align-items:center; gap:10px;">
                    <i data-lucide="<?= $tipo_msg == 'sucesso' ? 'check-circle' : 'alert-circle' ?>" style="width:20px;"></i>
                    <?= htmlspecialchars($mensagem) ?>
                </div>
                <button onclick="this.parentElement.remove()"><i data-lucide="x" style="width:18px;"></i></button>
            </div>
        <?php endif; ?>

        <!-- ── Dados Pessoais ── -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon"><i data-lucide="user"></i></div>
                <div class="card-title">Informações Pessoais</div>
            </div>
            
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="atualizar_dados">

                <div class="form-grid">
                    <div class="form-group full-width">
                        <label class="form-label">Nome Completo <span>*</span></label>
                        <div class="input-wrap">
                            <input type="text" name="nome" class="form-input" value="<?= htmlspecialchars($usuario['name'] ?? '') ?>" required>
                            <i data-lucide="user-round" class="icon" style="width:18px;"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Endereço de Email <span>*</span></label>
                        <div class="input-wrap">
                            <input type="email" name="email" class="form-input" value="<?= htmlspecialchars($usuario['email'] ?? '') ?>" required>
                            <i data-lucide="mail" class="icon" style="width:18px;"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Telemóvel / Contacto</label>
                        <div class="input-wrap">
                            <input type="text" name="phone" class="form-input" value="<?= htmlspecialchars($usuario['phone'] ?? '') ?>" placeholder="ex: +244 9XX XXX XXX">
                            <i data-lucide="phone" class="icon" style="width:18px;"></i>
                        </div>
                    </div>
                </div>

                <div style="text-align: right;">
                    <button type="submit" class="btn-submit">
                        <i data-lucide="save" style="width:18px;"></i> Salvar Informações
                    </button>
                </div>
            </form>
        </div>

        <!-- ── Segurança ── -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon" style="background:#FEE2E2; color:#E11D48;"><i data-lucide="shield"></i></div>
                <div class="card-title">Segurança da Conta</div>
            </div>
            
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="alterar_senha">

                <div class="form-group">
                    <label class="form-label">Senha Atual</label>
                    <div class="input-wrap">
                        <input type="password" name="senha_atual" class="form-input" required placeholder="Insira a sua senha atual">
                        <i data-lucide="lock" class="icon" style="width:18px;"></i>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nova Senha</label>
                        <div class="input-wrap">
                            <input type="password" name="senha_nova" class="form-input" minlength="6" required placeholder="Mínimo 6 caracteres">
                            <i data-lucide="key" class="icon" style="width:18px;"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirmar Nova Senha</label>
                        <div class="input-wrap">
                            <input type="password" name="confirmar_senha" class="form-input" minlength="6" required placeholder="Repita a nova senha">
                            <i data-lucide="check-circle-2" class="icon" style="width:18px;"></i>
                        </div>
                    </div>
                </div>

                <div style="text-align: right;">
                    <button type="submit" class="btn-submit" style="background: linear-gradient(135deg, #111827 0%, #374151 100%); box-shadow: 0 4px 16px rgba(0,0,0,0.15);">
                        <i data-lucide="refresh-cw" style="width:18px;"></i> Atualizar Senha
                    </button>
                </div>
            </form>
        </div>

    </div>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>
