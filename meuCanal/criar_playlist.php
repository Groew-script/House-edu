<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

// Se tem canal (opcional no novo modelo, mas ajuda)
$stmt_c = $pdo->prepare("SELECT id FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$canal = $stmt_c->fetch();
$canal_id = $canal ? $canal['id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO playlists (user_id, channel_id, name, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $canal_id, $name, $description]);
        header("Location: playlists.php?sucesso=playlist_criada");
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
    <link rel="stylesheet" href="meuCanal.css?v=7.6">
    <?php include '../includes/theme_loader.php'; ?>
    <script src="../assets/js/lucide.min.js"></script>
    <title>Criar Playlist - House Edu</title>
    <style>
        .create-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 48px;
            align-items: start;
        }
        @media (max-width: 900px) {
            .create-grid {
                grid-template-columns: 1fr;
            }
        }
        .btn-voltar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            text-decoration: none;
            font-weight: 700;
            background: white;
            padding: 10px 20px;
            border-radius: 20px;
            border: 1px solid #E0E5F2;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            font-size: 14px;
        }
        .btn-voltar:hover {
            color: var(--primary);
            border-color: var(--primary);
            background: #F4F7FE;
            transform: translateX(-4px);
        }

        [data-theme="dark"] .btn-voltar {
            background: transparent;
            border-color: rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
        }
        [data-theme="dark"] .btn-voltar:hover {
            background: rgba(255, 255, 255, 0.05);
            color: #60A5FA;
        }
        [data-theme="dark"] .course-intro h1 {
            color: #F1F5F9 !important;
        }
        [data-theme="dark"] .course-intro p {
            color: #94A3B8 !important;
        }
        [data-theme="dark"] .help-card {
            background: #0B1121 !important;
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
        }
        [data-theme="dark"] .help-card h4 {
            color: #F1F5F9 !important;
        }
        [data-theme="dark"] .help-card ul {
            color: #94A3B8 !important;
        }
        [data-theme="dark"] .form-card {
            background: #0F172A !important;
            border: 1px solid rgba(255, 255, 255, 0.05) !important;
            box-shadow: 0 4px 24px rgba(0,0,0,0.5) !important;
        }
        [data-theme="dark"] .form-group label {
            color: #F1F5F9 !important;
        }
        [data-theme="dark"] .form-input {
            background: #0B1121 !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
            color: #F1F5F9 !important;
        }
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
            <!-- Lado Esquerdo: Textos motivacionais / Ajuda -->
            <div class="course-intro">
                <div style="width: 64px; height: 64px; background: linear-gradient(135deg, #0EA5A0, #004AAD); border-radius: 18px; display: flex; align-items: center; justify-content: center; color: white; margin-bottom: 24px; box-shadow: 0 12px 24px rgba(14,165,160,0.25);">
                    <i data-lucide="list-video" style="width: 32px; height: 32px;"></i>
                </div>
                <h1 class="page-title" style="font-size: 42px; font-weight: 900; line-height: 1.1; margin-bottom: 20px; color: #0D1B2A; letter-spacing: -1px;">
                    Crie sua nova Playlist
                </h1>
                <p class="page-desc" style="font-size: 16px; color: var(--text-muted); line-height: 1.7; margin-bottom: 40px;">
                    Agrupe seus vídeos favoritos ou crie uma série sequencial de conteúdos para facilitar o acesso de quem acompanha o seu perfil.
                </p>
                <div class="help-card" style="background: white; border: 1px solid #E0E5F2; padding: 28px; border-radius: 20px;">
                    <h4 style="font-weight: 800; margin-bottom: 16px; color: #0D1B2A; display: flex; align-items: center; gap: 10px; font-size: 16px;">
                        <i data-lucide="sparkles" style="color: #F59E0B; width: 20px;"></i> Ideias de Playlists
                    </h4>
                    <ul style="list-style: none; padding: 0; margin: 0; color: var(--text-muted); font-size: 14px; display: flex; flex-direction: column; gap: 16px; line-height: 1.5;">
                        <li style="display: flex; gap: 10px; align-items: flex-start;"><i data-lucide="check-circle" style="width: 18px; color: #0EA5A0; flex-shrink: 0; margin-top: 1px;"></i> Agrupar vídeos de um mesmo tema ou viagem.</li>
                        <li style="display: flex; gap: 10px; align-items: flex-start;"><i data-lucide="check-circle" style="width: 18px; color: #0EA5A0; flex-shrink: 0; margin-top: 1px;"></i> Salvar seus tutoriais favoritos para ver depois.</li>
                        <li style="display: flex; gap: 10px; align-items: flex-start;"><i data-lucide="check-circle" style="width: 18px; color: #0EA5A0; flex-shrink: 0; margin-top: 1px;"></i> Criar o seu acervo pessoal de vídeos educativos.</li>
                    </ul>
                </div>
            </div>

            <!-- Lado Direito: O Formulário -->
            <section class="card-content form-card" style="background: white; padding: 48px; border-radius: 28px; box-shadow: 0 12px 48px rgba(0,0,0,0.06); border: 1px solid #F1F5F9;">
                <?php if(isset($erro)): ?>
                    <div style="background: #FEE2E2; color: #991B1B; padding: 16px; border-radius: 12px; margin-bottom: 24px; font-weight: 600;">
                        <?= htmlspecialchars($erro) ?>
                    </div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group" style="margin-bottom: 28px;">
                        <label style="display: block; font-size: 14px; font-weight: 800; margin-bottom: 10px;" class="form-label">Nome da Playlist</label>
                        <input type="text" name="name" required placeholder="Ex: Melhores Dicas de Finanças" class="form-input"
                            style="width: 100%; padding: 18px; border-radius: 14px; border: 2px solid var(--border-light, #E0E5F2); font-family: 'Outfit', sans-serif; font-size: 15px; outline: none; transition: 0.3s; background: transparent;"
                            onfocus="this.style.borderColor='var(--primary, #0EA5A0)';" 
                            onblur="this.style.borderColor='var(--border-light, #E0E5F2)';">
                    </div>

                    <div class="form-group" style="margin-bottom: 40px;">
                        <label style="display: block; font-size: 14px; font-weight: 800; margin-bottom: 10px;" class="form-label">Descrição (Opcional)</label>
                        <textarea name="description" placeholder="Descreva sobre o que é esta lista..." class="form-input"
                            style="width: 100%; padding: 18px; border-radius: 14px; border: 2px solid var(--border-light, #E0E5F2); font-family: 'Outfit', sans-serif; font-size: 15px; height: 160px; resize: none; outline: none; transition: 0.3s; background: transparent;"
                            onfocus="this.style.borderColor='var(--primary, #0EA5A0)';" 
                            onblur="this.style.borderColor='var(--border-light, #E0E5F2)';"></textarea>
                    </div>

                    <button type="submit" style="width: 100%; padding: 20px; font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 16px; border-radius: 14px; background: linear-gradient(135deg, #0EA5A0, #004AAD); color: white; border: none; cursor: pointer; transition: 0.3s; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 8px 24px rgba(14,165,160,0.3);"
                        onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 12px 28px rgba(14,165,160,0.4)';" 
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 8px 24px rgba(14,165,160,0.3)';">
                        Criar Playlist <i data-lucide="check" style="width: 20px;"></i>
                    </button>
                </form>
            </section>
        </div>
    </main>

    <script>if (typeof lucide !== 'undefined') { lucide.createIcons(); }</script>
</body>
</html>
