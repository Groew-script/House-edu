<?php
include_once('conexao.php');

$sql = "
CREATE TABLE IF NOT EXISTS `atividade_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text,
  `ip` varchar(45) NOT NULL,
  `user_agent` text,
  `session_start` datetime NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
";

if (mysqli_query($conexao, $sql)) {
    echo "Tabela 'atividade_logs' criada ou já existe com sucesso!\n";
} else {
    echo "Erro: " . mysqli_error($conexao) . "\n";
}

mysqli_close($conexao);
?>

