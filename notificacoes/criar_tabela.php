<?php
include_once("../conexao.php");

// Verificar se a tabela de notificações existe
$query = "SELECT * FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'notificacoes'";
$stmt = mysqli_prepare($conexao, $query);
$db_name = 'eco'; // Você pode ajustar o nome do banco
mysqli_stmt_bind_param($stmt, "s", $db_name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    // Criar tabela de notificações
    $create_query = "CREATE TABLE notificacoes (
        id INT PRIMARY KEY AUTO_INCREMENT,
        usuario_id INT NOT NULL,
        titulo VARCHAR(255) NOT NULL,
        mensagem TEXT NOT NULL,
        tipo VARCHAR(50) DEFAULT 'geral',
        link VARCHAR(255),
        lida TINYINT DEFAULT 0,
        data DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (usuario_id) REFERENCES utilizador(ID) ON DELETE CASCADE
    )";
    
    if (mysqli_query($conexao, $create_query)) {
        echo "Tabela de notificações criada com sucesso!";
    } else {
        echo "Erro ao criar tabela: " . mysqli_error($conexao);
    }
} else {
    echo "Tabela de notificações já existe.";
}

mysqli_close($conexao);
?>