<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);

if ($_SERVER['REQUEST_METHOD'] == "POST") {

    $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
    $senha = $_POST['senha'] ?? '';

    if (empty($email) || $senha === '') {
        header("Location: ../adm-login/?erro=entrada_invalida");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Check password
            if (!password_verify($senha, $user['password'])) {
                header("Location: ../adm-login/?erro=senha");
                exit;
            }

            // Check if is admin
            if ($user['role_id'] != 1) {
                header("Location: ../adm-login/?erro=permissao");
                exit;
            }

            // FIX: Se o utilizador é admin (role_id = 1) e está inativo,
            // corrige automaticamente o status para 'active'
            if ($user['status'] !== 'active') {
                $fix = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role_id = 1");
                $fix->execute([$user['id']]);
                $user['status'] = 'active'; // Atualiza localmente também
            }

            // Success
            session_regenerate_id(true);

            $_SESSION['utilizador'] = [
                'ID'      => $user['id'],
                'Nome'    => $user['name'],
                'Email'   => $user['email'],
                'role_id' => $user['role_id'],
                'status'  => $user['status']
            ];

            $_SESSION['atividade_session_start'] = date('Y-m-d H:i:s');

            logAtividade($pdo, $user['id'], 'admin_login', 'Admin logged into panel.');

            header("Location: ../adm");
            exit;

        } else {
            header("Location: ../adm-login/?erro=email");
            exit;
        }

    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
}
?>