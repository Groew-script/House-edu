<?php
require_once "../includes/db.php";
startSecureSession($pdo);

header('Content-Type: application/json');

if (!isset($_SESSION['utilizador'])) {
    echo json_encode(['success' => false, 'error' => 'Não autenticado']);
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$video_id = isset($_POST['video_id']) ? (int)$_POST['video_id'] : 0;
$position = isset($_POST['position']) ? (int)$_POST['position'] : 0;
$status = isset($_POST['status']) ? $_POST['status'] : 'watching';

if ($video_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'ID de vídeo inválido']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO user_progress (user_id, video_id, last_position, status) 
                           VALUES (?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE 
                           last_position = VALUES(last_position), 
                           status = IF(status = 'completed', 'completed', VALUES(status)),
                           updated_at = CURRENT_TIMESTAMP");
    
    if ($stmt->execute([$user_id, $video_id, $position, $status])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Erro ao salvar progresso']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
