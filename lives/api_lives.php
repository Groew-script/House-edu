<?php
require_once "../includes/db.php";
startSecureSession($pdo);

header('Content-Type: application/json');

if (!isset($_SESSION['utilizador'])) {
    echo json_encode(['success' => false, 'error' => 'nao_autenticado']);
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$user_name = $_SESSION['utilizador']['Nome'];
$action = $_GET['action'] ?? ($_POST['action'] ?? '');

try {
    // ── 1. Criar Nova Live ─────────────────────────────────
    if ($action === 'criar') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 1);
        
        if (empty($title)) {
            echo json_encode(['success' => false, 'error' => 'titulo_vazio']);
            exit;
        }

        // Verifica se o usuário tem canal
        $stmt_c = $pdo->prepare("SELECT id FROM channels WHERE user_id = ?");
        $stmt_c->execute([$user_id]);
        $canal = $stmt_c->fetch();
        if (!$canal) {
            echo json_encode(['success' => false, 'error' => 'sem_canal']);
            exit;
        }

        // Finaliza lives anteriores do usuário
        $stmt_end = $pdo->prepare("UPDATE lives SET status = 'ended', ended_at = NOW() WHERE user_id = ? AND status = 'live'");
        $stmt_end->execute([$user_id]);

        // Busca nome do canal para mensagem
        $stmt_cn = $pdo->prepare("SELECT name FROM channels WHERE id = ?");
        $stmt_cn->execute([$canal['id']]);
        $channel_info = $stmt_cn->fetch();
        $channel_name = $channel_info['name'] ?? 'Canal';

        $stmt_ins = $pdo->prepare("INSERT INTO lives (channel_id, user_id, title, description, category_id, status, started_at) VALUES (?, ?, ?, ?, ?, 'live', NOW())");
        $stmt_ins->execute([$canal['id'], $user_id, $title, $description, $category_id]);
        $live_id = $pdo->lastInsertId();

        // 🔔 Notifica todos os Administradores (role_id = 1)
        try {
            $stmt_admins = $pdo->query("SELECT id FROM users WHERE role_id = 1");
            $admins = $stmt_admins->fetchAll();
            $notif_msg = "🔴 Nova Transmissão Ao Vivo: '$title' pelo canal '$channel_name'";
            $notif_link = "lives/assistir.php?id=$live_id";

            $stmt_notif_ins = $pdo->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
            foreach ($admins as $admin) {
                $stmt_notif_ins->execute([$admin['id'], $notif_msg, $notif_link]);
            }
        } catch (Exception $e) {
            // Ignora silenciosamente se houver falha de notificação
        }

        echo json_encode(['success' => true, 'live_id' => $live_id]);
        exit;
    }

    // ── 2. Encerrar Live ──────────────────────────────────
    if ($action === 'encerrar') {
        $live_id = (int)($_POST['live_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE lives SET status = 'ended', ended_at = NOW() WHERE id = ? AND user_id = ?");
        $stmt->execute([$live_id, $user_id]);
        
        // Limpa sinais
        $stmt_sig = $pdo->prepare("DELETE FROM live_signals WHERE live_id = ?");
        $stmt_sig->execute([$live_id]);

        echo json_encode(['success' => true]);
        exit;
    }

    // ── 3. Enviar Mensagem no Chat ────────────────────────
    if ($action === 'enviar_mensagem') {
        $live_id = (int)($_POST['live_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');

        if (empty($message) || $live_id <= 0) {
            echo json_encode(['success' => false, 'error' => 'mensagem_invalida']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO live_messages (live_id, user_id, user_name, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$live_id, $user_id, $user_name, $message]);

        echo json_encode(['success' => true]);
        exit;
    }

    // ── 4. Buscar Mensagens do Chat e Status ──────────────
    if ($action === 'get_chat_and_status') {
        $live_id = (int)($_GET['live_id'] ?? 0);
        $last_id = (int)($_GET['last_id'] ?? 0);

        // Status da Live
        $stmt_l = $pdo->prepare("SELECT status, viewer_count, title FROM lives WHERE id = ?");
        $stmt_l->execute([$live_id]);
        $live = $stmt_l->fetch();

        if (!$live) {
            echo json_encode(['success' => false, 'error' => 'live_nao_encontrada']);
            exit;
        }

        // Mensagens novas
        $stmt_m = $pdo->prepare("SELECT id, user_id, user_name, message, DATE_FORMAT(created_at, '%H:%i') as hora FROM live_messages WHERE live_id = ? AND id > ? ORDER BY id ASC LIMIT 50");
        $stmt_m->execute([$live_id, $last_id]);
        $messages = $stmt_m->fetchAll();

        echo json_encode([
            'success' => true,
            'status' => $live['status'],
            'viewer_count' => (int)$live['viewer_count'],
            'messages' => $messages
        ]);
        exit;
    }

    // ── 5. Sinalizacao WebRTC (Offer / Answer / Candidates) ─
    if ($action === 'send_signal') {
        $live_id = (int)($_POST['live_id'] ?? 0);
        $sender_type = $_POST['sender_type'] ?? 'viewer'; // host ou viewer
        $viewer_session = $_POST['viewer_session'] ?? session_id();
        $type = $_POST['type'] ?? ''; // offer, answer, candidate
        $signal_data = $_POST['signal_data'] ?? '';

        $stmt = $pdo->prepare("INSERT INTO live_signals (live_id, sender_type, viewer_session, type, signal_data) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$live_id, $sender_type, $viewer_session, $type, $signal_data]);

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'get_signals') {
        $live_id = (int)($_GET['live_id'] ?? 0);
        $target_sender = $_GET['for_sender'] ?? 'viewer'; // busca sinais enviados pelo host ou pelo viewer
        $viewer_session = $_GET['viewer_session'] ?? session_id();
        $last_signal_id = (int)($_GET['last_signal_id'] ?? 0);

        if ($target_sender === 'host') {
            // Viewer quer sinais enviados pelo Host
            $stmt = $pdo->prepare("SELECT * FROM live_signals WHERE live_id = ? AND sender_type = 'host' AND viewer_session = ? AND id > ? ORDER BY id ASC");
            $stmt->execute([$live_id, $viewer_session, $last_signal_id]);
        } else {
            // Host quer sinais enviados pelos Viewers
            $stmt = $pdo->prepare("SELECT * FROM live_signals WHERE live_id = ? AND sender_type = 'viewer' AND id > ? ORDER BY id ASC");
            $stmt->execute([$live_id, $last_signal_id]);
        }

        $signals = $stmt->fetchAll();
        echo json_encode(['success' => true, 'signals' => $signals]);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'acao_invalida']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
