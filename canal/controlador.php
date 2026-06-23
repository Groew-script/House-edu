<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'create') {
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    $usuario_id = $_SESSION['utilizador']['ID'];

    if (empty($nome)) {
        header("Location: ../index.php?erro=nome_vazio");
        exit;
    }

    // Insere o canal na nova tabela channels
    $query = "INSERT INTO channels (name, description, user_id) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conexao, $query);
    if (!$stmt) {
        die("Erro ao criar canal: " . mysqli_error($conexao));
    }
    mysqli_stmt_bind_param($stmt, "ssi", $nome, $descricao, $usuario_id);

    if (mysqli_stmt_execute($stmt)) {
        // Upgrade automático para INSTRUCTOR (role_id 2)
        $update_nivel = "UPDATE users SET role_id = 2 WHERE id = ?";
        $stmt_upd = mysqli_prepare($conexao, $update_nivel);
        if (!$stmt_upd) {
            die("Erro ao atualizar nível: " . mysqli_error($conexao));
        }
        mysqli_stmt_bind_param($stmt_upd, "i", $usuario_id);
        mysqli_stmt_execute($stmt_upd);
        
        // Log criação de canal
        include_once "../log_atividade.php";
        logAtividade($conexao, $usuario_id, $_SESSION['utilizador']['Nome'], 'criou_canal', "Nome: $nome, Descrição: $descricao");
        
        // Atualiza a sessão
        $_SESSION['utilizador']['role_id'] = 2;

        header("Location: ../index.php?sucesso=canal_criado");
    } else {
        echo "Erro ao criar canal: " . mysqli_error($conexao);
    }
    mysqli_stmt_close($stmt);
}
?>
