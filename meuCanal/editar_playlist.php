<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: playlists.php");
    exit;
}
$playlist_id = (int)$_GET['id'];

// Busca os dados da playlist
$stmt_check = $pdo->prepare("SELECT * FROM playlists WHERE id = ? AND user_id = ?");
$stmt_check->execute([$playlist_id, $user_id]);
$playlist = $stmt_check->fetch();

if (!$playlist) {
    header("Location: playlists.php?erro=nao_encontrada");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    try {
        $stmt = $pdo->prepare("UPDATE playlists SET name = ?, description = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$name, $description, $playlist_id, $user_id]);
        header("Location: playlists.php?sucesso=playlist_atualizada");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=2.5">
    <link rel="stylesheet" href="meuCanal.css?v=7.4">
    <script src="../assets/js/lucide.min.js"></script>
    <title>Editar Playlist - House Edu</title>
    <style>
        .create-grid { display: grid; grid-template-columns: 1fr 1.2fr; gap: 48px; align-items: start; }
        @media (max-width: 900px) { .create-grid { grid-template-columns: 1fr; } }
        .btn-voltar { display: inline-flex; align-items: center; gap: 8px; color: var(--text-muted); text-decoration: none; font-weight: 700; background: white; padding: 10px 20px; border-radius: 20px; border: 1px solid #E0E5F2; transition: all 0.2s ease; box-shadow: 0 2px 8px rgba(0,0,0,0.02); font-size: 14px; }
        .btn-voltar:hover { color: var(--primary); border-color: var(--primary); background: #F4F7FE; transform: translateX(-4px); }
    </style>
</head>
<body>
    <nav>
        <a class="nav-logo" href="../index.php">
            <img src="../ini_elementos_icon.png" alt="Logo" style="height: 34px; border-radius: 9px; margin-right: -2px;">
            House Edu.
        </a>
        <div class="nav-badge"><?= htmlspecialchars($_SESSION['utilizador']['Nome']) ?></div>
    </nav>

    <main class="canal-container" style="display: block !important; max-width: 1100px; margin: 100px auto 60px; padding: 0 24px;">
        <div style="margin-bottom: 40px;">
            <a href="playlists.php" class="btn-voltar">
                <i data-lucide="arrow-left" style="width: 18px;"></i> Voltar para Playlists
            </a>
        </div>

        <div class="create-grid">
            <div class="course-intro">
                <div style="width: 64px; height: 64px; background: linear-gradient(135deg, #0EA5A0, #004AAD); border-radius: 18px; display: flex; align-items: center; justify-content: center; color: white; margin-bottom: 24px; box-shadow: 0 12px 24px rgba(14,165,160,0.25);">
                    <i data-lucide="edit-3" style="width: 32px; height: 32px;"></i>
                </div>
                <h1 style="font-size: 42px; font-weight: 900; line-height: 1.1; margin-bottom: 20px; color: #0D1B2A; letter-spacing: -1px;">
                    Editar Playlist
                </h1>
                <p style="font-size: 16px; color: var(--text-muted); line-height: 1.7; margin-bottom: 40px;">
                    Atualize as informações da sua playlist para manter seu conteúdo organizado e atrativo para o seu público.
                </p>
            </div>

            <section class="card-content" style="background: white; padding: 48px; border-radius: 28px; box-shadow: 0 12px 48px rgba(0,0,0,0.06); border: 1px solid #F1F5F9;">
                <?php if(isset($erro)): ?>
                    <div style="background: #FEE2E2; color: #991B1B; padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600;">
                        <?= htmlspecialchars($erro) ?>
                    </div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group" style="margin-bottom: 28px;">
                        <label style="display: block; font-size: 14px; font-weight: 800; margin-bottom: 10px; color: #0D1B2A;">Nome da Playlist</label>
                        <input type="text" name="name" required value="<?= htmlspecialchars($playlist['name']) ?>" 
                            style="width: 100%; padding: 18px; border-radius: 14px; border: 2px solid #E0E5F2; font-family: 'Outfit', sans-serif; font-size: 15px; outline: none; transition: 0.3s; color: #0D1B2A;"
                            onfocus="this.style.borderColor='#0EA5A0'; this.style.boxShadow='0 0 0 4px rgba(14,165,160,0.1)';" 
                            onblur="this.style.borderColor='#E0E5F2'; this.style.boxShadow='none';">
                    </div>

                    <div class="form-group" style="margin-bottom: 40px;">
                        <label style="display: block; font-size: 14px; font-weight: 800; margin-bottom: 10px; color: #0D1B2A;">Descrição (Opcional)</label>
                        <textarea name="description"
                            style="width: 100%; padding: 18px; border-radius: 14px; border: 2px solid #E0E5F2; font-family: 'Outfit', sans-serif; font-size: 15px; height: 160px; resize: none; outline: none; transition: 0.3s; color: #0D1B2A;"
                            onfocus="this.style.borderColor='#0EA5A0'; this.style.boxShadow='0 0 0 4px rgba(14,165,160,0.1)';" 
                            onblur="this.style.borderColor='#E0E5F2'; this.style.boxShadow='none';"><?= htmlspecialchars($playlist['description']) ?></textarea>
                    </div>

                    <button type="submit" style="width: 100%; padding: 20px; font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 16px; border-radius: 14px; background: linear-gradient(135deg, #0EA5A0, #004AAD); color: white; border: none; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 8px 24px rgba(14,165,160,0.3);"
                        onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 12px 28px rgba(14,165,160,0.4)';" 
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 24px rgba(14,165,160,0.3)';">
                        Salvar Alterações <i data-lucide="check" style="width: 20px;"></i>
                    </button>
                </form>
            </section>
        </div>
    </main>

    <script>if (typeof lucide !== 'undefined') { lucide.createIcons(); }</script>
</body>
</html>
