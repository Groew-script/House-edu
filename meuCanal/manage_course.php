<?php
require_once "../includes/db.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['utilizador']['ID'];

// Validação de posse do curso
$stmt = $pdo->prepare("SELECT c.*, ch.user_id as creator_id FROM courses c 
                       JOIN channels ch ON c.channel_id = ch.id 
                       WHERE c.id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course || $course['creator_id'] != $user_id) {
    header("Location: courses.php");
    exit;
}

// Busca módulos e aulas
$stmt_m = $pdo->prepare("SELECT * FROM modules WHERE course_id = ? ORDER BY order_index ASC");
$stmt_m->execute([$course_id]);
$modules = $stmt_m->fetchAll();

// Busca vídeos disponíveis do canal que não são do curso ainda (opcional, ou todos)
$stmt_v = $pdo->prepare("SELECT * FROM videos WHERE channel_id = ? AND status = 'approved' ORDER BY title ASC");
$stmt_v->execute([$course['channel_id']]);
$available_videos = $stmt_v->fetchAll();

// Processamento de ações (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_module') {
            $title = trim($_POST['module_title']);
            $stmt_am = $pdo->prepare("INSERT INTO modules (course_id, title, order_index) VALUES (?, ?, (SELECT COALESCE(MAX(order_index), 0) + 1 FROM modules m2 WHERE m2.course_id = ?))");
            $stmt_am->execute([$course_id, $title, $course_id]);
            header("Location: manage_course.php?id=" . $course_id);
            exit;
        }
        if ($_POST['action'] === 'add_lesson') {
            $module_id = (int)$_POST['module_id'];
            $video_id = (int)$_POST['video_id'];
            $lesson_title = trim($_POST['lesson_title']);
            $stmt_al = $pdo->prepare("INSERT INTO lessons (module_id, video_id, title, order_index) VALUES (?, ?, ?, (SELECT COALESCE(MAX(order_index), 0) + 1 FROM lessons l2 WHERE l2.module_id = ?))");
            $stmt_al->execute([$module_id, $video_id, $lesson_title, $module_id]);
            header("Location: manage_course.php?id=" . $course_id);
            exit;
        }
    }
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
    <link rel="stylesheet" href="../style.css?v=2.5">
    <link rel="stylesheet" href="meuCanal.css?v=7.4">
    <script src="../assets/js/lucide.min.js"></script>
    <title>Gerenciar Curso - <?= htmlspecialchars($course['title']) ?></title>
    <style>
        .module-card { background: white; border-radius: 20px; padding: 24px; margin-bottom: 24px; border: 1px solid #E0E5F2; }
        .lesson-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; background: #F8FAFC; border-radius: 12px; margin-bottom: 8px; border: 1px solid #E2E8F0; }
        .btn-mini { padding: 8px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; border: none; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(5px); }
    </style>
</head>
<body>
    <div class="navegacao">
        <div class="logo">
            <a href="../index.php">
                <img src="../ini_elementos_icon.png" alt="Logo" class="main-logo">
                <span>House Edu.</span>
            </a>
        </div>
    </div>

    <main class="canal-container" style="display: block !important; max-width: 1000px; margin: 100px auto 40px;">
        <div style="margin-bottom: 32px;">
            <a href="courses.php" style="display: flex; align-items: center; gap: 8px; color: var(--text-muted); text-decoration: none; font-weight: 700;">
                <i data-lucide="arrow-left"></i> Voltar para Cursos
            </a>
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 16px;">
                <h1><?= htmlspecialchars($course['title']) ?></h1>
                <div style="display: flex; gap: 12px;">
                    <button class="btn-editar-canal" onclick="openModal('modalModule')">+ Adicionar Módulo</button>
                    <button class="btn-primary" style="background: #10B981;"><i data-lucide="rocket" class="icon-sm"></i> Publicar Curso</button>
                </div>
            </div>
        </div>

        <?php if (empty($modules)): ?>
            <div class="empty-state" style="background: white; border: 2px dashed #E0E5F2;">
                <h3>Nenhum módulo criado</h3>
                <p>Adicione seu primeiro módulo para começar a organizar as aulas.</p>
                <button class="btn-primary" style="margin-top: 20px;" onclick="openModal('modalModule')">Criar Primeiro Módulo</button>
            </div>
        <?php else: ?>
            <div class="curriculum-builder">
                <?php foreach ($modules as $m): 
                    $stmt_l = $pdo->prepare("SELECT l.*, v.video_path, v.title as video_title FROM lessons l JOIN videos v ON l.video_id = v.id WHERE l.module_id = ? ORDER BY l.order_index ASC");
                    $stmt_l->execute([$m['id']]);
                    $lessons = $stmt_l->fetchAll();
                ?>
                    <div class="module-card">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h3 style="font-weight: 800; display: flex; align-items: center; gap: 12px;">
                                <i data-lucide="grip-vertical" style="color: #A3AED0; cursor: move;"></i>
                                <?= htmlspecialchars($m['title']) ?>
                            </h3>
                            <button class="btn-mini" style="background: #E0E5F2; color: var(--primary);" onclick="openLessonModal(<?= $m['id'] ?>)">+ Adicionar Aula</button>
                        </div>

                        <div class="lessons-list">
                            <?php foreach ($lessons as $l): ?>
                                <div class="lesson-item">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <i data-lucide="video" style="width: 16px; color: #64748B;"></i>
                                        <span style="font-weight: 700; font-size: 14px;"><?= htmlspecialchars($l['title'] ?: $l['video_title']) ?></span>
                                    </div>
                                    <div style="display: flex; gap: 8px;">
                                        <button class="btn-mini" style="background: transparent;"><i data-lucide="edit-3" style="width: 14px;"></i></button>
                                        <button class="btn-mini" style="background: transparent; color: #EF4444;"><i data-lucide="trash-2" style="width: 14px;"></i></button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            <?php if (empty($lessons)): ?>
                                <p style="text-align: center; color: var(--text-muted); font-size: 13px; padding: 20px;">Nenhuma aula neste módulo.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Modal Adicionar Módulo -->
    <div id="modalModule" class="modal">
        <div class="modal-content" style="background: white; padding: 32px; border-radius: 20px; width: 400px;">
            <h2 style="margin-bottom: 20px;">Novo Módulo</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_module">
                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 700;">Título do Módulo</label>
                    <input type="text" name="module_title" class="form-input" required style="width: 100%;" placeholder="Ex: Fundamentos Básicos">
                </div>
                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" class="btn-primary" style="flex: 1;">Criar</button>
                    <button type="button" class="btn-secondary" onclick="closeModal('modalModule')" style="flex: 1;">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Adicionar Aula -->
    <div id="modalLesson" class="modal">
        <div class="modal-content" style="background: white; padding: 32px; border-radius: 20px; width: 450px;">
            <h2 style="margin-bottom: 20px;">Adicionar Aula</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_lesson">
                <input type="hidden" name="module_id" id="target_module_id">
                
                <div class="form-group" style="margin-bottom: 16px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 700;">Vídeo do Canal</label>
                    <select name="video_id" class="form-input" required style="width: 100%;">
                        <?php foreach ($available_videos as $av): ?>
                            <option value="<?= $av['id'] ?>"><?= htmlspecialchars($av['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label style="display: block; margin-bottom: 8px; font-weight: 700;">Título na Aula (Opcional)</label>
                    <input type="text" name="lesson_title" class="form-input" style="width: 100%;" placeholder="Se vazio, usa o título do vídeo">
                </div>

                <div style="display: flex; gap: 12px; margin-top: 24px;">
                    <button type="submit" class="btn-primary" style="flex: 1;">Adicionar</button>
                    <button type="button" class="btn-secondary" onclick="closeModal('modalLesson')" style="flex: 1;">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
        function openLessonModal(mid) {
            document.getElementById('target_module_id').value = mid;
            openModal('modalLesson');
        }
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }
    </script>
</body>
</html>
