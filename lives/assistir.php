<?php
require_once "../includes/db.php";
require_once "../includes/url_helper.php";
startSecureSession($pdo);

// 🔒 REGRA ESTRITA: Se não estiver logado, obriga a Criar Conta / Fazer Login!
if (!isset($_SESSION['utilizador'])) {
    $redirect_url = "../Login/?redirect=" . urlencode($_SERVER['REQUEST_URI']);
    header("Location: $redirect_url");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];
$user_name = $_SESSION['utilizador']['Nome'];

$live_id = (int)($_GET['id'] ?? 0);

if ($live_id <= 0) {
    header("Location: index.php");
    exit;
}

// Busca dados da Live
$stmt_l = $pdo->prepare("SELECT l.*, c.name as channel_name, c.profile_image, u.name as user_name 
                         FROM lives l 
                         JOIN channels c ON l.channel_id = c.id 
                         JOIN users u ON l.user_id = u.id 
                         WHERE l.id = ?");
$stmt_l->execute([$live_id]);
$live = $stmt_l->fetch();

if (!$live) {
    header("Location: index.php");
    exit;
}

// Incrementa contador de espectadores se estiver ao vivo
if ($live['status'] === 'live') {
    $stmt_up = $pdo->prepare("UPDATE lives SET viewer_count = viewer_count + 1 WHERE id = ?");
    $stmt_up->execute([$live_id]);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=4.5">
    <script src="../assets/js/lucide.min.js"></script>
    <link rel="stylesheet" href="../assets/css/sweetalert2.min.css">
    <script src="../assets/js/sweetalert2.all.min.js"></script>
    <?php include '../includes/theme_loader.php'; ?>
    <title><?= htmlspecialchars($live['title']) ?> - Transmissão ao Vivo</title>
    <style>
        .player-layout {
            max-width: 1400px;
            margin: 90px auto 30px;
            padding: 0 24px;
            display: grid;
            grid-template-columns: 1fr 360px;
            gap: 24px;
        }
        @media (max-width: 992px) {
            .player-layout { grid-template-columns: 1fr; }
        }
        .video-player-container {
            background: #000;
            border-radius: 20px;
            overflow: hidden;
            position: relative;
            aspect-ratio: 16/9;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        #liveVideoPlayer {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .live-details {
            margin-top: 20px;
            background: var(--color-bg-card);
            padding: 24px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.08);
            box-shadow: var(--shadow-soft);
        }
        .live-badge {
            background: #EF4444;
            color: white;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .chat-container {
            background: var(--color-bg-card);
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,0.08);
            display: flex;
            flex-direction: column;
            height: 600px;
            box-shadow: var(--shadow-soft);
        }
        .chat-header {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            font-weight: 800;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .chat-messages {
            flex: 1;
            padding: 16px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .msg-item {
            background: rgba(255,255,255,0.03);
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 13px;
        }
        .msg-author {
            font-weight: 700;
            color: var(--color-primary);
            margin-right: 6px;
        }
        .chat-input-wrap {
            padding: 12px;
            border-top: 1px solid rgba(255,255,255,0.08);
            display: flex;
            gap: 8px;
        }
        .chat-input-wrap input {
            flex: 1;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid rgba(255,255,255,0.1);
            background: var(--color-bg-input);
            color: var(--color-text-main);
            outline: none;
        }
    </style>
</head>
<body>

    <div class="navegacao">
        <div class="logo">
            <a href="index.php">
                <img src="../ini_elementos_icon.png" alt="Logo" class="main-logo">
                <span>House Edu.</span>
            </a>
        </div>
        <aside class="sidebar">
            <button id="themeToggle" class="btn btn-primary" style="background: transparent; border: 1px solid var(--color-bg-filter-active); color: var(--color-text-main);"><i data-lucide="moon"></i></button>
            <a href="index.php" class="btn btn-outline"><i data-lucide="arrow-left"></i> Voltar para Lives</a>
        </aside>
    </div>

    <main class="player-layout">

        <!-- Lado Esquerdo: Player de Vídeo e Informações -->
        <div>
            <div class="video-player-container">
                <video id="liveVideoPlayer" autoplay playsinline controls></video>
                <div id="videoPlaceholder" style="position: absolute; text-align: center; color: white; padding: 20px;">
                    <i data-lucide="loader-2" style="width: 48px; height: 48px; animation: spin 2s linear infinite; margin-bottom: 12px;"></i>
                    <h3 id="placeholderText">Conectando à transmissão ao vivo...</h3>
                </div>
            </div>

            <div class="live-details">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                    <span class="live-badge" id="liveBadgeStatus">🔴 AO VIVO</span>
                    <span style="font-size: 13px; color: var(--color-text-muted); font-weight: 600;" id="viewerCountBadge">
                        <i data-lucide="users" style="width: 14px; height: 14px;"></i> <?= (int)$live['viewer_count'] ?> Espectadores
                    </span>
                </div>
                <h1 style="font-size: 22px; font-weight: 800; color: var(--color-text-main); margin-bottom: 8px;">
                    <?= htmlspecialchars($live['title']) ?>
                </h1>
                <p style="color: var(--color-text-muted); font-size: 14px; margin-bottom: 16px;">
                    <?= htmlspecialchars($live['description'] ?? 'Transmissão interativa ao vivo.') ?>
                </p>
                <div style="display: flex; align-items: center; gap: 12px; border-top: 1px solid rgba(255,255,255,0.08); padding-top: 16px;">
                    <div style="width: 40px; height: 40px; background: var(--color-primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 800;">
                        📺
                    </div>
                    <div>
                        <strong style="display: block; font-size: 14px; color: var(--color-text-main);"><?= htmlspecialchars($live['channel_name']) ?></strong>
                        <span style="font-size: 12px; color: var(--color-text-muted);">Transmissor: <?= htmlspecialchars($live['user_name']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lado Direito: Chat em Tempo Real -->
        <div class="chat-container">
            <div class="chat-header">
                <span>💬 Chat ao Vivo</span>
                <span style="font-weight: 400; font-size: 12px; color: #10B981;">Conectado</span>
            </div>
            <div class="chat-messages" id="chatBox">
                <div style="text-align: center; color: var(--color-text-muted); font-size: 13px; margin-top: auto;">Bem-vindo ao Chat da Live! Envie sua dúvida ou comentário.</div>
            </div>
            <div class="chat-input-wrap">
                <input type="text" id="inputChatMsg" placeholder="Diga algo na Live..." onkeypress="if(event.key==='Enter') enviarMensagemChat()">
                <button onclick="enviarMensagemChat()" class="btn btn-primary" style="padding: 10px 16px; border-radius: 10px;"><i data-lucide="send"></i></button>
            </div>
        </div>

    </main>

    <style>
        @keyframes spin { 100% { transform: rotate(360deg); } }
    </style>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        const liveId = <?= $live_id ?>;
        const viewerSession = "<?= session_id() ?>";
        let pc = null;
        let lastMsgId = 0;
        let lastSignalId = 0;

        const configuration = {
            iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
        };

        // ── WebRTC Setup Espectador ─────────────────────────────
        async function initWebRTCViewer() {
            pc = new RTCPeerConnection(configuration);

            // Adiciona transceivers para receber áudio e vídeo
            pc.addTransceiver('video', { direction: 'recvonly' });
            pc.addTransceiver('audio', { direction: 'recvonly' });

            pc.ontrack = (event) => {
                const videoPlayer = document.getElementById('liveVideoPlayer');
                if (event.streams && event.streams[0]) {
                    videoPlayer.srcObject = event.streams[0];
                    document.getElementById('videoPlaceholder').style.display = 'none';
                }
            };

            pc.onicecandidate = (event) => {
                if (event.candidate) {
                    sendSignalToHost('candidate', event.candidate);
                }
            };

            // Cria Oferta inicial para o Transmissor
            const offer = await pc.createOffer();
            await pc.setLocalDescription(offer);
            sendSignalToHost('offer', offer);
        }

        async function sendSignalToHost(type, signalData) {
            const formData = new FormData();
            formData.append('action', 'send_signal');
            formData.append('live_id', liveId);
            formData.append('sender_type', 'viewer');
            formData.append('viewer_session', viewerSession);
            formData.append('type', type);
            formData.append('signal_data', JSON.stringify(signalData));

            await fetch('api_lives.php?action=send_signal', { method: 'POST', body: formData });
        }

        // ── Polling de Chat e Sinais do Transmissor ────────────
        async function pollData() {
            // Fetch Chat & Status
            try {
                const res = await fetch(`api_lives.php?action=get_chat_and_status&live_id=${liveId}&last_id=${lastMsgId}`);
                const data = await res.json();

                if (data.success) {
                    if (data.status === 'ended') {
                        document.getElementById('liveBadgeStatus').innerText = 'ENCERRADA';
                        document.getElementById('liveBadgeStatus').style.background = '#64748B';
                        document.getElementById('placeholderText').innerText = 'Esta transmissão ao vivo foi encerrada.';
                        document.getElementById('videoPlaceholder').style.display = 'flex';
                    }

                    document.getElementById('viewerCountBadge').innerHTML = `<i data-lucide="users" style="width:14px;height:14px;"></i> ${data.viewer_count} Espectadores`;

                    if (data.messages && data.messages.length > 0) {
                        const box = document.getElementById('chatBox');
                        data.messages.forEach(msg => {
                            lastMsgId = Math.max(lastMsgId, msg.id);
                            const div = document.createElement('div');
                            div.className = 'msg-item';
                            div.innerHTML = `<span class="msg-author">${escapeHtml(msg.user_name)}:</span> ${escapeHtml(msg.message)}`;
                            box.appendChild(div);
                        });
                        box.scrollTop = box.scrollHeight;
                    }
                }
            } catch (e) {}

            // Fetch Sinais do Host
            try {
                const resSig = await fetch(`api_lives.php?action=get_signals&live_id=${liveId}&for_sender=host&viewer_session=${viewerSession}&last_signal_id=${lastSignalId}`);
                const dataSig = await resSig.json();

                if (dataSig.success && dataSig.signals.length > 0) {
                    for (const sig of dataSig.signals) {
                        lastSignalId = Math.max(lastSignalId, sig.id);
                        const signalData = JSON.parse(sig.signal_data);

                        if (sig.type === 'answer') {
                            await pc.setRemoteDescription(new RTCSessionDescription(signalData));
                        } else if (sig.type === 'candidate') {
                            await pc.addIceCandidate(new RTCIceCandidate(signalData));
                        }
                    }
                }
            } catch (e) {}
        }

        // ── Enviar Mensagem no Chat ──────────────────────────────
        async function enviarMensagemChat() {
            const input = document.getElementById('inputChatMsg');
            const msg = input.value.trim();
            if (!msg) return;

            input.value = '';
            const formData = new FormData();
            formData.append('action', 'enviar_mensagem');
            formData.append('live_id', liveId);
            formData.append('message', msg);

            await fetch('api_lives.php?action=enviar_mensagem', { method: 'POST', body: formData });
            pollData();
        }

        function escapeHtml(text) {
            return text.replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m]);
        }

        initWebRTCViewer();
        setInterval(pollData, 1500);
    </script>
</body>
</html>
