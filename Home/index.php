<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-br"> 
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css?v=2.0">
    <title>House Edu - Início</title>
</head>
<body>
    <div class="navegacao"> 
        <div class="logo" id="logo_trigger" style="user-select: none; cursor: pointer;">House <b>Edu.</b></div>
    </div>

    <div class="descricao">
        <div class="descricao-content">
            <div class="info">
                <div class="badge">Plataforma de Streaming Educacional</div>
                <h1>A educação é a arma mais poderosa para mudar o mundo.</h1>
                <p>
                    Acesse como aluno, crie sua conta para começar a aprender.
                </p>
            </div>
            <div class="hero-media">
                <img src="blog1-956x637.webp" alt="Imagem educação" class="img">
            </div>
        </div>
        <div class="btn-container">
            <a class="btn btn-ghost" href="../Criarconta/"><b>Criar Conta</b></a>
            <a class="btn btn-primary" href="../Login/"><b>Entrar</b></a>
        </div>
    </div>

    <script>
        let clickCount = 0;
        let clickTimer = null;

        document.getElementById('logo_trigger').addEventListener('click', function() {
            clickCount++;
            
            clearTimeout(clickTimer);
            clickTimer = setTimeout(() => {
                clickCount = 0;
            }, 2000);

            if (clickCount >= 5) {
                clickCount = 0;
                window.location.href = '../adm-login/';
            }
        });
    </script>
</body>
</html>
