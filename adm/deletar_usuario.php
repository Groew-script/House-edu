<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: usuarios.php");
    exit;
}

if (!csrf_validate($_POST['csrf_token'] ?? null)) {
    header("Location: usuarios.php?msg=erro");
    exit;
}

if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = (int)$_POST['id'];

    try {
        // Impedir que um admin delete a si mesmo ou outros admins
        $stmt_check = $pdo->prepare("SELECT role_id FROM users WHERE id = ?");
        $stmt_check->execute([$id]);
        $user = $stmt_check->fetch();

        if ($user && $user['role_id'] != 1) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$id])) {
                // Atualiza contador legado se existir (opcional, mas mantido para compatibilidade)
                try {
                    $pdo->query("UPDATE usuario_excluido SET numero = numero + 1 WHERE Id = 1");
                } catch (Exception $e) {
                    // Ignora se a tabela não existir
                }
                header("Location: usuarios.php?msg=sucesso");
            } else {
                header("Location: usuarios.php?msg=erro");
            }
        } else {
            header("Location: usuarios.php?msg=negado");
        }
    } catch (PDOException $e) {
        header("Location: usuarios.php?msg=erro");
    }
} else {
    header("Location: usuarios.php");
}
?>
