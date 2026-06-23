<?php
/**
 * Setup: Cria as tabelas de Cursos e Playlists
 * Acesse: http://localhost/eco/setup_cursos_playlists.php
 */
require_once "includes/db.php";

$results = [];

$tables = [
    'courses' => "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        channel_id INT NOT NULL,
        category_id INT NULL,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        thumbnail VARCHAR(500),
        status ENUM('draft','published') DEFAULT 'draft',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'modules' => "CREATE TABLE IF NOT EXISTS modules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        order_index INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'lessons' => "CREATE TABLE IF NOT EXISTS lessons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        module_id INT NOT NULL,
        video_id INT NOT NULL,
        title VARCHAR(255),
        order_index INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'playlist_videos' => "CREATE TABLE IF NOT EXISTS playlist_videos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        playlist_id INT NOT NULL,
        video_id INT NOT NULL,
        order_index INT DEFAULT 0,
        added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_pv (playlist_id, video_id),
        FOREIGN KEY (playlist_id) REFERENCES playlists(id) ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($tables as $name => $sql) {
    try {
        $pdo->exec($sql);
        $results[] = ['table' => $name, 'status' => 'ok', 'msg' => 'Criada com sucesso'];
    } catch (PDOException $e) {
        $results[] = ['table' => $name, 'status' => 'error', 'msg' => $e->getMessage()];
    }
}

// Tornar channel_id nullable em playlists (se ainda não for)
try {
    $pdo->exec("ALTER TABLE playlists MODIFY COLUMN channel_id INT NULL");
    $results[] = ['table' => 'playlists (alter)', 'status' => 'ok', 'msg' => 'channel_id agora é opcional'];
} catch (PDOException $e) {
    $results[] = ['table' => 'playlists (alter)', 'status' => 'warn', 'msg' => 'Ignorado: ' . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Setup - House Edu</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Outfit', sans-serif; background: #F4F7FE; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; }
        .box { background: white; border-radius: 24px; padding: 40px; max-width: 560px; width: 100%; box-shadow: 0 8px 32px rgba(0,0,0,0.08); }
        h1 { font-size: 24px; font-weight: 800; color: #1B2559; margin-bottom: 8px; }
        p { color: #64748B; margin-bottom: 24px; }
        .item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 12px; margin-bottom: 8px; font-weight: 600; font-size: 14px; }
        .ok { background: #DEF7EC; color: #03543F; }
        .error { background: #FDE8E8; color: #9B1C1C; }
        .warn { background: #FEF3C7; color: #92400E; }
        .btn { display: block; background: #004AAD; color: white; text-align: center; padding: 14px; border-radius: 14px; font-weight: 800; text-decoration: none; margin-top: 24px; }
    </style>
</head>
<body>
<div class="box">
    <h1>⚙️ Setup de Tabelas</h1>
    <p>Criação das tabelas de Cursos e Playlists para o House Edu.</p>
    <?php foreach ($results as $r): ?>
        <div class="item <?= $r['status'] ?>">
            <?= $r['status'] === 'ok' ? '✅' : ($r['status'] === 'warn' ? '⚠️' : '❌') ?>
            <div>
                <strong><?= htmlspecialchars($r['table']) ?></strong><br>
                <small><?= htmlspecialchars($r['msg']) ?></small>
            </div>
        </div>
    <?php endforeach; ?>
    <a href="meuCanal/courses.php" class="btn">Ir para Meus Cursos →</a>
</div>
</body>
</html>
