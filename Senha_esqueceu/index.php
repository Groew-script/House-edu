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
    <link rel="stylesheet" href="recuperar.css?v=3.0">
    <title>House Edu - Recuperar Senha</title>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <!-- Floating background decorative shapes for high-performance premium design -->
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>
    <div class="floating-shape"></div>

    <!-- Botão de Voltar para Home -->
    <a href="../Home/" class="btn-back">
        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
        <span>HOME</span>
    </a> 

    <main class="login-container">
        
        <!-- COLUNA ESQUERDA (Branding e Recursos) -->
        <section class="login-left">
            <div class="logo-header">
                <span>House<b>Edu</b></span>
            </div>
            
            <h1 class="catchphrase">
                Educação que<br><span>transforma</span>. Sempre.
            </h1>
            
            <p class="description">
                Acesse milhares de cursos em vídeo com os melhores professores e impulsione seu conhecimento.
            </p>
            
            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="play" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Conteúdos de qualidade</h4>
                        <p>Cursos atualizados e relevantes</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="graduation-cap" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Aprenda no seu ritmo</h4>
                        <p>Assista quando e onde quiser</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon">
                        <i data-lucide="award" style="width: 18px; height: 18px;"></i>
                    </div>
                    <div class="feature-info">
                        <h4>Certificados de conclusão</h4>
                        <p>Destaque seu aprendizado</p>
                    </div>
                </div>
            </div>
            
            <!-- Moldura estilizada com a mesa de estudos gerada -->
            <div class="visual-mockup">
                <img src="recover_illustration.png" alt="House Edu Recover Mockup">
            </div>
        </section>
        
        <!-- COLUNA DIREITA (Formulário) -->
        <section class="login-right">
            <div class="login-card">
                
                <!-- Escudo de Cadeado circular superior -->
                <div class="lock-badge">
                    <i data-lucide="lock" style="width: 36px; height: 36px;"></i>
                </div>

                <!-- Logo secundário para telas menores (mobile) -->
                <div class="mobile-logo">
                    <img src="../Login/ini_elementos_icon.png" alt="House Edu Logo" class="logo-img">
                    <span class="logo-header" style="font-size: 1.8rem; letter-spacing: -0.5px;">House<b>Edu</b></span>
                </div>

                <div class="card-header">
                    <h2 class="card-title">Recuperar senha</h2>
                    <p class="card-subtitle">Digite seu e-mail e enviaremos um código de 6 dígitos para você redefinir sua senha.</p>
                </div>
                
                <!-- Mensagens de Erro PHP -->
                <?php if (isset($_GET['error'])): ?>
                    <div style="background-color: rgba(231, 76, 60, 0.1); color: #e74c3c; padding: 12px; border-radius: 10px; text-align: center; font-weight: 600; border: 1px solid rgba(231, 76, 60, 0.3); font-size: 14px; display: flex; align-items: center; gap: 8px; justify-content: center; margin-bottom: 0.5rem;">
                        <i data-lucide="alert-triangle" style="width: 18px; height: 18px; flex-shrink:0;"></i>
                        <span>
                            <?php 
                                $mensagens = [
                                    'email_invalido' => 'O formato do e-mail é inválido.',
                                    'nao_encontrado' => 'Este e-mail não está cadastrado.'
                                ];
                                echo $mensagens[$_GET['error']] ?? 'Erro ao processar solicitação. Tente novamente.';
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
                
                <!-- Formulário de Recuperação -->
                <form action="solicitar_recuperacao.php" method="POST" style="display: flex; flex-direction: column; gap: 1.25rem;">
                    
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
                    
                    <!-- Botão de Envio -->
                    <button type="submit" class="btn-submit">
                        <span>Enviar código de recuperação</span>
                        <i data-lucide="send" style="width: 18px; height: 18px;"></i>
                    </button>
                    
                </form>

                <!-- Divisor -->
                <div class="divider">ou</div>

                <!-- Botão de Retorno ao Login -->
                <a href="../Login/index.php" class="btn-outline">
                    <i data-lucide="arrow-left" style="width: 18px; height: 18px;"></i>
                    <span>Voltar para o login</span>
                </a>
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

        // Validação básica do formulário antes de enviar
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value.trim();
            if (!email) {
                e.preventDefault();
                alert('⚠️ Preencha o e-mail cadastrado!');
            }
        });
    </script>
</body>
</html>
