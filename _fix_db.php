<?php
require_once 'includes/db.php';

echo "=== SCRIPT DE CORRECAO DO BANCO DE DADOS ===\n\n";

// 1. Criar tabelas ausentes que o codigo atual espera
echo "[1/4] Criando tabelas ausentes...\n";

// user_progress - usada em post.php, index.php
$pdo->exec("CREATE TABLE IF NOT EXISTS user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    last_position INT DEFAULT 0,
    status ENUM('watching', 'completed') DEFAULT 'watching',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_progress (user_id, video_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
) ENGINE=InnoDB");
echo "  - user_progress: OK\n";

// courses - usada em post.php
$pdo->exec("CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    channel_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    status ENUM('draft', 'published') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (channel_id) REFERENCES channels(id) ON DELETE CASCADE
) ENGINE=InnoDB");
echo "  - courses: OK\n";

// modules - usada em post.php
$pdo->exec("CREATE TABLE IF NOT EXISTS modules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    order_index INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB");
echo "  - modules: OK\n";

// lessons - usada em post.php
$pdo->exec("CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    module_id INT NOT NULL,
    video_id INT NOT NULL,
    title VARCHAR(255),
    order_index INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
) ENGINE=InnoDB");
echo "  - lessons: OK\n";

// 2. Corrigir hash da senha do admin
echo "\n[2/4] Corrigindo hash da senha do admin...\n";
$admin_email = 'admin@houseedu.com';
$admin_senha = 'admin123';
$novo_hash = password_hash($admin_senha, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->execute([$novo_hash, $admin_email]);

if ($stmt->rowCount() > 0) {
    echo "  - Senha do admin atualizada com sucesso.\n";
    echo "  - Novo hash: " . substr($novo_hash, 0, 30) . "...\n";
} else {
    echo "  - AVISO: Nenhuma linha atualizada. Verifique se o admin existe.\n";
}

// 3. Verificar se a senha funciona
echo "\n[3/4] Testando password_verify...\n";
$stmt = $pdo->prepare("SELECT password FROM users WHERE email = ?");
$stmt->execute([$admin_email]);
$user = $stmt->fetch();

if ($user) {
    if (password_verify($admin_senha, $user['password'])) {
        echo "  - ✓ password_verify retornou TRUE! Login deve funcionar agora.\n";
    } else {
        echo "  - ✗ password_verify ainda retorna FALSE!\n";
    }
} else {
    echo "  - ✗ Usuario admin nao encontrado!\n";
}

// 4. Criar tabelas antigas que ainda sao referenciadas por arquivos nao-migrados
// (para evitar erros fatais ate que todos os arquivos sejam migrados)
echo "\n[4/4] Criando tabelas de compatibilidade (temporarias)...\n";

// canal (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS canal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    descricao TEXT,
    usuario_id INT NOT NULL,
    imagem VARCHAR(255),
    capa VARCHAR(255),
    verificado TINYINT(1) DEFAULT 0,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_usuario (usuario_id)
) ENGINE=InnoDB");
echo "  - canal (compatibilidade): OK\n";

// usuario (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS usuario (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Nome VARCHAR(255) NOT NULL,
    Email VARCHAR(255) NOT NULL UNIQUE,
    Senha VARCHAR(255) NOT NULL,
    Contato VARCHAR(20),
    Nivel_id INT DEFAULT 3,
    Ativo TINYINT(1) DEFAULT 1,
    ultimo_acesso DATETIME,
    avatar VARCHAR(255),
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
echo "  - usuario (compatibilidade): OK\n";

// postagem (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS postagem (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    Titulo VARCHAR(255) NOT NULL,
    Descricao TEXT,
    Video VARCHAR(500),
    Imagem VARCHAR(500),
    usuario_id INT NOT NULL,
    canal_id INT,
    playlist_id INT,
    status ENUM('pendente', 'aprovado', 'recusado') DEFAULT 'pendente',
    verificado TINYINT(1) DEFAULT 0,
    categoria VARCHAR(50) DEFAULT 'Tecnologia',
    views INT DEFAULT 0,
    likes INT DEFAULT 0,
    data_postagem TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
echo "  - postagem (compatibilidade): OK\n";

// comentario (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS comentario (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    usuario_id INT NOT NULL,
    texto TEXT NOT NULL,
    data_comentario TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
echo "  - comentario (compatibilidade): OK\n";

// gosto (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS gosto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    post_id INT NOT NULL,
    tipo ENUM('like','dislike') DEFAULT 'like',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unico_voto (post_id, usuario_id)
) ENGINE=InnoDB");
echo "  - gosto (compatibilidade): OK\n";

// seguidores (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS seguidores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    canal_id INT NOT NULL,
    usuario_id INT NOT NULL,
    data TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unico_seguidor (canal_id, usuario_id)
) ENGINE=InnoDB");
echo "  - seguidores (compatibilidade): OK\n";

// playlist (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS playlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    descricao TEXT,
    usuario_id INT NOT NULL,
    canal_id INT DEFAULT NULL,
    data DATE DEFAULT CURRENT_DATE
) ENGINE=InnoDB");
echo "  - playlist (compatibilidade): OK\n";

// view_logs (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS view_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    usuario_id VARCHAR(255) NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '0.0.0.0',
    last_view_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY post_id (post_id)
) ENGINE=InnoDB");
echo "  - view_logs (compatibilidade): OK\n";

// postagem_excluida (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS postagem_excluida (
    Id INT NOT NULL DEFAULT 1 PRIMARY KEY,
    numero INT DEFAULT 0
) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO postagem_excluida (Id, numero) VALUES (1, 0)");
echo "  - postagem_excluida (compatibilidade): OK\n";

// usuario_excluido (antiga)
$pdo->exec("CREATE TABLE IF NOT EXISTS usuario_excluido (
    Id INT NOT NULL DEFAULT 1 PRIMARY KEY,
    numero INT DEFAULT 0
) ENGINE=InnoDB");
$pdo->exec("INSERT IGNORE INTO usuario_excluido (Id, numero) VALUES (1, 0)");
echo "  - usuario_excluido (compatibilidade): OK\n";

echo "\n=== CORRECAO CONCLUIDA ===\n";
echo "Todas as tabelas necessarias foram criadas.\n";
echo "O hash da senha do admin foi corrigido.\n";

