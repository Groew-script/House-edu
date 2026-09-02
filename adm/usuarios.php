<?php
require_once "../includes/db.php";
startSecureSession($pdo);
require_once "../csrf.php";

if (!isset($_SESSION['utilizador']) || $_SESSION['utilizador']['role_id'] != 1) {
    header("Location: ../adm-login/");
    exit;
}

try {
    // Busca estatísticas
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role_id != 1")->fetchColumn();
    $totalActive = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND role_id != 1")->fetchColumn();

    // Busca apenas usuários e criadores (exclui administradores nível 1)
    $stmt = $pdo->query("SELECT u.*, r.name as role_name FROM users u INNER JOIN roles r ON u.role_id = r.id WHERE u.role_id != 1 ORDER BY u.id DESC");
    $usuarios = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Erro no banco de dados: " . $e->getMessage());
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
    <link rel="stylesheet" href="inteAdm.css">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <title>Gerenciar Usuários - House Edu</title>
    <style>
        .card-stats-users {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 74, 173, 0.05);
            border: 1px solid rgba(226, 232, 240, 0.8);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 74, 173, 0.1);
            border-color: rgba(0, 74, 173, 0.2);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, rgba(0, 74, 173, 0.1) 0%, rgba(0, 74, 173, 0.05) 100%);
            color: var(--primary);
            box-shadow: inset 0 2px 4px rgba(255, 255, 255, 0.5);
        }
        .stat-info h3 { font-size: 15px; color: #64748B; margin: 0 0 8px 0; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-info p { font-size: 32px; font-weight: 800; color: #1B2559; margin: 0; line-height: 1; }
        
        .user-table-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 24px;
            padding: 0;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.03);
            border: 1px solid #E2E8F0;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }
        .table-header {
            padding: 24px 30px;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(248, 250, 252, 0.5);
        }
        .table-title {
            font-size: 18px;
            font-weight: 700;
            color: #1B2559;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .search-box {
            display: flex;
            align-items: center;
            background: white;
            border: 1px solid #E2E8F0;
            border-radius: 12px;
            padding: 8px 16px;
            width: 300px;
            transition: all 0.3s ease;
        }
        .search-box:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 74, 173, 0.1);
        }
        .search-box input {
            border: none;
            outline: none;
            background: transparent;
            padding: 4px 8px;
            width: 100%;
            font-family: 'Outfit', sans-serif;
            color: #1B2559;
        }
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th { 
            padding: 16px 30px; 
            text-align: left; 
            color: #64748B; 
            font-size: 12px; 
            font-weight: 700;
            text-transform: uppercase; 
            letter-spacing: 1px; 
            border-bottom: 1px solid #E2E8F0;
            background: rgba(248, 250, 252, 0.8);
        }
        td { 
            padding: 20px 30px; 
            border-bottom: 1px solid #F1F5F9; 
            color: #1B2559; 
            font-weight: 500; 
            font-size: 14px;
            transition: background 0.2s ease;
        }
        tr:hover td { background: rgba(248, 250, 252, 0.5); }
        tr:last-child td { border-bottom: none; }
        
        .user-cell { display: flex; align-items: center; gap: 12px; }
        .user-avatar { 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            background: linear-gradient(135deg, var(--primary), #4A90E2); 
            color: white; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 700; 
            font-size: 14px;
            box-shadow: 0 4px 10px rgba(0, 74, 173, 0.2);
        }
        
        .badge-nivel { 
            background: rgba(0, 74, 173, 0.1); 
            color: var(--primary); 
            padding: 6px 14px; 
            border-radius: 20px; 
            font-size: 12px; 
            font-weight: 700;
            display: inline-block;
        }
        .status-active { color: #10B981; display: flex; align-items: center; gap: 6px; font-weight: 600; background: rgba(16, 185, 129, 0.1); padding: 6px 14px; border-radius: 20px; width: fit-content; }
        .status-inactive { color: #EF4444; display: flex; align-items: center; gap: 6px; font-weight: 600; background: rgba(239, 68, 68, 0.1); padding: 6px 14px; border-radius: 20px; width: fit-content; }
        
        .btn-action { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 12px; text-decoration: none; font-size: 13px; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
        .btn-view { background: white; color: var(--primary); border: 1px solid rgba(0, 74, 173, 0.2); }
        .btn-view:hover { background: var(--primary); color: white; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 74, 173, 0.2); }
        .btn-delete { background: white; color: #EF4444; border: 1px solid rgba(239, 68, 68, 0.2); }
        .btn-delete:hover { background: #EF4444; color: white; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2); }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .page-title {
            font-size: 28px;
            font-weight: 800;
            color: #1B2559;
            margin: 0;
            letter-spacing: -0.5px;
        }
    </style>
</head>
<body>
<?php include 'sidebar.php'; ?>

    <main class="caixasgeral">
        <div class="page-header">
            <h1 class="page-title">Gestão de Usuários</h1>
        </div>

        <div class="card-stats-users">
            <div class="stat-card">
                <div class="stat-icon"><i data-lucide="users" style="width: 28px; height: 28px;"></i></div>
                <div class="stat-info">
                    <h3>Total de Usuários</h3>
                    <p><?= $totalUsers ?></p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(16, 185, 129, 0.05) 100%); color: #10B981;"><i data-lucide="user-check" style="width: 28px; height: 28px;"></i></div>
                <div class="stat-info">
                    <h3>Usuários Ativos</h3>
                    <p><?= $totalActive ?></p>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div style="background: #E0E5F2; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 700; color: var(--primary);">
                <?php
                    if ($_GET['msg'] == 'sucesso')    echo '<i data-lucide="check-circle" class="icon-sm"></i> Usuário excluído com sucesso!';
                    if ($_GET['msg'] == 'atualizado') echo '<i data-lucide="check-circle" class="icon-sm"></i> Dados atualizados com sucesso!';
                    if ($_GET['msg'] == 'negado')     echo '<i data-lucide="x-circle" class="icon-sm"></i> Ação negada!';
                    if ($_GET['msg'] == 'erro')       echo '<i data-lucide="x-circle" class="icon-sm"></i> Ocorreu um erro.';
                ?>
            </div>
        <?php endif; ?>

        <div class="user-table-container">
            <div class="table-header">
                <h2 class="table-title"><i data-lucide="list"></i> Lista de Alunos e Criadores</h2>
                <div class="search-box">
                    <i data-lucide="search" style="color: #64748B; width: 18px; height: 18px;"></i>
                    <input type="text" id="searchInput" placeholder="Buscar por nome ou email..." onkeyup="filterTable()">
                </div>
            </div>
            <table id="usersTable">
                <thead>
                    <tr>
                        <th>Usuário</th>
                        <th>Nível de Acesso</th>
                        <th>Status</th>
                        <th style="text-align: right;">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td>
                            <div class="user-cell">
                                <div class="user-avatar">
                                    <?= strtoupper(substr($u['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight: 700; color: #1B2559;"><?= htmlspecialchars($u['name']) ?></div>
                                    <div style="font-size: 13px; color: #64748B; margin-top: 2px;"><?= htmlspecialchars($u['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><span class="badge-nivel"><?= $u['role_name'] ?></span></td>
                        <td>
                            <?php if ($u['status'] === 'active'): ?>
                                <span class="status-active"><i data-lucide="check-circle" style="width: 14px;"></i> Ativo</span>
                            <?php else: ?>
                                <span class="status-inactive"><i data-lucide="x-circle" style="width: 14px;"></i> <?= ucfirst($u['status']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                <a href="ver_usuario.php?id=<?= $u['id'] ?>" class="btn-action btn-view"><i data-lucide="eye" style="width: 16px;"></i> Detalhes</a>
                                <form method="POST" action="deletar_usuario.php" style="display: inline;" onsubmit="return confirmDelete(event, this)">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" class="btn-action btn-delete" title="Excluir"><i data-lucide="trash-2" style="width: 16px;"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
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

        function confirmDelete(e, form) {
            e.preventDefault();
            Swal.fire({
                title: 'Tem certeza?',
                text: "Esta ação não pode ser desfeita!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Sim, excluir!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        }

        function filterTable() {
            let input = document.getElementById("searchInput");
            let filter = input.value.toLowerCase();
            let table = document.getElementById("usersTable");
            let tr = table.getElementsByTagName("tr");

            for (let i = 1; i < tr.length; i++) {
                let nameCell = tr[i].getElementsByTagName("td")[0];
                if (nameCell) {
                    let textValue = nameCell.textContent || nameCell.innerText;
                    if (textValue.toLowerCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }

        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>
