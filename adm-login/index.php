<!DOCTYPE html>
<html lang="pt-br"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>House Edu - Administrador</title> 
    <!-- Preconnect for fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="adm.css?v=3.0">
    <!-- Lucide Icons -->
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <!-- Floating background decorative shapes for high-performance premium design -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <div class="login-wrapper">
        <!-- LEFT SIDE - Branding & Educational features -->
        <div class="login-left">
            <!-- Sleek course cards backdrop matching the user image -->
            <div class="thumbnails-grid">
                <div class="thumb-card" style="background: linear-gradient(135deg, rgba(30, 27, 75, 0.4) 0%, rgba(49, 16, 66, 0.4) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 16px; border: 1px solid rgba(255,255,255,0.03);">
                    <div style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px; color: #a78bfa;">DESIGN THINKING</div>
                    <div style="font-size: 9px; color: rgba(255,255,255,0.6); margin-top: 2px;">Criatividade e solução de problemas</div>
                </div>
                <div class="thumb-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.4) 0%, rgba(30, 27, 75, 0.4) 100%);"></div>
                <div class="thumb-card" style="background: linear-gradient(135deg, rgba(30, 27, 75, 0.4) 0%, rgba(49, 16, 66, 0.4) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 16px; border: 1px solid rgba(255,255,255,0.03);">
                    <div style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px; color: #a78bfa;">PROGRAMAÇÃO DO ZERO</div>
                    <div style="font-size: 9px; color: rgba(255,255,255,0.6); margin-top: 2px;">Lógica e algoritmos</div>
                </div>
                <div class="thumb-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.4) 0%, rgba(30, 41, 59, 0.4) 100%);"></div>
                <div class="thumb-card" style="background: linear-gradient(135deg, rgba(30, 27, 75, 0.4) 0%, rgba(49, 16, 66, 0.4) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 16px; border: 1px solid rgba(255,255,255,0.03);">
                    <div style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px; color: #a78bfa;">MARKETING DIGITAL</div>
                    <div style="font-size: 9px; color: rgba(255,255,255,0.6); margin-top: 2px;">Estratégias que conectam</div>
                </div>
                <div class="thumb-card" style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.4) 0%, rgba(30, 27, 75, 0.4) 100%); display: flex; flex-direction: column; justify-content: flex-end; padding: 16px; border: 1px solid rgba(255,255,255,0.03);">
                    <div style="font-size: 11px; font-weight: 800; letter-spacing: 0.5px; color: #a78bfa;">FINANÇAS PESSOAIS</div>
                    <div style="font-size: 9px; color: rgba(255,255,255,0.6); margin-top: 2px;">Organize e conquiste</div>
                </div>
            </div>

            <!-- Brand Logo -->
            <div class="brand-logo">
                <div class="logo-icon">
                    <img src="../ini_elementos_icon.png" alt="House Edu Logo" style="height: 38px; border-radius: 9px;">
                </div>
                <span class="logo-text">House<span style="color: #7c5cfc;">Edu</span></span>
            </div>

            <!-- Slogan & Intro -->
            <div class="brand-headline">
                <h1>Educação que <span class="highlight">transforma.</span> Sempre.</h1>
            </div>
            <p class="brand-subtitle">
                Acesse milhares de cursos em vídeo com os melhores professores e impulsione seu conhecimento de forma rápida e prática.
            </p>

            <!-- Features list with modern icons -->
            <div class="feature-list">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="play"></i>
                    </div>
                    <div class="feature-text">
                        <strong>Conteúdos de qualidade</strong>
                        <span>Cursos atualizados e relevantes</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="book-open"></i>
                    </div>
                    <div class="feature-text">
                        <strong>Aprenda no seu ritmo</strong>
                        <span>Assista quando e onde quiser</span>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="award"></i>
                    </div>
                    <div class="feature-text">
                        <strong>Certificados de conclusão</strong>
                        <span>Destaque seu aprendizado profissional</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT SIDE - Sleek Login Card -->
        <div class="login-right">
            <div class="login-card">
                <!-- Glowing lock emblem -->
                <div class="lock-icon-wrapper">
                    <i data-lucide="lock"></i>
                </div>

                <h2>Administração</h2>
                <p class="card-subtitle">Por favor, entre com os detalhes de login</p>

                <!-- PHP Error Messages rendering in modern error banner -->
                <?php if (isset($_GET['erro'])): ?>
                    <div class="error-message">
                        <?php
                            $mensagens = [
                                'email' => '✗ Administrador não encontrado.',
                                'senha' => '✗ Senha administrativa incorreta.',
                                'permissao' => '🚫 Acesso negado. Sem privilégios de administrador.',
                                'conta_suspensa' => '⚠️ Conta administrativa suspensa ou inativa.',
                                'entrada_invalida' => '⚠️ Preencha todos os campos corretamente.',
                                'sessao_expirada' => '⏰ Sessão administrativa expirada.'
                            ];
                            echo $mensagens[$_GET['erro']] ?? '✗ Falha na autenticação administrativa.';
                        ?>
                    </div>
                <?php endif; ?>

                <!-- Form submitting to controlador.php -->
                <form action="controlador.php" method="POST" autocomplete="off">
                    
                    <label class="field-label">E-mail</label>
                    <div class="input-group">
                        <i data-lucide="mail" class="input-icon"></i>
                        <input type="email" name="email" required maxlength="30" placeholder="seu@email.com">
                    </div>

                    <label class="field-label">Senha</label>
                    <div class="input-group">
                        <i data-lucide="key-round" class="input-icon"></i>
                        <input type="password" name="senha" id="password" required maxlength="30" placeholder="**********">
                        <button type="button" class="toggle-password" id="togglePasswordBtn">
                            <i data-lucide="eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn-login">Entrar</button>
                </form>

                <div class="divider">
                    <span>ou</span>
                </div>

                <!-- Secondary option to go back home -->
                <a href="../Home/" class="btn-secondary">
                    <i data-lucide="arrow-left"></i>
                    Voltar para a Home
                </a>
            </div>
        </div>
    </div>

    <!-- Initialize Lucide icons and JavaScript interactive features -->
    <script>
        // Initialize Lucide Icons
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        // Interactive password visibility toggle
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePasswordBtn');
        const toggleIcon = document.getElementById('togglePasswordIcon');

        toggleBtn.addEventListener('click', () => {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                passwordInput.type = 'password';
                toggleIcon.setAttribute('data-lucide', 'eye');
            }
            // Re-render Lucide icons for the updated toggle button state
            if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        });
    </script>
</body>
</html>
