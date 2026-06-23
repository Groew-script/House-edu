<?php
include_once('conexao.php');

echo "Updating database for HouseEdu...\n\n";

// 1. Add columns to postagem
$alter_postagem = [
    "ALTER TABLE postagem ADD COLUMN IF NOT EXISTS status ENUM('pendente', 'aprovado', 'recusado') DEFAULT 'pendente'",
    "ALTER TABLE postagem ADD COLUMN IF NOT EXISTS verificado TINYINT(1) DEFAULT 0",
    "ALTER TABLE postagem ADD COLUMN IF NOT EXISTS categoria ENUM('Tecnologia', 'Negócios', 'Finanças', 'Design', 'Marketing', 'Carreira', 'Cursos Técnicos', 'Idiomas', 'Trabalho remoto') DEFAULT 'Tecnologia'",
    "ALTER TABLE postagem ADD COLUMN IF NOT EXISTS views INT DEFAULT 0",
    "ALTER TABLE postagem ADD COLUMN IF NOT EXISTS likes INT DEFAULT 0",
    "ALTER TABLE postagem ADD COLUMN IF NOT EXISTS playlist_id INT NULL",
    "UPDATE postagem SET status = 'aprovado' WHERE status IS NULL OR status = ''",
];

foreach ($alter_postagem as $sql) {
    mysqli_query($conexao, $sql);
}

// 1.5 Add playlist table
$sql_playlist = "CREATE TABLE IF NOT EXISTS `playlist` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `nome` varchar(255) NOT NULL,
    `descricao` text,
    `usuario_id` int(11) NOT NULL,
    `canal_id` int(11) DEFAULT NULL,
    `data` date DEFAULT CURRENT_DATE,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

mysqli_query($conexao, $sql_playlist);

// 1.4 Add followers table
$sql_seguidores = "CREATE TABLE IF NOT EXISTS `seguidores` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `canal_id` int(11) NOT NULL,
    `usuario_id` int(11) NOT NULL,
    `data` timestamp DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unico_seguidor` (`canal_id`, `usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

mysqli_query($conexao, $sql_seguidores);

// 1.1 Add column to usuario
$alter_usuario = [
    "ALTER TABLE usuario ADD COLUMN IF NOT EXISTS data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP"
];

foreach ($alter_usuario as $sql) {
    mysqli_query($conexao, $sql);
}

// 1.2 Add column to view_logs
$alter_view_logs = [
    "ALTER TABLE view_logs ADD COLUMN IF NOT EXISTS ip VARCHAR(45) NOT NULL DEFAULT '0.0.0.0'"
];

foreach ($alter_view_logs as $sql) {
    mysqli_query($conexao, $sql);
}

// 2. Ensure stats tables exist
$sql_stats = [
    "CREATE TABLE IF NOT EXISTS `postagem_excluida` (`Id` int(11) NOT NULL DEFAULT 1, `numero` int(11) DEFAULT 0, PRIMARY KEY (`Id`))",
    "CREATE TABLE IF NOT EXISTS `usuario_excluido` (`Id` int(11) NOT NULL DEFAULT 1, `numero` int(11) DEFAULT 0, PRIMARY KEY (`Id`))",
    "INSERT IGNORE INTO `postagem_excluida` (Id, numero) VALUES (1, 0)",
    "INSERT IGNORE INTO `usuario_excluido` (Id, numero) VALUES (1, 0)",
    "CREATE TABLE IF NOT EXISTS `view_logs` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `post_id` int(11) NOT NULL,
        `usuario_id` varchar(255) NOT NULL,
        `ip` varchar(45) NOT NULL,
        `last_view_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `post_id` (`post_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
];

foreach ($sql_stats as $sql) {
    mysqli_query($conexao, $sql);
}

$sql_gosto = "CREATE TABLE IF NOT EXISTS `gosto` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `post_id` int(11) NOT NULL,
    `usuario_id` int(11) NOT NULL,
    `tipo` ENUM('like','dislike') NOT NULL DEFAULT 'like',
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `unico_voto` (`post_id`, `usuario_id`),
    KEY `post_id` (`post_id`),
    KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

mysqli_query($conexao, $sql_gosto);

echo "\nUpdate complete!\n";
mysqli_close($conexao);
?>
