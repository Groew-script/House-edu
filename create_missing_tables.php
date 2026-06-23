<?php
include_once('conexao.php');

echo "Creating missing tables for HouseEdu...\n\n";

// 1. Table: postagem (videos/posts)
$tables = [
    "postagem" => "
CREATE TABLE IF NOT EXISTS `postagem` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `descricao` text,
  `video_path` varchar(500),
  `thumbnail` varchar(500),
  `usuario_id` int(11) NOT NULL,
  `canal_id` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `views` int(11) DEFAULT 0,
  `likes` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `canal_id` (`canal_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "comentario" => "
CREATE TABLE IF NOT EXISTS `comentario` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `comentario` text NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "gosto" => "
CREATE TABLE IF NOT EXISTS `gosto` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo` ENUM('like','dislike') NOT NULL DEFAULT 'like',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unico_voto` (`post_id`, `usuario_id`),
  KEY `post_id` (`post_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    "postagem_excluida" => "
  `Id` int(11) NOT NULL DEFAULT 1,
  `numero` int(11) DEFAULT 0,
  PRIMARY KEY (`Id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `postagem_excluida` (Id, numero) VALUES (1, 0) ON DUPLICATE KEY UPDATE numero=0;",

    "atividade_logs" => "
CREATE TABLE IF NOT EXISTS `atividade_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text,
  `ip` varchar(45) NOT NULL,
  `user_agent` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
];

foreach ($tables as $table => $sql) {
    if (mysqli_query($conexao, $sql)) {
        echo "<i data-lucide="check-circle" class="icon-sm"></i> $table - Created/Verified\n";
    } else {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> $table - Error: " . mysqli_error($conexao) . "\n";
    }
}

echo "\nRun complete. Check adm/index.php to verify stats now work!";
mysqli_close($conexao);
?>

