<?php
require_once "../includes/db.php";
require_once "../includes/url_helper.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$user_id = $_SESSION['utilizador']['ID'];

// Busca canal do usuário
$stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
$stmt_c->execute([$user_id]);
$meu_canal = $stmt_c->fetch();

if (!$meu_canal) {
    header("Location: ../index.php?abrir_modal_canal=1");
    exit;
}

$stmt_cat = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categorias = $stmt_cat->fetchAll();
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
    <title>Estúdio de Transmissão ao Vivo - House Edu</title>
    <style>
        .studio-layout {
            max-width: 1400px;
            margin: 90px auto 30px;
            padding: 0 24px;
            display: grid;
            grid-template-columns: 1fr 360px;
            gap: 24px;
        }
        @media (max-width: 992px) {
            .studio-layout { grid-template-columns: 1fr; }
        }
        .video-preview-container {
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
        #webcamPreview {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .studio-controls {
            position: absolute;
            bottom: 16px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 12px;
            background: rgba(15, 23, 42, 0.85);
            padding: 10px 20px;
            border-radius: 50px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .btn-ctrl {
            background: rgba(255,255,255,0.1);
            border: none;
            color: white;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-ctrl:hover { background: rgba(255,255,255,0.25); }
        .btn-ctrl.off { background: #EF4444; }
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
        .live-status-pill {
            position: absolute;
            top: 16px;
            left: 16px;
            background: #EF4444;
            color: white;
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 6px;
        }
    </style>
</head>
<body>

    <div class="navegacao">
        <div class="logo">
            <a href="index.php">
                <img src="../ini_elementos_icon.png" alt="Logo" class="main-logo">
                <span>Estúdio de Live</span>
            </a>
        </div>
        <aside class="sidebar">
            <button id="themeToggle" class="btn btn-primary" style="background: transparent; border: 1px solid var(--color-bg-filter-active); color: var(--color-text-main);"><i data-lucide="moon"></i></button>
            <a href="index.php" class="btn btn-outline"><i data-lucide="x"></i> Sair do Estúdio</a>
        </aside>
    </div>

    <main class="studio-layout">

        <!-- Lado Esquerdo: Form / Pré-visualização do Vídeo -->
        <div>
            <!-- Form antes de iniciar live -->
            <div id="formSetupLive" style="background: var(--color-bg-card); padding: 28px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.08); margin-bottom: 24px;">
                <h2 style="font-size: 20px; font-weight: 800; color: var(--color-text-main); margin-bottom: 16px;">
                    🎥 Configurar Transmissão ao Vivo
                </h2>
                <div style="margin-bottom: 16px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 6px; font-size: 14px;">Título da Aula / Live</label>
                    <input type="text" id="liveTitle" placeholder="Ex: Aula Ao Vivo de Programação Web" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); background: var(--color-bg-input); color: var(--color-text-main); outline: none;">
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; margin-bottom: 6px; font-size: 14px;">Categoria</label>
                    <select id="liveCategory" style="width: 100%; padding: 12px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); background: var(--color-bg-input); color: var(--color-text-main); outline: none;">
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button onclick="iniciarLive()" id="btnStartLive" class="btn btn-primary" style="background: #EF4444; color: white; border: none; font-weight: 800; padding: 14px 28px; border-radius: 50px; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="radio"></i> Iniciar Transmissão Agora
                </button>
            </div>

            <!-- Player de Pré-visualização -->
            <div class="video-preview-container">
                <video id="webcamPreview" autoplay playsinline muted></video>
                <div id="liveStatusBadge" class="live-status-pill" style="display: none;">
                    🔴 AO VIVO • <span id="viewerCountText">0</span> Espectadores
                </div>

                <div class="studio-controls">
                    <button class="btn-ctrl" id="btnToggleCam" onclick="toggleCam()" title="Ativar/Desativar Câmera"><i data-lucide="video"></i></button>
                    <button class="btn-ctrl" id="btnToggleMic" onclick="toggleMic()" title="Ativar/Desativar Microfone"><i data-lucide="mic"></i></button>
                    <button class="btn-ctrl" id="btnShareScreen" onclick="shareScreen()" title="Compartilhar Tela"><i data-lucide="monitor"></i></button>
                    <button class="btn-ctrl off" id="btnStopLive" onclick="encerrarLive()" style="display: none;" title="Encerrar Transmissão"><i data-lucide="power"></i></button>
                </div>
            </div>
        </div>

        <!-- Lado Direito: Chat em Tempo Real -->
        <div class="chat-container">
            <div class="chat-header">
                <span>💬 Chat ao Vivo</span>
                <span style="font-weight: 400; font-size: 12px; color: var(--color-text-muted);" id="chatStatusText">Aguardando início...</span>
            </div>
            <div class="chat-messages" id="chatBox">
                <div style="text-align: center; color: var(--color-text-muted); font-size: 13px; margin-top: auto;">As mensagens dos alunos aparecerão aqui em tempo real.</div>
            </div>
            <div class="chat-input-wrap">
                <input type="text" id="inputChatMsg" placeholder="Enviar mensagem como transmissor..." onkeypress="if(event.key==='Enter') enviarMensagemChat()">
                <button onclick="enviarMensagemChat()" class="btn btn-primary" style="padding: 10px 16px; border-radius: 10px;"><i data-lucide="send"></i></button>
            </div>
        </div>

    </main>

    <script>
        if (typeof lucide !== 'undefined') { lucide.createIcons(); }

        let localStream = null;
        let liveId = null;
        let isLive = false;
        let peerConnections = {}; // Conexões WebRTC com alunos espectadoras
        let lastMsgId = 0;
        let chatInterval = null;

        const configuration = {
            iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
        };

        // Inicializa câmera ao carregar
        async function initCamera() {
            try {
                localStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
                document.getElementById('webcamPreview').srcObject = localStream;
            } catch (err) {
                console.error("Erro ao acessar câmera/microfone:", err);
                Swal.fire('Permissão Negada', 'Permita o acesso à câmera e ao microfone para transmitir.', 'warning');
            }
        }
        initCamera();

        // ── 1. Iniciar Transmissão ──────────────────────────────
        async function iniciarLive() {
            const title = document.getElementById('liveTitle').value.trim();
            const category_id = document.getElementById('liveCategory').value;

            if (!title) {
                Swal.fire('Atenção', 'Informe um título para a sua Live.', 'warning');
                return;
            }

            if (!localStream) {
                await initCamera();
            }

            const formData = new FormData();
            formData.append('action', 'criar');
            formData.append('title', title);
            formData.append('category_id', category_id);

            const res = await fetch('api_lives.php?action=criar', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                liveId = data.live_id;
                isLive = true;

                document.getElementById('formSetupLive').style.display = 'none';
                document.getElementById('liveStatusBadge').style.display = 'flex';
                document.getElementById('btnStopLive').style.display = 'flex';
                document.getElementById('chatStatusText').innerText = 'AO VIVO';

                Swal.fire({
                    title: '🔴 Transmissão Iniciada!',
                    text: 'A sua Live está no ar! Os alunos conectados no Wi-Fi já podem assistir.',
                    icon: 'success',
                    timer: 2500,
                    showConfirmButton: false
                });

                // Inicia sincronização de sinais WebRTC e Chat
                chatInterval = setInterval(pollChatAndSignals, 1500);
            } else {
                Swal.fire('Erro', data.error || 'Falha ao iniciar Live.', 'error');
            }
        }

        // ── 2. Compartilhar Tela ─────────────────────────────
        async function shareScreen() {
            try {
                const screenStream = await navigator.mediaDevices.getDisplayMedia({ video: true, audio: true });
                const videoTrack = screenStream.getVideoTracks()[0];

                // Substitui track nas conexões ativas
                localStream.getVideoTracks()[0].stop();
                localStream.removeTrack(localStream.getVideoTracks()[0]);
                localStream.addTrack(videoTrack);

                document.getElementById('webcamPreview').srcObject = localStream;

                videoTrack.onended = () => {
                    initCamera(); // Volta para câmera se parar de compartilhar
                };
            } catch (err) {
                console.log("Compartilhamento cancelado ou negado.");
            }
        }

        // ── 3. Controle Mute Cam / Mic ────────────────────────
        function toggleCam() {
            if (!localStream) return;
            const track = localStream.getVideoTracks()[0];
            if (track) {
                track.enabled = !track.enabled;
                document.getElementById('btnToggleCam').classList.toggle('off', !track.enabled);
            }
        }

        function toggleMic() {
            if (!localStream) return;
            const track = localStream.getAudioTracks()[0];
            if (track) {
                track.enabled = !track.enabled;
                document.getElementById('btnToggleMic').classList.toggle('off', !track.enabled);
            }
        }

        // ── 4. Polling Chat e Sinais WebRTC ───────────────────
        async function pollChatAndSignals() {
            if (!isLive || !liveId) return;

            // Chat & Status
            try {
                const resChat = await fetch(`api_lives.php?action=get_chat_and_status&live_id=${liveId}&last_id=${lastMsgId}`);
                const dataChat = await resChat.json();

                if (dataChat.success) {
                    document.getElementById('viewerCountText').innerText = dataChat.viewer_count;

                    if (dataChat.messages && dataChat.messages.length > 0) {
                        const box = document.getElementById('chatBox');
                        dataChat.messages.forEach(msg => {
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

            // WebRTC Signaling: Trata conexões vindas dos alunos espectadores
            try {
                const resSig = await fetch(`api_lives.php?action=get_signals&live_id=${liveId}&for_sender=viewer`);
                const dataSig = await resSig.json();

                if (dataSig.success && dataSig.signals.length > 0) {
                    for (const sig of dataSig.signals) {
                        await handleViewerSignal(sig);
                    }
                }
            } catch (e) {}
        }

        // Trata Ofertas/Candidatos enviados pelos alunos
        async function handleViewerSignal(sig) {
            const session = sig.viewer_session;
            const signalData = JSON.parse(sig.signal_data);

            if (!peerConnections[session]) {
                const pc = new RTCPeerConnection(configuration);
                peerConnections[session] = pc;

                localStream.getTracks().forEach(track => pc.addTrack(track, localStream));

                pc.onicecandidate = (event) => {
                    if (event.candidate) {
                        sendSignalToViewer(session, 'candidate', event.candidate);
                    }
                };
            }

            const pc = peerConnections[session];

            if (sig.type === 'offer') {
                await pc.setRemoteDescription(new RTCSessionDescription(signalData));
                const answer = await pc.createAnswer();
                await pc.setLocalDescription(answer);
                sendSignalToViewer(session, 'answer', answer);
            } else if (sig.type === 'candidate') {
                await pc.addIceCandidate(new RTCIceCandidate(signalData));
            }
        }

        async function sendSignalToViewer(viewerSession, type, signalData) {
            const formData = new FormData();
            formData.append('action', 'send_signal');
            formData.append('live_id', liveId);
            formData.append('sender_type', 'host');
            formData.append('viewer_session', viewerSession);
            formData.append('type', type);
            formData.append('signal_data', JSON.stringify(signalData));

            await fetch('api_lives.php?action=send_signal', { method: 'POST', body: formData });
        }

        // ── 5. Enviar Mensagem no Chat ────────────────────────
        async function enviarMensagemChat() {
            const input = document.getElementById('inputChatMsg');
            const msg = input.value.trim();
            if (!msg || !liveId) return;

            input.value = '';
            const formData = new FormData();
            formData.append('action', 'enviar_mensagem');
            formData.append('live_id', liveId);
            formData.append('message', msg);

            await fetch('api_lives.php?action=enviar_mensagem', { method: 'POST', body: formData });
            pollChatAndSignals();
        }

        // ── 6. Encerrar Transmissão ────────────────────────────
        async function encerrarLive() {
            if (!confirm("Tem certeza que deseja encerrar a transmissão ao vivo?")) return;

            isLive = false;
            clearInterval(chatInterval);

            const formData = new FormData();
            formData.append('action', 'encerrar');
            formData.append('live_id', liveId);

            await fetch('api_lives.php?action=encerrar', { method: 'POST', body: formData });

            if (localStream) {
                localStream.getTracks().forEach(track => track.stop());
            }

            Swal.fire('Transmissão Encerrada', 'A sua Live foi finalizada com sucesso.', 'info').then(() => {
                window.location.href = 'index.php';
            });
        }

        function escapeHtml(text) {
            return text.replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[m]);
        }
    </script>
</body>
</html>
