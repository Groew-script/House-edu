<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

// Apenas aceita POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: editar_canal.php?erro=metodo_invalido");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

try {
    // Busca o canal do usuário
    $stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
    $stmt_c->execute([$user_id]);
    $meu_canal = $stmt_c->fetch();

    $acao = $_POST['acao'] ?? 'editar';

    if ($acao === 'criar') {
        if ($meu_canal) {
            header("Location: index.php");
            exit;
        }
        
        $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        $descricao = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';
        
        if (empty($nome)) {
            header("Location: ../index.php?erro=nome_vazio");
            exit;
        }
        
        $stmt_ins = $pdo->prepare("INSERT INTO channels (user_id, name, description) VALUES (?, ?, ?)");
        if ($stmt_ins->execute([$user_id, $nome, $descricao])) {
            header("Location: index.php?sucesso=canal_criado");
        } else {
            header("Location: ../index.php?erro=falha_criacao");
        }
        exit;
    }

    if (!$meu_canal) {
        header("Location: ../index.php?erro=canal_nao_encontrado");
        exit;
    }

    // Validar dados para edição
    $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $descricao = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';

    if (empty($nome)) {
        header("Location: editar_canal.php?erro=campo_vazio");
        exit;
    }

    // Pasta para armazenar imagens
    $imagens_dir = __DIR__ . '/imagens/';
    if (!is_dir($imagens_dir)) {
        mkdir($imagens_dir, 0755, true);
    }

    $profile_image = $meu_canal['profile_image'] ?? null;
    $cover_image = $meu_canal['cover_image'] ?? null;

    // Função de processamento seguro com compressão
    function processarImagemCanal($file, $destino_dir, $max_size_mb, $nome_base) {
        if ($file['size'] <= 0 || $file['size'] > $max_size_mb * 1024 * 1024) return null;
        
        // Validação de MIME type real com finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mime_type, $allowed_mimes)) return null;

        // Se não houver suporte a GD, tenta o fallback simples
        if (!function_exists('imagewebp')) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_name = $nome_base . '_' . time() . '.' . strtolower($ext);
            if (move_uploaded_file($file['tmp_name'], $destino_dir . $new_name)) return $new_name;
            return null;
        }

        $ext = 'webp'; 
        $new_name = $nome_base . '_' . time() . '.' . $ext;
        $destino_final = $destino_dir . $new_name;
        
        $image = null;
        switch ($mime_type) {
            case 'image/jpeg': $image = @imagecreatefromjpeg($file['tmp_name']); break;
            case 'image/png': $image = @imagecreatefrompng($file['tmp_name']); break;
            case 'image/gif': $image = @imagecreatefromgif($file['tmp_name']); break;
            case 'image/webp': $image = @imagecreatefromwebp($file['tmp_name']); break;
        }
        
        if (!$image) {
            $ext_orig = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_name_fallback = $nome_base . '_' . time() . '.' . strtolower($ext_orig);
            if (move_uploaded_file($file['tmp_name'], $destino_dir . $new_name_fallback)) return $new_name_fallback;
            return null;
        }
        
        // Opcional: Redimensionar mantendo proporção
        $orig_width = imagesx($image);
        $orig_height = imagesy($image);
        $max_width = (strpos($nome_base, 'fundo') !== false) ? 1920 : 800; // Capa ou Perfil
        
        if ($orig_width > $max_width) {
            $ratio = $max_width / $orig_width;
            $new_width = $max_width;
            $new_height = $orig_height * $ratio;
            
            $new_image = imagecreatetruecolor($new_width, $new_height);
            
            imagealphablending($new_image, false);
            imagesavealpha($new_image, true);
            $transparent = imagecolorallocatealpha($new_image, 255, 255, 255, 127);
            imagefilledrectangle($new_image, 0, 0, $new_width, $new_height, $transparent);
            
            imagecopyresampled($new_image, $image, 0, 0, 0, 0, $new_width, $new_height, $orig_width, $orig_height);
            imagedestroy($image);
            $image = $new_image;
        }

        if (imagewebp($image, $destino_final, 80)) {
            imagedestroy($image);
            return $new_name;
        }
        
        imagedestroy($image);
        return null;
    }

    // Processar upload de foto de perfil
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['size'] > 0) {
        $novo_perfil = processarImagemCanal($_FILES['profile_image'], $imagens_dir, 5, 'perfil_' . $meu_canal['id']);
        if ($novo_perfil) {
            if ($profile_image && file_exists($imagens_dir . $profile_image)) {
                unlink($imagens_dir . $profile_image);
            }
            $profile_image = $novo_perfil;
        }
    }

    // Processar upload de foto de fundo
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['size'] > 0) {
        $novo_fundo = processarImagemCanal($_FILES['cover_image'], $imagens_dir, 10, 'fundo_' . $meu_canal['id']);
        if ($novo_fundo) {
            if ($cover_image && file_exists($imagens_dir . $cover_image)) {
                unlink($imagens_dir . $cover_image);
            }
            $cover_image = $novo_fundo;
        }
    }

    // Atualizar banco de dados
    $stmt_update = $pdo->prepare("UPDATE channels SET name = ?, description = ?, profile_image = ?, cover_image = ? WHERE id = ?");
    if ($stmt_update->execute([$nome, $descricao, $profile_image, $cover_image, $meu_canal['id']])) {
        require_once "../log_atividade.php";
        logAtividade($pdo, $user_id, 'editou_canal', "Nome: $nome");
        header("Location: editar_canal.php?sucesso=1");
    } else {
        header("Location: editar_canal.php?erro=falha_atualizacao");
    }

} catch (PDOException $e) {
    header("Location: editar_canal.php?erro=db_" . $e->getCode());
}
?>
