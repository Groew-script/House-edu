<?php
require_once "../includes/db.php";
startSecureSession();

header('Content-Type: application/json');

if (!isset($_SESSION['utilizador'])) {
    echo json_encode(['success' => false, 'message' => 'Não autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $video_id = isset($_POST['video_id']) ? (int)$_POST['video_id'] : null;
    $type = isset($_POST['tipo']) ? $_POST['tipo'] : null;
    $user_id = $_SESSION['utilizador']['ID'];

    if (!$video_id || !in_array($type, ['like', 'dislike'])) {
        echo json_encode(['success' => false, 'message' => 'Parâmetros inválidos']);
        exit;
    }

    // Não permite que o dono dê like/dislike no próprio vídeo
    $stmt_owner = $pdo->prepare("SELECT user_id FROM videos WHERE id = ? LIMIT 1");
    $stmt_owner->execute([$video_id]);
    $owner = $stmt_owner->fetch();
    if ($owner && (int)$owner['user_id'] === $user_id) {
        echo json_encode(['success' => false, 'message' => 'Não é possível reagir ao próprio vídeo']);
        exit;
    }

    try {
        // 1. Remove reaction of opposite type
        $opposite_type = ($type == 'like') ? 'dislike' : 'like';
        $stmtDelOpp = $pdo->prepare("DELETE FROM reactions WHERE video_id = ? AND user_id = ? AND type = ?");
        $stmtDelOpp->execute([$video_id, $user_id, $opposite_type]);

        // 2. Check if reaction of same type exists
        $stmtCheck = $pdo->prepare("SELECT id FROM reactions WHERE video_id = ? AND user_id = ? AND type = ?");
        $stmtCheck->execute([$video_id, $user_id, $type]);
        $exists = $stmtCheck->fetch();

        if ($exists) {
            // Remove it (toggle off)
            $stmtDel = $pdo->prepare("DELETE FROM reactions WHERE video_id = ? AND user_id = ? AND type = ?");
            $stmtDel->execute([$video_id, $user_id, $type]);
            $message = 'Voto removido';
        } else {
            // Add it (toggle on)
            $stmtIns = $pdo->prepare("INSERT INTO reactions (video_id, user_id, type) VALUES (?, ?, ?)");
            $stmtIns->execute([$video_id, $user_id, $type]);
            $message = 'Voto registrado';
        }

        // 3. Get updated counts
        $stmtCounts = $pdo->prepare("SELECT type, COUNT(*) AS total FROM reactions WHERE video_id = ? GROUP BY type");
        $stmtCounts->execute([$video_id]);
        $rows = $stmtCounts->fetchAll();
        
        $likes = 0;
        $dislikes = 0;
        foreach ($rows as $row) {
            if ($row['type'] === 'like') $likes = (int)$row['total'];
            if ($row['type'] === 'dislike') $dislikes = (int)$row['total'];
        }

        echo json_encode(['success' => true, 'message' => $message, 'likes' => $likes, 'dislikes' => $dislikes]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Erro no banco de dados: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
}
?>

