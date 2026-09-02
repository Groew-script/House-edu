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
    <link rel="stylesheet" href="login.css?v=3.0">
    <title>House Edu - Login</title>
    <script src="../assets/js/lucide.min.js"></script>
<?php
    // Apenas limpa flags de exibição, não destroi a sessão ativa
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    unset($_SESSION['show_welcome']);
?>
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
                Aprenda hoje,<br><span>transforme</span> o amanhã.
            </h1>
            
            <p class="description">
                A plataforma de streaming educacional com cursos de alta qualidade para impulsionar seu conhecimento, onde e quando quiser.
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
                        <i data-lucide="monitor" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Aprenda do seu jeito</h4>
                        <p>Acesse de qualquer lugar</p>
                    </div>
                </div>
            </div>
            
            <!-- Mockup de smart TV com ilustração gerada -->
            <div class="visual-mockup">
                <img src="login_illustration.png" alt="House Edu Streaming Mockup">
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
                    <h2 class="card-title">Bem-vindo(a) de volta!</h2>
                    <p class="card-subtitle">Faça login para continuar aprendendo.</p>
                </div>
                
                <!-- Mensagens PHP de Sucesso e Erros -->
                <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] === 'conta_criada'): ?>
                    <div style="background-color: rgba(46, 204, 113, 0.1); color: #2ecc71; padding: 12px; border-radius: 10px; text-align: center; font-weight: 600; border: 1px solid rgba(46, 204, 113, 0.3); font-size: 14px; display: flex; align-items: center; gap: 8px; justify-content: center;">
                        <i data-lucide="check-circle" style="width: 18px; height: 18px; flex-shrink:0;"></i> 
                        <span>Conta criada com sucesso! Faça login.</span>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_GET['erro'])): ?>
                    <div style="background-color: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 12px; border-radius: 10px; text-align: center; font-weight: 600; border: 1px solid rgba(231, 76, 60, 0.3); font-size: 14px; display: flex; align-items: center; gap: 8px; justify-content: center;">
                        <i data-lucide="alert-triangle" style="width: 18px; height: 18px; flex-shrink:0;"></i>
                        <span>
                            <?php 
                                $mensagens = [
                                    'email' => 'Email não encontrado no sistema.',
                                    'senha' => 'Senha incorreta. Tente novamente.',
                                    'conta_suspensa' => 'Sua conta está suspensa ou inativa.',
                                    'email_invalido' => 'O formato do email é inválido.',
                                    'entrada_invalida' => 'Preencha todos os campos corretamente.',
                                    'sessao_expirada' => 'Sua sessão expirou. Faça login novamente.'
                                ];
                                echo $mensagens[$_GET['erro']] ?? 'Ocorreu um erro inesperado. Tente novamente.';
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
                
                <!-- Formulário de Login -->
                <form action="controlador.php" method="POST" autocomplete="off" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    
                    <!-- Campo de E-mail -->
                    <div class="form-group">
                        <label for="email" class="input-label">E-mail</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="mail" style="width: 18px; height: 18px;"></i>
                            </span>
                            <input type="email" name="email" id="email" placeholder="seu@email.com" required autocomplete="off">
                        </div>
                    </div>
                    
                    <!-- Campo de Senha -->
                    <div class="form-group">
                        <label for="password" class="input-label">Senha</label>
                        <div class="input-container">
                            <span class="input-icon">
                                <i data-lucide="lock" style="width: 18px; height: 18px;"></i>
                            </span>
                            <input type="password" name="senha" id="password" placeholder="Sua senha" required>
                            <button type="button" class="toggle-password" id="togglePasswordBtn">
                                <i data-lucide="eye" style="width: 18px; height: 18px;" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Esqueci minha senha -->
                    <div class="forgot-password-container">
                        <a href="../Senha_esqueceu/index.php" class="forgot-password-link">Esqueceu sua senha?</a>
                    </div>
                    
                    <!-- Botão de Login -->
                    <button type="submit" class="btn-submit">
                        <span>Entrar</span>
                        <i data-lucide="log-in" style="width: 18px; height: 18px;"></i>
                    </button>
                    
                </form>
                <!-- Prompt de Inscrição -->
                <p class="signup-prompt">
                    Ainda não tem uma conta? <a href="../Criarconta/index.php" class="signup-link">Cadastre-se</a>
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
        const passwordInput = document.getElementById('password');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        togglePasswordBtn.addEventListener('click', function() {
            // Alterna o tipo do input
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            // Alterna o ícone
            if (type === 'text') {
                togglePasswordIcon.setAttribute('data-lucide', 'eye-off');
            } else {
                togglePasswordIcon.setAttribute('data-lucide', 'eye');
            }
            
            // Recria os ícones do Lucide apenas para este elemento
            if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        });

        // Validação básica do formulário antes de enviar
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            const senha = document.getElementById('password').value;

            if (!email || !senha) {
                e.preventDefault();
                alert('⚠️ Preencha todos os campos obrigatórios!');
            }
        });
    </script>
</body>
</html>
