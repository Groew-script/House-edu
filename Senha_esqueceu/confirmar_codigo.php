<?php
session_start();
if (!isset($_SESSION['email_recuperacao'])) {
    header("Location: index.php");
    exit;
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
    <title>House Edu - Confirmar Código</title>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <a href="index.php" class="btn-back">
        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
        <span>VOLTAR</span>
    </a>

    <main class="login-container" style="justify-content: center; gap: 0;">
        <section class="login-right" style="flex: 1; max-width: 500px; width: 100%;">
            <div class="login-card">
                <div class="lock-badge">
                    <i data-lucide="shield-check" style="width: 36px; height: 36px;"></i>
                </div>

                <div class="card-header">
                    <h2 class="card-title">Confirmar Código</h2>
                    <p class="card-subtitle">
                        Digite o código de 6 dígitos enviado ao email<br>
                        <strong style="color: var(--text-white);"><?= htmlspecialchars($_SESSION['email_recuperacao']) ?></strong>
                    </p>
                </div>

                <?php if (isset($_SESSION['debug_code'])): ?>
                    <div class="alert-message warning" style="font-size: 13px;">
                        <div style="text-align: center;">
                            <i data-lucide="flask-conical" style="width: 18px; height: 18px; margin-bottom: 4px;"></i><br>
                            <b>Modo Teste Local:</b> Código <b style="font-size: 16px; color: var(--primary);"><?= htmlspecialchars($_SESSION['debug_code']) ?></b>
                        </div>
                    </div>
                    <?php unset($_SESSION['debug_code']); ?>
                <?php endif; ?>

                <?php if (isset($_GET['error']) && $_GET['error'] === 'codigo_invalido'): ?>
                    <div class="alert-message">
                        <i data-lucide="x-circle" style="width: 18px; height: 18px; flex-shrink:0;"></i>
                        <span>Código inválido ou expirado. Tente novamente.</span>
                    </div>
                <?php endif; ?>

                <form action="validar_codigo.php" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    
                    <div class="form-group">
                        <label class="input-label">Código de Verificação</label>
                        <div class="otp-container" id="otp-container">
                            <input type="text" class="otp-input" maxlength="1" pattern="[0-9]*" inputmode="numeric" required autocomplete="off">
                            <input type="text" class="otp-input" maxlength="1" pattern="[0-9]*" inputmode="numeric" required autocomplete="off">
                            <input type="text" class="otp-input" maxlength="1" pattern="[0-9]*" inputmode="numeric" required autocomplete="off">
                            <input type="text" class="otp-input" maxlength="1" pattern="[0-9]*" inputmode="numeric" required autocomplete="off">
                            <input type="text" class="otp-input" maxlength="1" pattern="[0-9]*" inputmode="numeric" required autocomplete="off">
                            <input type="text" class="otp-input" maxlength="1" pattern="[0-9]*" inputmode="numeric" required autocomplete="off">
                        </div>
                        <input type="hidden" name="codigo" id="hidden-codigo" required>
                    </div>

                    <button type="submit" class="btn-submit">
                        <span>Verificar Código</span>
                        <i data-lucide="check-circle" style="width: 18px; height: 18px;"></i>
                    </button>
                </form>
                
                <div class="divider">ou</div>

                <a href="index.php" class="btn-outline">
                    <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                    <span>Usar outro email</span>
                </a>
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
        <div class="footer-item">
            <i data-lucide="clock" style="width: 18px; height: 18px;"></i>
            <span>Código expira em 1 hora</span>
        </div>
    </footer>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        const inputs = document.querySelectorAll('.otp-input');
        const hiddenInput = document.getElementById('hidden-codigo');
        const form = document.querySelector('form');

        // Logic for the OTP boxes
        inputs.forEach((input, index) => {
            input.addEventListener('keyup', (e) => {
                if (e.key >= 0 && e.key <= 9) {
                    // move to next
                    if (index < inputs.length - 1) {
                        inputs[index + 1].focus();
                    }
                } else if (e.key === 'Backspace') {
                    // move to prev
                    if (index > 0) {
                        inputs[index - 1].focus();
                    }
                }
                updateHiddenInput();
            });

            // For pasting
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasteData = e.clipboardData.getData('text').slice(0, 6).replace(/[^0-9]/g, '');
                if(pasteData) {
                    for(let i=0; i<pasteData.length; i++) {
                        if(i < inputs.length) {
                            inputs[i].value = pasteData[i];
                        }
                    }
                    if (pasteData.length < inputs.length) {
                        inputs[pasteData.length].focus();
                    } else {
                        inputs[5].focus();
                    }
                    updateHiddenInput();
                }
            });
        });

        function updateHiddenInput() {
            const code = Array.from(inputs).map(input => input.value).join('');
            hiddenInput.value = code;
        }

        form.addEventListener('submit', (e) => {
            updateHiddenInput();
            if(hiddenInput.value.length !== 6) {
                e.preventDefault();
                alert('Por favor, preencha todos os 6 dígitos.');
            }
        });
    </script>
</body>
</html>