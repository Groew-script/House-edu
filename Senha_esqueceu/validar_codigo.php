<?php
require_once "../includes/db.php";
startSecureSession();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['codigo'])) {
    $codigo = trim($_POST['codigo']);
    $email = $_SESSION['email_recuperacao'] ?? null;

    if (!$email || $codigo === '') {
        header("Location: confirmar_codigo.php?error=invalido");
        exit;
    }

    try {
        // Valida o código e expiração
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND reset_token = ? AND reset_expires_at > NOW() LIMIT 1");
        $stmt->execute([$email, $codigo]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['token_auth'] = true;
            header("Location: redefinir_senha.php");
            exit;
        } else {
            header("Location: confirmar_codigo.php?error=invalido");
            exit;
        }
    } catch (PDOException $e) {
        die("Erro no banco de dados: " . $e->getMessage());
    }
}
?>

