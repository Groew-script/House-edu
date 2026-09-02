<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$video_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

if (!$video_id) {
    header("Location: index.php");
    exit;
}

// Verifica se o canal pertence ao utilizador logado
$stmt_c = $pdo->prepare("SELECT id FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$meu_canal = $stmt_c->fetch();

if (!$meu_canal) {
    header("Location: ../index.php?info=criar_canal");
    exit;
}
$canal_id = $meu_canal['id'];

// Busca o vídeo garantindo que pertence ao canal do usuário
$stmt_v = $pdo->prepare("SELECT * FROM videos WHERE id = ? AND channel_id = ?");
$stmt_v->execute([$video_id, $canal_id]);
$video = $stmt_v->fetch();

if (!$video) {
    header("Location: index.php?erro=video_nao_encontrado");
    exit;
}

// Busca categorias para o formulário
$stmt_cat = $pdo->prepare("SELECT * FROM categories ORDER BY name ASC");
$stmt_cat->execute();
$categorias = $stmt_cat->fetchAll();

// Processa o formulário de atualização
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $titulo = trim($_POST['titulo'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $category_id = isset($_POST['categoria']) ? (int)$_POST['categoria'] : ($video['category_id'] ?? 1);

    if (empty($titulo)) {
        $erro = "O título não pode estar vazio!";
    } else {
        $update_query = "UPDATE videos SET title = ?, description = ?, category_id = ? WHERE id = ?";
        $update_stmt = $pdo->prepare($update_query);

        if ($update_stmt->execute([$titulo, $descricao, $category_id, $video_id])) {
            header("Location: index.php?sucesso=video_atualizado");
            exit;
        } else {
            $erro = "Erro ao atualizar vídeo.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>House Edu - Editar Vídeo</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=3.0">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <style>
        body { background-color: var(--bg-main) !important; font-family: 'Outfit', sans-serif; }
        .edit-page {
            max-width: 1100px;
            margin: 120px auto 40px;
            padding: 0 24px;
            display: block !important; /* Overrides style.css main grid */
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
        }
        .page-header h1 {
            font-size: 28px;
            font-weight: 800;
            color: var(--text-main);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .btn-back {
            background: white;
            color: var(--text-main);
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid #E2E8F0;
            transition: all 0.2s;
        }
        .btn-back:hover {
            background: #F8FAFC;
            border-color: #CBD5E1;
            transform: translateY(-2px);
        }

        .edit-grid {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 32px;
        }

        .form-panel {
            background: white;
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid rgba(0, 74, 173, 0.08);
        }

        .preview-panel {
            background: white;
            border-radius: 24px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            border: 1px solid rgba(0, 74, 173, 0.08);
            height: fit-content;
            position: sticky;
            top: 100px;
        }

        .form-group { margin-bottom: 24px; }
        .form-label {
            display: block;
            font-weight: 700;
            color: var(--text-main);
            margin-bottom: 8px;
            font-size: 15px;
        }
        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #E2E8F0;
            border-radius: 14px;
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            color: var(--text-main);
            transition: all 0.3s;
            background: #F8FAFC;
        }
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(0, 74, 173, 0.1);
        }
        .form-hint {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            color: #64748B;
            font-weight: 500;
        }

        .video-player-box {
            width: 100%;
            aspect-ratio: 16/9;
            border-radius: 16px;
            overflow: hidden;
            background: #000;
            margin-bottom: 20px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.1);
        }
        .video-player-box video {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        
        .video-meta {
            background: #F8FAFC;
            border-radius: 16px;
            padding: 16px;
            border: 1px solid #E2E8F0;
        }
        .meta-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed #CBD5E1;
        }
        .meta-item:last-child { border-bottom: none; }
        .meta-label { color: #64748B; font-size: 13px; font-weight: 600; }
        .meta-value { color: var(--text-main); font-size: 14px; font-weight: 700; }

        .form-actions {
            display: flex;
            gap: 16px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #E2E8F0;
        }
        .btn-save {
            flex: 1;
            background: linear-gradient(135deg, var(--primary) 0%, #0066FF 100%);
            color: white;
            padding: 16px;
            border-radius: 14px;
            font-weight: 700;
            font-size: 16px;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(0, 74, 173, 0.2);
            font-family: 'Outfit', sans-serif;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 74, 173, 0.3);
        }

        @media (max-width: 900px) {
            .edit-grid { grid-template-columns: 1fr; }
            .preview-panel { position: static; }
        }
    </style>
</head>
<body>
    <div class="navegacao">
        <div class="logo">
            <a href="../index.php">
                <div style="width: 36px; height: 36px; background: linear-gradient(135deg, #004AAD, #0EA5A0); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white; font-size: 16px;"><i data-lucide="graduation-cap" class="icon-sm"></i></div>
                <span>House Edu.</span>
            </a>
        </div>
    </div>

    <main class="edit-page">
        <div class="page-header">
            <h1>
                <div style="background: rgba(0,74,173,0.1); width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; color: var(--primary);">
                    <i data-lucide="edit-3"></i>
                </div>
                Editar Vídeo
            </h1>
            <a href="index.php" class="btn-back"><i data-lucide="arrow-left" style="width: 18px;"></i> Voltar ao Canal</a>
        </div>

        <?php if (isset($erro)): ?>
            <script>
                Swal.fire({ icon: 'error', title: 'Oops...', text: '<?= addslashes($erro) ?>', borderRadius: '16px' });
            </script>
        <?php endif; ?>

        <form method="POST" class="edit-grid" id="editForm">
            <!-- Coluna 1: Formulário -->
            <div class="form-panel">
                <div class="form-group">
                    <label for="titulo" class="form-label">Título da Aula</label>
                    <input type="text" id="titulo" name="titulo" class="form-input" value="<?= htmlspecialchars($video['title']) ?>" required maxlength="255" placeholder="Ex: Introdução à Programação">
                    <span class="form-hint">Seja claro e descritivo. Máximo de 255 caracteres.</span>
                </div>

                <div class="form-group">
                    <label for="descricao" class="form-label">Descrição do Conteúdo</label>
                    <textarea id="descricao" name="descricao" class="form-input" rows="8" maxlength="1000" placeholder="O que os alunos vão aprender nesta aula?"><?= htmlspecialchars($video['description']) ?></textarea>
                    <span class="form-hint">Detalhe os tópicos abordados. Máximo de 1000 caracteres.</span>
                </div>

                <div class="form-group">
                    <label for="categoria" class="form-label">Categoria (Disciplina)</label>
                    <select id="categoria" name="categoria" class="form-input" required>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($video['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="form-hint">Ajuda os alunos a encontrarem sua aula mais rapidamente.</span>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-save">
                        <i data-lucide="save"></i> Salvar Alterações
                    </button>
                </div>
            </div>

            <!-- Coluna 2: Preview -->
            <div class="preview-panel">
                <div class="video-player-box">
                    <video controls controlsList="nodownload">
                        <source src="../Post/<?= htmlspecialchars($video['video_path']) ?>">
                    </video>
                </div>
                
                <h3 style="font-size: 16px; font-weight: 800; color: var(--text-main); margin-bottom: 16px;">Detalhes do Arquivo</h3>
                
                <div class="video-meta">
                    <div class="meta-item">
                        <span class="meta-label">Status</span>
                        <span class="meta-value">
                            <?php if($video['status'] == 'approved'): ?>
                                <span style="background: #DEF7EC; color: #03543F; padding: 4px 8px; border-radius: 6px; font-size: 12px;"><i data-lucide="check-circle" style="width: 12px; height: 12px; vertical-align: middle;"></i> Aprovado</span>
                            <?php elseif($video['status'] == 'pending'): ?>
                                <span style="background: #FEF08A; color: #713F12; padding: 4px 8px; border-radius: 6px; font-size: 12px;"><i data-lucide="clock" style="width: 12px; height: 12px; vertical-align: middle;"></i> Em Análise</span>
                            <?php else: ?>
                                <span style="background: #FDE8E8; color: #9B1C1C; padding: 4px 8px; border-radius: 6px; font-size: 12px;"><i data-lucide="x-circle" style="width: 12px; height: 12px; vertical-align: middle;"></i> Recusado</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Data de Envio</span>
                        <span class="meta-value"><?= date('d/m/Y H:i', strtotime($video['created_at'])) ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">Visualizações</span>
                        <span class="meta-value"><?= number_format($video['views'] ?? 0, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
        
        // Confirmar antes de sair se houver alterações
        let hasChanges = false;
        const form = document.getElementById('editForm');
        const inputs = form.querySelectorAll('input, textarea, select');
        
        inputs.forEach(input => {
            input.addEventListener('change', () => hasChanges = true);
        });

        document.querySelector('.btn-back').addEventListener('click', function(e) {
            if (hasChanges) {
                e.preventDefault();
                const url = this.href;
                Swal.fire({
                    title: 'Descartar alterações?',
                    text: 'Você tem modificações não salvas.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#E11D48',
                    cancelButtonColor: '#94A3B8',
                    confirmButtonText: 'Sim, sair',
                    cancelButtonText: 'Continuar editando',
                    borderRadius: '16px'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = url;
                    }
                });
            }
        });
    </script>
</body>
</html>
