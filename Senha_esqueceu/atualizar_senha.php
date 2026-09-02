<?php
require_once "../includes/db.php";
startSecureSession();

if(isset($_POST['email']) && isset($_POST['token']) && isset($_POST['nova_senha']) && isset($_POST['confirmar_senha'])) {
    
    $email = $_POST['email'];
    $token = $_POST['token'];
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    
    if($nova_senha !== $confirmar_senha) {
        $erro = "As senhas não coincidem. Tente novamente.";
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ?");
            $stmt_check->execute([$email, $token]);
            
            if($stmt_check->fetch()) {
                // Criptografar a nova senha
                $senha = password_hash($nova_senha, PASSWORD_DEFAULT);
                
                // Atualiza e reseta o token para NULL
                $stmt_update = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL WHERE email = ?");
                
                if($stmt_update->execute([$senha, $email])) {
                    $sucesso = "Senha atualizada com sucesso!";
                } else {
                    $erro = "Falha ao atualizar a senha no banco de dados.";
                }
            } else {
                $erro = "Token de redefinição inválido.";
            }
        } catch (PDOException $e) {
            die("Erro no banco de dados: " . $e->getMessage());
        }
    }
} else {
    $erro = "Requisição inválida.";
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../Login/login.css">
    <title>Confirmação - House Edu</title>
</head>
<body>
    <main>
        <div class="box">
            <header>
                <div class="logo">House <b>Edu.</b></div>
            </header>
            
            <?php if(isset($sucesso)): ?>
                <p style="color: #6eff6e; text-align: center; margin-top: 20px; font-size: 1.1rem;"><?php echo htmlspecialchars($sucesso); ?></p>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="../Login/" class="mainlogin-link" style="font-size: 1.1rem; background: rgba(255,255,255,0.1); padding: 5px 15px; border-radius: 5px;">Ir para o Login</a>
                </div>
            <?php else: ?>
                <p style="color: #ff6060; text-align: center; margin-top: 20px;"><?php echo htmlspecialchars($erro); ?></p>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="javascript:history.back()" class="mainlogin-link" title="Voltar"><i data-lucide="arrow-left"></i></a>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>
