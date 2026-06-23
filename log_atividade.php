<?php
/**
 * Helper para registrar atividades dos usuários (Versão PDO)
 */
function logAtividade($pdo, $user_id, $action, $details = '') {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        
        $query = "INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($query);
        return $stmt->execute([$user_id, $action, $details, $ip, $user_agent]);
    } catch (PDOException $e) {
        error_log("Erro logAtividade: " . $e->getMessage());
        return false;
    }
}
?>


