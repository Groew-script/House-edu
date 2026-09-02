<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || $senha === '') {
        header("Location: ../Login/?erro=entrada_invalida");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../Login/?erro=email_invalido");
        exit;
    }

    // Consulta segura por email usando PDO
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        // Verificar a senha
        if (!password_verify($senha, $user['password'])) {
            header("Location: ../Login/?erro=senha");
            exit;
        }

        // Verifica se a conta está ativa
        if ($user['status'] !== 'active') {
            header("Location: ../Login/?erro=conta_suspensa");
            exit;
        }

        session_regenerate_id(true);
        
        // Mapeamento de sessão
        $_SESSION['utilizador'] = [
            'ID' => $user['id'],
            'Nome' => $user['name'],
            'Email' => $user['email'],
            'role_id' => $user['role_id'],
            'nivel_id' => $user['role_id'], 
            'status' => $user['status']
        ];
        
        $_SESSION['show_welcome'] = true;
        $_SESSION['tema'] = isset($user['theme_preference']) ? $user['theme_preference'] : 'light';
        $_SESSION['atividade_session_start'] = date('Y-m-d H:i:s');
        
        // Atualiza último acesso
        $updateStmt = $pdo->prepare("UPDATE users SET last_access = NOW() WHERE id = ?");
        $updateStmt->execute([$user['id']]);

        // Log atividade
        logAtividade($pdo, $user['id'], 'login', 'Login realizado via email: ' . $email);

        header("Location: ../index.php");
        exit;
    } else {
        header("Location: ../Login/?erro=email");
        exit;
    }
}
?>


