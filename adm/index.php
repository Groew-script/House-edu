<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

// Safe query helpers using PDO
function fetchCount($pdo, $query, $params = []) {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return (int)($row['total'] ?? 0);
}

// Queries do painel administrativo
$totalPosts = fetchCount($pdo, "SELECT COUNT(*) as total FROM videos WHERE status = 'approved'");
$totalComent = fetchCount($pdo, "SELECT COUNT(*) as total FROM comments");
$usuariosOnline = fetchCount($pdo, "SELECT COUNT(*) as total FROM users WHERE status = 'active' AND last_access >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) AND role_id != 1");
$postsExcluidos = fetchCount($pdo, "SELECT COUNT(*) as total FROM videos WHERE status = 'rejected'");
$usersExcluidos = fetchCount($pdo, "SELECT COUNT(*) as total FROM users WHERE status = 'suspended'");
$totalPendentes = fetchCount($pdo, "SELECT COUNT(*) as total FROM videos WHERE status = 'pending'");

$stmtLogs = $pdo->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 10");
$logs = $stmtLogs->fetchAll();

// Verifica se o admin já tem um canal criado no sistema
$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$_SESSION['utilizador']['ID']]);
$meu_canal = $stmt_c->fetch();
?> 

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="inteAdm.css">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <title>House Edu - Admin Dashboard</title>
</head>
<body> 
<?php include 'sidebar.php'; ?>

    <main class="caixasgeral">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Dashboard Principal</h1>
            <div style="display: flex; gap: 12px;">
                <a href="../index.php" class="btn-primary" style="display: flex; align-items: center; gap: 8px; background: #64748B; padding: 10px 20px; border-radius: 12px; color: white; text-decoration: none; font-weight: 700; font-size: 14px;">
                    <i data-lucide="external-link" style="width: 18px;"></i> Ver Sistema
                </a>
                <?php if ($meu_canal): ?>
                    <a href="../Post/index.php" class="btn-primary" style="display: flex; align-items: center; gap: 8px; background: var(--primary); padding: 10px 20px; border-radius: 12px; color: white; text-decoration: none; font-weight: 700; font-size: 14px;">
                        <i data-lucide="plus-circle" style="width: 18px;"></i> Publicar Conteúdo
                    </a>
                <?php else: ?>
                    <a href="javascript:void(0)" onclick="Swal.fire({title:'Sem Canal', text:'Para publicares um vídeo, precisas primeiro de criar o teu Canal.', icon:'warning', confirmButtonText:'Criar Canal agora', confirmButtonColor:'#004AAD'}).then((r) => { if(r.isConfirmed) window.location.href='../index.php'; })" class="btn-primary" style="display: flex; align-items: center; gap: 8px; background: var(--primary); padding: 10px 20px; border-radius: 12px; color: white; text-decoration: none; font-weight: 700; font-size: 14px;">
                        <i data-lucide="plus-circle" style="width: 18px;"></i> Publicar Conteúdo
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid-stats" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
            <div class="box-stat">
                <span class="stat-label">Vídeos Ativos</span>
                <span class="stat-value" id="stat-totalPosts"><?= $totalPosts ?></span>
                <span class="stat-footer" style="color: #4CAF50;"><i data-lucide="play" style="width: 14px;"></i> No ar</span>
            </div>
            
            <div class="box-stat">
                <span class="stat-label">Comentários</span>
                <span class="stat-value" id="stat-totalComent"><?= $totalComent ?></span>
                <span class="stat-footer" style="color: #FF9800;"><i data-lucide="message-circle" style="width: 14px;"></i> Interações</span>
            </div>

            <div class="box-stat">
                <span class="stat-label">Usuários Online</span>
                <span class="stat-value" id="stat-usuariosOnline"><?= $usuariosOnline ?></span>
                <span class="stat-footer" style="color: #2196F3;"><i data-lucide="activity" style="width: 14px;"></i> Logados agora</span>
            </div>

            <div class="box-stat">
                <span class="stat-label">Pendentes</span>
                <span class="stat-value" id="stat-totalPendentes"><?= $totalPendentes ?></span>
                <span class="stat-footer" style="color: #EF4444;"><i data-lucide="clock" style="width: 14px;"></i> Para verificar</span>
            </div>

            <div class="box-stat">
                <span class="stat-label">Vídeos Recusados</span>
                <span class="stat-value" id="stat-postsExcluidos"><?= $postsExcluidos ?></span>
                <span class="stat-footer" style="color: #64748B;"><i data-lucide="slash" style="width: 14px;"></i> Bloqueados</span>
            </div>

            <div class="box-stat">
                <span class="stat-label">Usuários Suspensos</span>
                <span class="stat-value" id="stat-usersExcluidos"><?= $usersExcluidos ?></span>
                <span class="stat-footer" style="color: #64748B;"><i data-lucide="user-x" style="width: 14px;"></i> Bloqueados</span>
            </div>
        </div>
    </main>
    <script>
        function confirmarSair(url) {
            Swal.fire({
                title: 'Encerrar Sessão?',
                text: "Deseja realmente sair do painel administrativo?",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#004AAD',
                cancelButtonColor: '#ef4444',
                confirmButtonText: 'Sim, sair!',
                cancelButtonText: 'Não, cancelar',
                borderRadius: '20px'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            })
        }

        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>