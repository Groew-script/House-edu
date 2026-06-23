<?php
require_once "../includes/db.php";
startSecureSession();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);

    if (!$email) {
        header("Location: index.php?error=email_invalido");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['email_recuperacao'] = $email;

            // Gera código seguro de 6 dígitos
            $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expira = date("Y-m-d H:i:s", strtotime("+30 minutes"));

            // Salva no banco
            $stmt_u = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE email = ?");
            $stmt_u->execute([$codigo, $expira, $email]);

            // ─── ENVIA O EMAIL via PHPMailer + SMTP ─────────────────────────
            require_once "../includes/Mailer.php";
            $enviado = enviarEmail($email, $user['name'] ?? 'Utilizador', $codigo);

            // Segurança: independentemente do envio, redireciona com mensagem genérica
            // (o fallback local já trata debug_code em APP_ENV=local)

            header("Location: confirmar_codigo.php?status=enviado");
            exit;

        } else {
            // Resposta genérica por segurança (não revela se email existe)
            header("Location: confirmar_codigo.php?status=enviado");
            exit;
        }

    } catch (PDOException $e) {
        die("Erro no banco de dados: " . $e->getMessage());
    }

} else {
    header("Location: index.php");
    exit;
}
?>

