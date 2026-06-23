<?php
require_once "includes/db.php";
startSecureSession();

header('Content-Type: application/json');

if (!isset($_SESSION['utilizador'])) {
    echo json_encode(['error' => 'not_logged_in']);
    exit;
}

if (!isset($_POST['canal_id'])) {
    echo json_encode(['error' => 'missing_id']);
    exit;
}

$canal_id = (int)$_POST['canal_id'];
$user_id = $_SESSION['utilizador']['ID'];

try {
    // Verifica se já segue
    $stmt_check = $pdo->prepare("SELECT id FROM follows WHERE channel_id = ? AND user_id = ?");
    $stmt_check->execute([$canal_id, $user_id]);

    if ($stmt_check->fetch()) {
        // Unfollow
        $stmt_del = $pdo->prepare("DELETE FROM follows WHERE channel_id = ? AND user_id = ?");
        $stmt_del->execute([$canal_id, $user_id]);
        echo json_encode(['success' => true, 'action' => 'unfollowed']);
    } else {
        // Follow
        $stmt_ins = $pdo->prepare("INSERT INTO follows (channel_id, user_id) VALUES (?, ?)");
        $stmt_ins->execute([$canal_id, $user_id]);
        echo json_encode(['success' => true, 'action' => 'followed']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

