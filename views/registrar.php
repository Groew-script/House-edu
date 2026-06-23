<?php
require_once "../includes/db.php";
startSecureSession($pdo);

header('Content-Type: application/json');

if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['error' => 'id_invalido']);
    exit;
}

$video_id = (int)$_POST['id'];
$user_id = $_SESSION['utilizador']['ID'] ?? 0;
$ip = $_SERVER['REMOTE_ADDR'];

// Não conta visualização do próprio dono do vídeo
if ($user_id) {
    $stmt_owner = $pdo->prepare("SELECT user_id FROM videos WHERE id = ? LIMIT 1");
    $stmt_owner->execute([$video_id]);
    $owner = $stmt_owner->fetch();
    if ($owner && (int)$owner['user_id'] === $user_id) {
        echo json_encode(['success' => true, 'count_incremented' => false, 'reason' => 'owner_view']);
        exit;
    }
}

try {
    // Verifica se já registrou view para este user/ip/post nas últimas 24 horas
    $query_check = "SELECT id FROM video_views 
                   WHERE video_id = ? 
                   AND (user_id = ? OR ip_address = ?) 
                   AND viewed_at > DATE_SUB(NOW(), INTERVAL 1 DAY)
                   LIMIT 1";

    $stmt_check = $pdo->prepare($query_check);
    $stmt_check->execute([$video_id, $user_id, $ip]);

    if (!$stmt_check->fetch()) {
        // É uma visualização única
        $stmt_ins = $pdo->prepare("INSERT INTO video_views (video_id, user_id, ip_address) VALUES (?, ?, ?)");
        $stmt_ins->execute([$video_id, $user_id, $ip]);

        // Incrementa a visualização global na tabela videos
        $stmt_inc = $pdo->prepare("UPDATE videos SET views_count = views_count + 1 WHERE id = ?");
        $stmt_inc->execute([$video_id]);
        
        echo json_encode(['success' => true, 'count_incremented' => true]);
    } else {
        echo json_encode(['success' => true, 'count_incremented' => false, 'reason' => 'already_counted']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

