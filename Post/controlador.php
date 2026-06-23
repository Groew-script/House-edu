<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

function upload(string $origem, string $destino): bool {
    return move_uploaded_file($origem, $destino);
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $target_dir = __DIR__ . DIRECTORY_SEPARATOR . "media" . DIRECTORY_SEPARATOR;
    $public_prefix = "media/";

    if (!is_dir($target_dir) && !mkdir($target_dir, 0755, true)) {
        header("Location: index.php?erro=upload_falhou");
        exit;
    }

    $titulo = isset($_POST['titulo']) ? trim($_POST['titulo']) : '';
    $descricao = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';
    $cat_name = isset($_POST['categoria']) ? trim($_POST['categoria']) : 'Tecnologia';
    
    // Busca o ID da categoria
    $stmt_cat = $pdo->prepare("SELECT id FROM categories WHERE name = ?");
    $stmt_cat->execute([$cat_name]);
    $cat_res = $stmt_cat->fetch();
    $category_id = $cat_res ? $cat_res['id'] : 1;

    $user_id = $_SESSION['utilizador']['ID'];
    $role_id = $_SESSION['utilizador']['role_id'];
    $status = ($role_id == 1) ? 'approved' : 'pending';
    
    // Verifica se o PHP rejeitou o upload por tamanho (antes de checar $_FILES)
    if (!isset($_FILES['item'])) {
        // Checa se foi erro de POST size do PHP (upload_max_filesize ou post_max_size excedido)
        if (empty($_POST) && empty($_FILES)) {
            header("Location: index.php?erro=arquivo_grande_demais");
        } else {
            header("Location: index.php?erro=sem_arquivo");
        }
        exit;
    }

    $files = [];
    if (is_array($_FILES['item']['name'])) {
        foreach ($_FILES['item']['name'] as $key => $name) {
            $err = $_FILES['item']['error'][$key];
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                header("Location: index.php?erro=arquivo_grande_demais");
                exit;
            }
            if ($err === UPLOAD_ERR_OK) {
                $files[] = [
                    'name'     => $_FILES['item']['name'][$key],
                    'type'     => $_FILES['item']['type'][$key],
                    'tmp_name' => $_FILES['item']['tmp_name'][$key],
                    'error'    => $err,
                    'size'     => $_FILES['item']['size'][$key],
                ];
            }
        }
    } else {
        $err = $_FILES['item']['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            header("Location: index.php?erro=arquivo_grande_demais");
            exit;
        }
        if ($err === UPLOAD_ERR_OK) {
            $files[] = $_FILES['item'];
        }
    }

    // Busca o channel_id do usuário
    $stmt_c = $pdo->prepare("SELECT id FROM channels WHERE user_id = ? LIMIT 1");
    $stmt_c->execute([$user_id]);
    $canal = $stmt_c->fetch();
    $channel_id = $canal ? $canal['id'] : null;

    if (!$channel_id) {
        header("Location: ../index.php?erro=sem_canal");
        exit;
    }

    $is_playlist = isset($_POST['is_playlist']);
    $max_videos = 10;

    if (count($files) > $max_videos) {
        header("Location: index.php?erro=limite_videos_excedido");
        exit;
    }

    $uploaded_count = 0;
    $playlist_id = null;

    if (isset($_POST['existing_playlist_id']) && is_numeric($_POST['existing_playlist_id'])) {
        // Vincula à playlist existente e assume que é uma ação de playlist
        $playlist_id = (int)$_POST['existing_playlist_id'];
        $is_playlist = true; 
    }

    // Se for playlist NOVA, cria o registro pai
    // Cria playlist nova para qualquer quantidade de vídeos (inclusive 1)
    if ($is_playlist && count($files) >= 1 && !$playlist_id) {
        try {
            $stmt_pl = $pdo->prepare("INSERT INTO playlists (name, description, user_id, channel_id) VALUES (?, ?, ?, ?)");
            if ($stmt_pl->execute([$titulo, $descricao, $user_id, $channel_id])) {
                $playlist_id = $pdo->lastInsertId();
            }
        } catch (PDOException $e) {
            // Tenta criar a tabela se não existir
            $pdo->exec("CREATE TABLE IF NOT EXISTS playlists (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                description TEXT,
                user_id INT NOT NULL,
                channel_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )");
            // Tenta novamente
            $stmt_pl = $pdo->prepare("INSERT INTO playlists (name, description, user_id, channel_id) VALUES (?, ?, ?, ?)");
            if ($stmt_pl->execute([$titulo, $descricao, $user_id, $channel_id])) {
                $playlist_id = $pdo->lastInsertId();
            }
        }
    }

    $index = 1;
    $titulos_videos = isset($_POST['titulo_video']) && is_array($_POST['titulo_video'])
        ? $_POST['titulo_video']
        : [];

    foreach ($files as $file_index => $file) {
        $allowedExt = ['mp4','mp3', 'webm', 'mov', 'avi', 'mkv'];
        $extensao = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extensao, $allowedExt)) continue;

        // Validação de MIME type real (Segurança contra falsificação de extensão)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedMimeTypes = [
            'video/mp4', 'audio/mpeg', 'video/webm', 'video/quicktime', 'video/x-msvideo', 'video/x-matroska'
        ];

        if (!in_array($mime_type, $allowedMimeTypes)) {
            logAtividade($pdo, $user_id, 'tentativa_upload_invalido', "Upload bloqueado por tipo MIME inválido: $mime_type");
            continue;
        }

        $rand = bin2hex(random_bytes(8));
        $safeName = "video_u{$user_id}_" . time() . "_{$rand}." . $extensao;
        $target_file_abs = $target_dir . $safeName;
        $video_path = $public_prefix . $safeName;

        if (upload($file['tmp_name'], $target_file_abs)) {
            // Usa o título individual se informado, senão usa o título principal
            $titulo_individual = isset($titulos_videos[$file_index]) ? trim($titulos_videos[$file_index]) : '';
            $titulo_final = $titulo_individual !== '' ? $titulo_individual : $titulo;

            try {
                $stmt = $pdo->prepare("INSERT INTO videos (title, video_path, description, category_id, user_id, channel_id, status, playlist_id) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$titulo_final, $video_path, $descricao, $category_id, $user_id, $channel_id, $status, $playlist_id])) {
                    $video_id = $pdo->lastInsertId();
                    
                    // Se estiver usando tabela pivot (playlist_videos), insere nela também
                    if ($playlist_id) {
                        try {
                            $stmt_order = $pdo->query("SELECT MAX(order_index) as max_ord FROM playlist_videos WHERE playlist_id = $playlist_id");
                            $res_ord = $stmt_order->fetch();
                            $next_ord = $res_ord ? ($res_ord['max_ord'] + 1) : 1;
                            
                            $stmt_pv = $pdo->prepare("INSERT INTO playlist_videos (playlist_id, video_id, order_index) VALUES (?, ?, ?)");
                            $stmt_pv->execute([$playlist_id, $video_id, $next_ord]);
                        } catch (PDOException $e) {} // Ignora se a pivot não existir
                    }

                    $uploaded_count++;
                    $index++;
                    logAtividade($pdo, $user_id, 'video_upload', "Vídeo '$titulo_final' enviado.");
                } else {
                    if (file_exists($target_file_abs)) unlink($target_file_abs);
                }
            } catch (PDOException $e) {
                // Tenta adicionar a coluna playlist_id se não existir
                try {
                    $pdo->exec("ALTER TABLE videos ADD COLUMN playlist_id INT NULL DEFAULT NULL");
                    // Tenta novamente
                    $stmt = $pdo->prepare("INSERT INTO videos (title, video_path, description, category_id, user_id, channel_id, status, playlist_id) 
                                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    if ($stmt->execute([$titulo_final, $video_path, $descricao, $category_id, $user_id, $channel_id, $status, $playlist_id])) {
                        $uploaded_count++;
                        $index++;
                        logAtividade($pdo, $user_id, 'video_upload', "Vídeo '$titulo_final' enviado.");
                    }
                } catch (Exception $e2) {
                    if (file_exists($target_file_abs)) unlink($target_file_abs);
                }
            }
        }
    }

    if ($uploaded_count > 0) {
        $redirect_msg = ($role_id == 1) ? "video_aprovado" : "video_pendente";
        header("Location: ../index.php?sucesso=" . $redirect_msg);
    } else {
        header("Location: index.php?erro=upload_falhou");
    }
}
?>


