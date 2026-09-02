<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="criar.css?v=3.0">
    <title>House Edu - Criar Conta</title>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <!-- Floating background decorative shapes for high-performance premium design -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <!-- Botão de Voltar para Home -->
    <a href="../Home/" class="btn-back">
        <div class="logo-icon">
            <i data-lucide="graduation-cap"></i>
        </div>
        <span>HOME</span>
    </a> 

    <main class="login-container">
        
        <!-- COLUNA ESQUERDA (Branding e Recursos) -->
        <section class="login-left">
            <div class="logo-header">
                <span>House<b>Edu</b></span>
            </div>
            
            <h1 class="catchphrase">
                Aprenda sem limites.<br>Ensine <span>possibilidades</span>.
            </h1>
            
            <p class="description">
                HouseEdu é a plataforma de streaming educacional com cursos de alta qualidade para transformar seu conhecimento e o seu futuro.
            </p>
            
            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="play" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Aulas em vídeo</h4>
                        <p>Conteúdo didático em alta qualidade</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="graduation-cap" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Cursos completos</h4>
                        <p>Do básico ao avançado</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="award" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Certificados</h4>
                        <p>Valide suas conquistas</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="monitor" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Assista onde estiver</h4>
                        <p>Aprenda no seu ritmo, em qualquer lugar</p>
                    </div>
                </div>
            </div>
            
            <!-- Mockup de smart TV com ilustração -->
            <div class="visual-mockup">
                <img src="../Login/login_illustration.png" alt="House Edu Streaming Mockup">
            </div>
        </section>
        
        <!-- COLUNA DIREITA (Formulário) -->
        <section class="login-right">
            <div class="login-card">
                
                <!-- Logo secundário para telas menores (mobile) -->
                <div class="mobile-logo">
                    <img src="ini_elementos_icon.png" alt="House Edu Logo" class="logo-img">
                    <span class="logo-header" style="font-size: 1.8rem; letter-spacing: -0.5px;">House<b>Edu</b></span>
                </div>

                <div class="card-header">
                    <h2 class="card-title">Crie sua conta</h2>
                    <p class="card-subtitle">Comece agora e transforme seu futuro.</p>
                </div>
                
                <!-- Formulário de Cadastro -->
                <form action="controlador.php" method="POST" autocomplete="off" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    
                    <!-- Campo de Nome Completo -->
                    <div class="form-group">
                        <label for="nome" class="input-label">Nome completo</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="user" style="width: 17px; height: 17px;"></i>
                            </span>
                            <input type="text" name="nome" id="nome" pattern="[A-Za-zÀ-ÿ\s]+" required placeholder="Seu nome completo">
                        </div>
                    </div>

                    <!-- Campo de E-mail -->
                    <div class="form-group">
                        <label for="email" class="input-label">E-mail</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="mail" style="width: 17px; height: 17px;"></i>
                            </span>
                            <input type="email" name="email" id="email" required placeholder="seu@email.com">
                        </div>
                    </div>

                    <!-- Campo de Número de Telefone -->
                    <div class="form-group">
                        <label for="contato" class="input-label">Número de telefone</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="phone" style="width: 17px; height: 17px;"></i>
                            </span>
                            <input type="tel" name="contato" id="contato" maxlength="12" placeholder="99999-9999" pattern="[0-9]+" required>
                        </div>
                    </div>
                    
                    <!-- Campo de Senha -->
                    <div class="form-group">
                        <label for="senha" class="input-label">Senha</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="lock" style="width: 17px; height: 17px;"></i>
                            </span>
                            <input type="password" name="senha" id="senha" required placeholder="Crie uma senha">
                            <button type="button" class="toggle-password" id="togglePasswordBtn">
                                <i data-lucide="eye" style="width: 17px; height: 17px;" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Campo de Confirmar Senha -->
                    <div class="form-group">
                        <label for="confirmarsenha" class="input-label">Confirmar senha</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="lock" style="width: 17px; height: 17px;"></i>
                            </span>
                            <input type="password" name="confirmarsenha" id="confirmarsenha" required placeholder="Confirme sua senha">
                            <button type="button" class="toggle-password" id="toggleConfirmPasswordBtn">
                                <i data-lucide="eye" style="width: 17px; height: 17px;" id="toggleConfirmPasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Botão de Cadastro -->
                    <button type="submit" class="btn-submit">
                        <span>Cadastrar</span>
                        <i data-lucide="user-plus" style="width: 18px; height: 18px;"></i>
                    </button>
                    
                </form>

                <!-- Prompt para Login -->
                <p class="signup-prompt">
                    Já tem uma conta? <a href="../Login/index.php" class="signup-link">Entrar</a>
                </p>

            </div>
        </section>
        
    </main>

    <!-- RODAPÉ DE SEGURANÇA -->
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
            <i data-lucide="phone" style="width: 18px; height: 18px;"></i>
            <span>Suporte educacional</span>
        </div>
    </footer>

    <script>
        // Inicializa os ícones do Lucide
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        // Alternador de Visibilidade da Senha
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('senha');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        togglePasswordBtn.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            if (type === 'text') {
                togglePasswordIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                togglePasswordIcon.setAttribute('data-lucide', 'eye');
            }
            if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        });

        // Alternador de Visibilidade do Confirmar Senha
        const toggleConfirmPasswordBtn = document.getElementById('toggleConfirmPasswordBtn');
        const confirmPasswordInput = document.getElementById('confirmarsenha');
        const toggleConfirmPasswordIcon = document.getElementById('toggleConfirmPasswordIcon');

        toggleConfirmPasswordBtn.addEventListener('click', function() {
            const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPasswordInput.setAttribute('type', type);
            if (type === 'text') {
                toggleConfirmPasswordIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                toggleConfirmPasswordIcon.setAttribute('data-lucide', 'eye');
            }
            if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        });

        // Validação avançada do formulário
        document.querySelector('form').addEventListener('submit', function(e) {
            const nome = document.getElementById('nome').value.trim();
            const email = document.getElementById('email').value.trim();
            const senha = document.getElementById('senha').value;
            const confirmarsenha = document.getElementById('confirmarsenha').value;
            const contato = document.getElementById('contato').value.trim();

            if (!nome || !email || !senha || !confirmarsenha || !contato) {
                e.preventDefault();
                alert('⚠️ Todos os campos são obrigatórios!');
                return;
            }

            if (senha !== confirmarsenha) {
                e.preventDefault();
                alert('⚠️ As senhas não coincidem!');
                return;
            }

            if (senha.length < 6) {
                e.preventDefault();
                alert('⚠️ A senha deve ter pelo menos 6 caracteres!');
                return;
            }
        });
    </script>
</body>
</html>
