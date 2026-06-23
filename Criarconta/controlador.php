<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);


if ($_SERVER['REQUEST_METHOD'] == "POST") {
 
    // Dados do formulário com validação
    $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
    $confirmarsenha = isset($_POST['confirmarsenha']) ? $_POST['confirmarsenha'] : '';
    $contato = isset($_POST['contato']) ? trim($_POST['contato']) : '';
    
    // Normalize email
    $email = strtolower($email);
      

    // Validar se todos os campos foram preenchidos
    if (empty($nome) || empty($email) || empty($senha) || empty($confirmarsenha) || empty($contato)) {
        header("Location: ../Criarconta/index.php?erro=campos_vazios");
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: ../Criarconta/index.php?erro=email_invalido");
        exit;
    }

    if (!preg_match("/^[A-Za-zÀ-ÿ\s]+$/", $nome)) {
        header("Location: ../Criarconta/index.php?erro=nome_invalido");
        exit;
    }
                

    // Validar se as senhas coincidem
    if ($senha !== $confirmarsenha) {
        header("Location: ../Criarconta/index.php?erro=senhas_diferentes");
        exit;
    }

    // Validar se a senha tem pelo menos 6 caracteres
    if (strlen($senha) < 6) {
        header("Location: ../Criarconta/index.php?erro=senha_fraca");
        exit;
    }

    // Criptografar a senha
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    // Verificar se o email já existe usando PDO
    $stmt = $pdo->prepare("SELECT email FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        header("Location: ../Criarconta/index.php?erro=email_existente");
        exit;
    }

    // Inserção na tabela 'users' (role_id 3 = user padrão)
    $query = "INSERT INTO users (role_id, name, email, password, phone, status) 
              VALUES (3, ?, ?, ?, ?, 'active')";

    try {
        $stmt = $pdo->prepare($query);
        if ($stmt->execute([$nome, $email, $senha_hash, $contato])) {
            $new_user_id = $pdo->lastInsertId();
            
            // Log atividade
            logAtividade($pdo, $new_user_id, 'register', 'Conta criada para: ' . $email);

            
            header("Location: ../Login/?sucesso=conta_criada");
            exit;
        } else {
            echo "Erro ao criar conta.";
        }
    } catch (PDOException $e) {
        echo "Erro no banco de dados: " . $e->getMessage();
    }
} else {
    header("Location: ../Criarconta/index.php");
    exit;
}
?>



//Bloqua letras ao entrar
<script>
const telefone = document.getElementById("telefone");

telefone.addEventListener("input", function() {
    // Mantém apenas números
    this.value = this.value.replace(/[^0-9]/g, '');
});
</script>
          