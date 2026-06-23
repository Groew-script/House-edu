<?php
require_once "includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: Login/index.php");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$role_id = $_SESSION['utilizador']['role_id'];

// Busca se o usuário tem um canal
$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$meu_canal = $stmt_c->fetch();

// Busca notificações
$stmt_notif = $pdo->prepare("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt_notif->execute([$user_id]);
$notif_count = $stmt_notif->fetch()['total'] ?? 0;

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$cat_id = isset($_GET['cat']) && is_numeric($_GET['cat']) ? (int)$_GET['cat'] : 0;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 12; // 12 vídeos por página
$offset = ($page - 1) * $limit;

// Busca todas as categorias para o filtro
$stmt_all_cats = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categorias_db = $stmt_all_cats->fetchAll();


// Busca vídeos com filtro de categoria e busca
$sql = "SELECT v.*, c.name as channel_name, u.role_id as author_role 
        FROM videos v 
        LEFT JOIN channels c ON v.channel_id = c.id 
        INNER JOIN users u ON v.user_id = u.id
        WHERE v.status = 'approved'";

$params = [];

if ($cat_id > 0) {
    $sql .= " AND v.category_id = ?";
    $params[] = $cat_id;
}


if (!empty($q)) {
    $sql .= " AND (v.title LIKE ? OR v.description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

$sql .= " ORDER BY v.id DESC";

// Conta o total de vídeos para a paginação
$count_sql = str_replace("SELECT v.*, c.name as channel_name, u.role_id as author_role", "SELECT COUNT(v.id) as total", $sql);
$stmt_count = $pdo->prepare($count_sql);
$stmt_count->execute($params);
$total_videos = $stmt_count->fetch()['total'];
$total_pages = ceil($total_videos / $limit);

// Adiciona os limites de paginação à consulta final
$sql .= " LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$dados = $stmt->fetchAll();

function tempoRelativo($data) {
    if (!$data) return "recentemente";
    $d = new DateTime($data); $agora = new DateTime(); $diff = $agora->diff($d);
    if ($diff->y > 0) return "há " . $diff->y . " anos";
    if ($diff->m > 0) return "há " . $diff->m . " meses";
    if ($diff->d > 0) return "há " . $diff->d . " dias";
    return "recentemente";
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=4.0">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <title>House Edu - Plataforma de Capacitação</title>
    <style>
        .verified-badge {
            position: absolute; bottom: 10px; left: 10px;
            background: rgba(0, 74, 173, 0.9); color: white;
            padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700;
            display: flex; align-items: center; gap: 4px; backdrop-filter: blur(4px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .admin-badge { background: #EE5D50; }
        .filter-item { cursor: pointer; transition: 0.3s; }
        .filter-item.active { background: var(--primary); color: white; }

        /* ── Toast de boas-vindas ── */
        #toastBoasVindas {
            position: fixed;
            top: 82px;
            left: 50%;
            transform: translateX(-50%) translateY(-10px);
            background: white;
            border: 1px solid #E0E5F2;
            border-left: 4px solid var(--primary);
            border-radius: 14px;
            padding: 14px 24px 14px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 8px 30px rgba(0, 74, 173, 0.15);
            z-index: 1100;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.4s ease, transform 0.4s ease;
            min-width: 260px;
            max-width: 90vw;
        }
        #toastBoasVindas.show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
        #toastBoasVindas .toast-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #004AAD, #0066FF);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            color: white;
        }
        #toastBoasVindas .toast-text strong {
            display: block;
            font-weight: 800;
            font-size: 14px;
            color: #1B2559;
        }
        #toastBoasVindas .toast-text span {
            font-size: 12px;
            color: #A3AED0;
        }
        #toastBoasVindas .toast-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(90deg, #004AAD, #0066FF);
            border-radius: 0 0 14px 14px;
            width: 100%;
            transform-origin: left;
            animation: shrinkBar 4s linear forwards;
        }
        @keyframes shrinkBar {
            from { transform: scaleX(1); }
            to   { transform: scaleX(0); }
        }
    </style>
</head>
<body>

    <?php if (!isset($_SESSION['show_welcome']) || $_SESSION['show_welcome']): ?>
    <!-- Toast de boas-vindas (aparece e some automaticamente) -->
    <div id="toastBoasVindas">
        <div class="toast-icon">
            <i data-lucide="wave" style="width:18px;height:18px;"></i>
        </div>
        <div class="toast-text">
            <strong>Bem-vindo de volta, <?= htmlspecialchars(explode(' ', $_SESSION['utilizador']['Nome'])[0]) ?>! 👋</strong>
            <span>Pronto para aprender algo novo hoje?</span>
        </div>
        <div class="toast-progress"></div>
    </div>
    <?php $_SESSION['show_welcome'] = false; ?>
    <?php endif; ?>

    <div class="navegacao">
        <div class="logo">
            <a href="javascript:void(0)" id="logoAdminGatilho">
                <img src="ini_elementos_icon.png" alt="Logo" class="main-logo">
                <span>House Edu.</span>
            </a>
        </div>

        
        <form action="index.php" method="GET" class="busca-form">
            <input type="hidden" name="cat" value="<?= $cat_id ?>">

            <div class="busca-container">
                <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="O que você quer aprender hoje?" class="busca">
            </div>
            <button type="submit" class="btn-busca"><i data-lucide="search"></i></button>
        </form>
                
        <aside class="sidebar">

            <?php if ($role_id == 1): ?>
                <a href="adm/index.php" class="btn btn-primary" style="background: #10B981; border-color: #10B981; color: white !important;">
                    <i data-lucide="shield"></i> Painel Admin
                </a>
            <?php endif; ?>

                <?php if ($meu_canal): ?>
                    <a href="meuCanal/index.php" class="btn btn-primary"><i data-lucide="tv"></i> Meu Canal</a>
                <?php else: ?>
                    <button onclick="document.getElementById('modalCanal').style.display='flex'" class="btn btn-primary">
                        <i data-lucide="plus-circle"></i> Criar Canal
                    </button>
                <?php endif; ?>

                <a href="notificacoes/notificacoes.php" class="btn btn-primary">
                    <i data-lucide="bell"></i> Notificações <?= $notif_count > 0 ? "<span class='badge'>$notif_count</span>" : "" ?>
                </a>

                <a href="perfil/index.php" class="btn btn-primary"><i data-lucide="user"></i> Perfil</a>
        </aside>
    </div>

    <div class="filter-bar">
        <div class="filter-item <?= $cat_id == 0 ? 'active' : '' ?>" onclick="window.location.href='index.php?cat=0&q=<?= urlencode($q) ?>'">Todos</div>
        <?php foreach ($categorias_db as $c): ?>
            <div class="filter-item <?= $cat_id == $c['id'] ? 'active' : '' ?>" onclick="window.location.href='index.php?cat=<?= $c['id'] ?>&q=<?= urlencode($q) ?>'"><?= htmlspecialchars($c['name']) ?></div>
        <?php endforeach; ?>
    </div>

    <?php 
    // Busca progresso recente (agora com limite maior, pois será um carrossel horizontal)
    $stmt_recent = $pdo->prepare("SELECT p.*, v.title, v.video_path, c.name as channel_name 
                                 FROM user_progress p 
                                 JOIN videos v ON p.video_id = v.id 
                                 LEFT JOIN channels c ON v.channel_id = c.id
                                 WHERE p.user_id = ? AND p.status = 'watching'
                                 ORDER BY p.updated_at DESC LIMIT 8");
    $stmt_recent->execute([$user_id]);
    $recent_progress = $stmt_recent->fetchAll();

    if ($recent_progress && empty($q) && $cat_id == 0): ?>
        <style>
            .carousel-continuar {
                display: flex;
                gap: 20px;
                overflow-x: auto;
                padding-bottom: 16px;
                scroll-snap-type: x mandatory;
                scrollbar-width: none; /* Firefox */
                -webkit-overflow-scrolling: touch;
            }
            .carousel-continuar::-webkit-scrollbar {
                display: none; /* Chrome/Safari */
            }
            .carousel-card {
                flex: 0 0 300px;
                scroll-snap-align: start;
                background: white;
                padding: 12px;
                border-radius: 16px;
                display: flex;
                gap: 12px;
                cursor: pointer;
                border: 1px solid #E0E5F2;
                transition: 0.3s;
            }
            .carousel-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 8px 24px rgba(0,74,173,0.1);
                border-color: #C7DDF9;
            }
        </style>
        <section style="max-width: 1400px; margin: 156px auto 0; padding: 0 32px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                <h2 style="font-weight: 800; display: flex; align-items: center; gap: 12px;">
                    <i data-lucide="play-circle" style="color: var(--primary);"></i> Continuar Assistindo
                </h2>
                <!-- Espaço futuro para botões de scroll direcional -->
            </div>

            <div class="carousel-continuar">
                <?php foreach ($recent_progress as $rp): ?>
                    <div class="carousel-card" onclick="window.location.href='post.php?id=<?= $rp['video_id'] ?>'">
                        <div style="width: 100px; aspect-ratio: 16/9; background: #000; border-radius: 8px; overflow: hidden; flex-shrink: 0;">
                            <video muted style="width: 100%; height: 100%; object-fit: cover;"><source src="Post/<?= htmlspecialchars($rp['video_path']) ?>"></video>
                        </div>
                        <div style="flex: 1; display: flex; flex-direction: column;">
                            <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 4px; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"><?= htmlspecialchars($rp['title']) ?></h4>
                            <p style="font-size: 11px; color: var(--text-muted); margin-bottom: auto;"><?= htmlspecialchars($rp['channel_name']) ?></p>
                            <div style="height: 4px; background: #E2E8F0; border-radius: 2px; margin-top: 12px; position: relative;">
                                <div style="position: absolute; left: 0; top: 0; height: 100%; background: var(--primary); width: 45%; border-radius: 2px;"></div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>


    <main style="margin-top: <?= ($recent_progress && empty($q) && $cat_id == 0) ? '32px' : '156px' ?>;">

        <?php if (count($dados)): ?>
            <?php foreach ($dados as $linha): ?>
                <div class="contentWrapper" onclick="window.location.href='post.php?id=<?= $linha['id'] ?>'">
                    <div class="cabecalho" style="position: relative;">
                        <video muted preload="none" poster="ini_elementos_icon.png" data-thumb="1" onmouseover="this.play()" onmouseout="this.pause(); this.currentTime=0;">
                            <source src="<?= htmlspecialchars('Post/' . $linha['video_path']) ?>">
                        </video>
                        <div class="verified-badge <?= $linha['author_role'] == 1 ? 'admin-badge' : '' ?>">
                            <i data-lucide="check-circle" style="width: 12px; height: 12px;"></i>
                            <?= $linha['author_role'] == 1 ? 'VERIFICAÇÃO RIGIDA (ADM)' : 'CONTEÚDO VERIFICADO' ?>
                        </div>
                    </div>
                    
                    <div class="detalhes">
                        <div class="info">
                            <h3 class="video-title">
                                <?= htmlspecialchars($linha['title']) ?>
                            </h3>
                            <p class="video-description">
                                <?= htmlspecialchars($linha['description'] ?? 'Conheça mais sobre este conteúdo clicando para assistir agora mesmo.') ?>
                            </p>
                            <div class="video-metrics">
                                <span class="metric-item">
                                    <i data-lucide="eye" style="width: 14px; height: 14px;"></i> <?= number_format($linha['views_count'] ?? 0) ?> views
                                </span>
                                <span class="metric-item">
                                    <i data-lucide="user" style="width: 14px; height: 14px;"></i> <?= htmlspecialchars($linha['channel_name'] ?? 'House Edu') ?>
                                </span>
                                <span class="metric-time">
                                    <?= tempoRelativo($linha['created_at']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
<?php endforeach; ?>
        <?php else: ?>
            <div class="notfound" style="grid-column: 1 / -1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 80px 20px; text-align: center; background: white; border-radius: 24px; border: 1px dashed #CBD5E1; box-shadow: 0 10px 30px rgba(0,74,173,0.02); margin-top: 20px;">
                <div style="width: 80px; height: 80px; background: #F8FAFC; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 24px; color: #94A3B8;">
                    <i data-lucide="search-x" style="width: 40px; height: 40px;"></i>
                </div>
                <h1 style="font-size: 24px; font-weight: 800; color: #1B2559; margin-bottom: 8px;">Nenhum conteúdo encontrado</h1>
                <p style="font-size: 15px; color: #64748B; max-width: 400px; line-height: 1.5;">Tente mudar o termo de pesquisa ou a categoria selecionada para encontrar o que procura.</p>
                <button onclick="window.location.href='index.php'" class="btn btn-primary" style="margin-top: 24px; background: #F1F5F9; color: #1B2559; border: none; font-weight: 700;">Limpar Filtros</button>
            </div>
        <?php endif; ?>

        <?php if ($total_pages > 1): ?>
        <div class="pagination" style="grid-column: 1 / -1; display: flex; justify-content: center; gap: 10px; margin-top: 40px; margin-bottom: 20px;">
            <?php if ($page > 1): ?>
                <a href="index.php?page=<?= $page - 1 ?>&cat=<?= $cat_id ?>&q=<?= urlencode($q) ?>" class="btn btn-primary" style="background: white; color: var(--primary); border: 1px solid var(--primary);"><i data-lucide="chevron-left"></i> Anterior</a>
            <?php endif; ?>
            
            <span style="display: flex; align-items: center; font-weight: 700; color: #64748B; padding: 0 16px;">
                Página <?= $page ?> de <?= $total_pages ?>
            </span>
            
            <?php if ($page < $total_pages): ?>
                <a href="index.php?page=<?= $page + 1 ?>&cat=<?= $cat_id ?>&q=<?= urlencode($q) ?>" class="btn btn-primary" style="background: white; color: var(--primary); border: 1px solid var(--primary);">Próxima <i data-lucide="chevron-right"></i></a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
    </main>

    </div>
    
    <!-- Modal Criar Canal -->
    <div id="modalCanal" class="modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="modal-content" style="background: white; padding: 40px; border-radius: 20px; width: 100%; max-width: 450px; position: relative;">
            <button onclick="document.getElementById('modalCanal').style.display='none'" style="position: absolute; top: 20px; right: 20px; border: none; background: none; cursor: pointer; color: #64748B;"><i data-lucide="x"></i></button>
            <h2 style="font-weight: 800; margin-bottom: 8px;">Comece seu Canal</h2>
            <p style="color: #64748B; margin-bottom: 24px; font-size: 14px;">Compartilhe seu conhecimento com o mundo.</p>
            
            <form action="meuCanal/controlador_canal.php" method="POST" enctype="multipart/form-data">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; font-size: 14px;">Nome do Canal</label>
                    <input type="text" name="nome" placeholder="Ex: Programação Master" required style="width: 100%; padding: 12px 16px; border-radius: 12px; border: 1px solid #E2E8F0; outline: none;">
                </div>
                <div style="margin-bottom: 24px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 8px; font-size: 14px;">Descrição Curta</label>
                    <textarea name="descricao" placeholder="Sobre o que é seu canal?" style="width: 100%; padding: 12px 16px; border-radius: 12px; border: 1px solid #E2E8F0; outline: none; height: 80px; resize: none;"></textarea>
                </div>
                <input type="hidden" name="acao" value="criar">
                <button type="submit" class="btn btn-primary" style="width: 100%; padding: 14px; font-weight: 800;">Criar Agora</button>
            </form>
        </div>
    </div>

    <script>
        function confirmarSair() {
            Swal.fire({
                title: 'Encerrar Sessão?',
                text: "Deseja realmente sair da sua conta?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#004AAD',
                cancelButtonColor: '#EE5D50',
                confirmButtonText: 'Sim, sair!',
                cancelButtonText: 'Não, manter logado'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'Logout/index.php';
                }
            })
        }
        
        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            let modal = document.getElementById('modalCanal');
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        // Gatilho Secreto para Admin (5 cliques no logo)
        let logoClicks = 0;
        let logoTimer;
        const logoGatilho = document.getElementById('logoAdminGatilho');

        if (logoGatilho) {
            logoGatilho.addEventListener('click', (e) => {
                logoClicks++;
                clearTimeout(logoTimer);
                
                if (logoClicks >= 5) {
                    window.location.href = 'adm-login/';
                    logoClicks = 0;
                } else {
                    logoTimer = setTimeout(() => {
                        if (logoClicks === 1) {
                            window.location.href = 'index.php';
                        }
                        logoClicks = 0;
                    }, 400); // 400ms delay para permitir cliques rápidos
                }
            });
        }

        lucide.createIcons();

        // ── Auto-gera thumbnail do 1º frame de cada vídeo (LAZY LOAD) ───────
        (function () {
            const videos = document.querySelectorAll('video[data-thumb="1"]');

            const observer = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const vid = entry.target;
                        
                        // Quando entra na tela, manda carregar os metadados
                        if (vid.preload === 'none') {
                            vid.preload = 'metadata';
                        }

                        // Eventos para capturar o frame assim que os metadados chegarem
                        vid.addEventListener('loadedmetadata', function () {
                            if (!vid.dataset.thumbDone) {
                                vid.currentTime = 0.5;
                            }
                        }, { once: true });

                        vid.addEventListener('seeked', function () {
                            if (vid.dataset.thumbDone) return;
                            vid.dataset.thumbDone = '1';

                            try {
                                const canvas = document.createElement('canvas');
                                canvas.width  = vid.videoWidth  || 320;
                                canvas.height = vid.videoHeight || 180;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(vid, 0, 0, canvas.width, canvas.height);
                                const dataURL = canvas.toDataURL('image/jpeg', 0.85);

                                // Aplica como poster e como fundo de fallback
                                vid.setAttribute('poster', dataURL);
                                vid.parentElement.style.backgroundImage = 'url(' + dataURL + ')';
                                vid.parentElement.style.backgroundSize  = 'cover';
                                vid.parentElement.style.backgroundPosition = 'center';
                            } catch (e) {
                                // Fallback silencioso se cors bloquear
                            }
                        }, { once: true });

                        // Para de observar este vídeo
                        observer.unobserve(vid);
                    }
                });
            }, {
                rootMargin: '100px 0px', // Pre-carrega 100px antes de aparecer na tela
                threshold: 0.1
            });

            videos.forEach(vid => observer.observe(vid));
        })();

        // ── Toast de Boas-vindas Animation ───────
        document.addEventListener('DOMContentLoaded', () => {
            const toast = document.getElementById('toastBoasVindas');
            if (toast) {
                // Mostra o toast com delay suave
                setTimeout(() => {
                    toast.classList.add('show');
                }, 300);

                // Oculta após 4 segundos
                setTimeout(() => {
                    toast.classList.remove('show');
                    setTimeout(() => toast.remove(), 400); // Remove do DOM após sumir
                }, 4300);
            }
        });

    </script>
</body>
</html>