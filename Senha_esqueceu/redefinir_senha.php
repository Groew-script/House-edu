<?php
require_once "../includes/db.php";
startSecureSession();

if (!isset($_SESSION['token_auth']) || !isset($_SESSION['email_recuperacao'])) {
    header("Location: index.php");
    exit;
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['senha'], $_POST['confirmar_senha'])) {
    $senha           = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    if (strlen($senha) < 6) {
        $erro = "A senha deve ter pelo menos 6 caracteres.";
    } elseif ($senha !== $confirmar_senha) {
        $erro = "As senhas não coincidem.";
    } else {
        $email      = $_SESSION['email_recuperacao'];
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("
                UPDATE users
                SET password = ?, reset_token = NULL, reset_expires_at = NULL
                WHERE email = ?
            ");

            if ($stmt->execute([$senha_hash, $email])) {
                session_regenerate_id(true);
                session_unset();
                session_destroy();
                header("Location: ../Login/?status=senha_alterada");
                exit;
            } else {
                $erro = "Falha ao atualizar a senha. Tente novamente.";
            }
        } catch (PDOException $e) {
            die("Erro no banco de dados: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="recuperar.css?v=3.1">
    <title>House Edu - Nova Senha</title>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <main class="login-container" style="justify-content: center; gap: 0;">
        <section class="login-right" style="flex: 1; max-width: 500px; width: 100%;">
            <div class="login-card">
                <div class="lock-badge" style="border-color: rgba(34, 197, 94, 0.3); background: rgba(34, 197, 94, 0.08); color: #22c55e; box-shadow: 0 0 25px rgba(34, 197, 94, 0.15);">
                    <i data-lucide="key-round" style="width: 36px; height: 36px;"></i>
                </div>

                <div class="card-header">
                    <h2 class="card-title">Definir Nova Senha</h2>
                    <p class="card-subtitle">
                        Crie uma senha forte e segura para a conta<br>
                        <strong style="color: var(--text-white);"><?= htmlspecialchars($_SESSION['email_recuperacao']) ?></strong>
                    </p>
                </div>

                <?php if ($erro): ?>
                    <div class="alert-message">
                        <i data-lucide="alert-triangle" style="width: 18px; height: 18px; flex-shrink:0;"></i>
                        <span><?= htmlspecialchars($erro) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    
                    <div class="form-group">
                        <label class="input-label">Nova Senha</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="lock" style="width: 18px; height: 18px;"></i>
                            </span>
                            <input type="password" name="senha" id="senha" placeholder="Mínimo 6 caracteres" required minlength="6" autocomplete="new-password">
                            <button type="button" class="btn-toggle-password" id="toggle-senha" title="Mostrar/Ocultar senha">
                                <i data-lucide="eye" style="width: 18px; height: 18px;" id="icon-senha"></i>
                            </button>
                        </div>
                        <div class="password-strength">
                            <div class="strength-bar" id="bar-1"></div>
                            <div class="strength-bar" id="bar-2"></div>
                            <div class="strength-bar" id="bar-3"></div>
                        </div>
                        <div class="strength-text" id="strength-text">Força da senha</div>
                    </div>

                    <div class="form-group">
                        <label class="input-label">Confirmar Nova Senha</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="check-circle-2" style="width: 18px; height: 18px;"></i>
                            </span>
                            <input type="password" name="confirmar_senha" id="confirmar_senha" placeholder="Repita a senha" required minlength="6" autocomplete="new-password">
                            <button type="button" class="btn-toggle-password" id="toggle-confirmar" title="Mostrar/Ocultar senha">
                                <i data-lucide="eye" style="width: 18px; height: 18px;" id="icon-confirmar"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        <span>Salvar Nova Senha</span>
                        <i data-lucide="save" style="width: 18px; height: 18px;"></i>
                    </button>
                </form>
            </div>
        </section>
    </main>

    <footer class="login-footer">
        <div class="footer-item">
            <i data-lucide="shield" style="width: 18px; height: 18px;"></i>
            <span>Ambiente seguro</span>
        </div>
        <div class="footer-item">
            <i data-lucide="lock" style="width: 18px; height: 18px;"></i>
            <span>Seus dados protegidos</span>
        </div>
    </footer>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        // Toggle Password Visibility
        function setupToggle(inputId, toggleId, iconId) {
            const input = document.getElementById(inputId);
            const toggle = document.getElementById(toggleId);
            const icon = document.getElementById(iconId);

            toggle.addEventListener('click', () => {
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.setAttribute('data-lucide', 'eye-off');
                } else {
                    input.type = 'password';
                    icon.setAttribute('data-lucide', 'eye');
                }
                if (typeof lucide !== 'undefined') { lucide.createIcons(); }
            });
        }

        setupToggle('senha', 'toggle-senha', 'icon-senha');
        setupToggle('confirmar_senha', 'toggle-confirmar', 'icon-confirmar');

        // Password Strength Check
        const senhaInput = document.getElementById('senha');
        const bars = [document.getElementById('bar-1'), document.getElementById('bar-2'), document.getElementById('bar-3')];
        const strengthText = document.getElementById('strength-text');

        senhaInput.addEventListener('input', () => {
            const val = senhaInput.value;
            let strength = 0;

            if (val.length >= 6) strength += 1;
            if (val.match(/[A-Z]/) && val.match(/[0-9]/)) strength += 1;
            if (val.match(/[^a-zA-Z0-9]/) && val.length >= 8) strength += 1;

            bars.forEach(bar => { bar.className = 'strength-bar'; });

            if (val.length === 0) {
                strengthText.innerText = "Força da senha";
                strengthText.style.color = "var(--text-muted)";
            } else if (strength === 0 || (val.length < 6 && val.length > 0)) {
                bars[0].classList.add('weak');
                strengthText.innerText = "Fraca (Mín. 6 caracteres)";
                strengthText.style.color = "#ef4444";
            } else if (strength === 1) {
                bars[0].classList.add('medium');
                bars[1].classList.add('medium');
                strengthText.innerText = "Razoável";
                strengthText.style.color = "#eab308";
            } else if (strength >= 2) {
                bars[0].classList.add('strong');
                bars[1].classList.add('strong');
                bars[2].classList.add('strong');
                strengthText.innerText = "Forte";
                strengthText.style.color = "#22c55e";
            }
        });
    </script>
</body>
</html>