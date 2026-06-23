<?php
require_once "../includes/db.php";
require_once "../log_atividade.php";
startSecureSession($pdo);

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

try {
    // Busca o canal do usuário
    $user_id = $_SESSION['utilizador']['ID'];
    $stmt_c = $pdo->prepare("SELECT * FROM channels WHERE user_id = ?");
    $stmt_c->execute([$user_id]);
    $meu_canal = $stmt_c->fetch();

    $target_playlist = null;
    if (isset($_GET['playlist_id']) && is_numeric($_GET['playlist_id'])) {
        $stmt_pl = $pdo->prepare("SELECT id, name FROM playlists WHERE id = ? AND user_id = ?");
        $stmt_pl->execute([$_GET['playlist_id'], $user_id]);
        $target_playlist = $stmt_pl->fetch();
    }
} catch (PDOException $e) {
    die("Erro ao buscar dados: " . $e->getMessage());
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
    <link rel="stylesheet" href="../style.css?v=2.3">
    <link rel="stylesheet" href="Stylepost.css">
    <title>House Edu - Publicar Aula</title>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body>
    <div class="navegacao">
        <div class="logo">
            <a href="../index.php">
                <img src="../ini_elementos_icon.png" alt="House Edu. Logo" class="main-logo">
                <span>House Edu.</span>
            </a>
        </div>

        <div class="actions">
            <?php if ($meu_canal): ?>
                <a href="../meuCanal/" title="Ir para meu canal" style="background: #F4F7FE; padding: 8px 16px; border-radius: 40px; font-weight: 700; color: var(--primary); font-size: 14px; border: 1px solid #E0E5F2; text-decoration: none; cursor: pointer; transition: 0.3s; display: inline-block;">
                    📺 <?= htmlspecialchars($meu_canal['name']) ?>
                </a>
            <?php endif; ?>
            
            
        </div>
    </div>

    <main class="upload-container">
        <div class="upload-card">
            <div class="upload-header">
                <h1><i data-lucide="clapperboard" class="icon-sm"></i> Publicar Conteúdo</h1>
                <p>Compartilhe seu conhecimento (Vídeo Único ou Playlist de até 20 vídeos)</p>
            </div>

            <?php if (isset($_GET['erro'])): ?>
                <div class="alert alert-error">
                    <?php
                        $mensagensErro = [
                            'upload_falhou' => '<i data-lucide="x-circle" class="icon-sm"></i> Falha no upload. Verifique o arquivo e tente novamente.',
                            'limite_videos_excedido' => '<i data-lucide="x-circle" class="icon-sm"></i> O máximo permitido são 20 vídeos por upload.',
                            'limite_tamanho_excedido' => '<i data-lucide="x-circle" class="icon-sm"></i> O total ultrapassa 200 GB. Reduza o tamanho dos arquivos.',
                            'sem_canal' => '<i data-lucide="x-circle" class="icon-sm"></i> Crie um canal antes de publicar vídeos.',
                            'video_invalido' => '<i data-lucide="x-circle" class="icon-sm"></i> Arquivo inválido. Use MP4, WebM, MOV, AVI ou MKV.',
                            'sem_arquivo'              => '<i data-lucide="x-circle" class="icon-sm"></i> Nenhum arquivo foi enviado. Selecione pelo menos um vídeo.',
                            'arquivo_grande_demais'    => '<i data-lucide="x-circle" class="icon-sm"></i> Arquivo muito grande. Verifique os limites do servidor (upload_max_filesize / post_max_size no php.ini).',
                        ];
                        $erro = $_GET['erro'];
                        echo $mensagensErro[$erro] ?? '<i data-lucide="x-circle" class="icon-sm"></i> Ocorreu um erro ao carregar o vídeo. Tente novamente.';
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['sucesso'])): ?>
                <div class="alert alert-success">
                    <?php
                        $mensagensSucesso = [
                            'video_aprovado' => '<i data-lucide="check-circle" class="icon-sm"></i> Aula publicada com sucesso e já está disponível.',
                            'video_pendente' => '<i data-lucide="check-circle" class="icon-sm"></i> Aula enviada com sucesso e aguarda aprovação da equipe.',
                        ];
                        $sucesso = $_GET['sucesso'];
                        echo $mensagensSucesso[$sucesso] ?? '<i data-lucide="check-circle" class="icon-sm"></i> Aula publicada com sucesso!';
                    ?>
                    <small>Redirecionando para seu canal...</small>
                </div>
            <?php endif; ?>

            <form action="controlador.php" class="upload-form" method="POST" enctype="multipart/form-data">
                <!-- Opção Playlist / Playlist Alvo -->
                <?php if ($target_playlist): ?>
                    <div class="form-group" style="background: #E0F2FE; padding: 16px; border-radius: 12px; border: 1px solid #BAE6FD; margin-bottom: 0;">
                        <input type="hidden" name="existing_playlist_id" value="<?= $target_playlist['id'] ?>">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 40px; height: 40px; background: var(--blue); border-radius: 10px; display: flex; align-items: center; justify-content: center; color: white;">
                                <i data-lucide="list-video" class="icon-sm"></i>
                            </div>
                            <div style="flex: 1;">
                                <span style="font-weight: 800; color: var(--blue-dark); display: block;">Adicionando à Playlist:</span>
                                <span style="color: var(--blue); font-size: 18px; font-weight: 700;"><?= htmlspecialchars($target_playlist['name']) ?></span>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="form-group" style="background: #F8FAFC; padding: 16px; border-radius: 12px; border: 1px solid #E2E8F0; margin-bottom: 0;">
                        <label style="display: flex; align-items: center; gap: 12px; cursor: pointer;">
                            <input type="checkbox" name="is_playlist" id="isPlaylist" style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <div style="flex: 1;">
                                <span style="font-weight: 800; color: var(--text-dark); display: block;">Criar Nova Playlist</span>
                                <small style="color: #64748B;">Agrupe múltiplos vídeos em uma coleção. Cada vídeo terá seu próprio título.</small>
                            </div>
                        </label>
                    </div>
                <?php endif; ?>

                <!-- File Upload -->
                <div class="form-group">
                    <label for="file" class="file-upload-label">
                        <div class="file-upload-box" id="fileUploadBox">
                            <div class="upload-icon">📹</div>
                            <div class="upload-text">
                                <div class="upload-title">Escolher Arquivos</div>
                                <div class="upload-subtitle" id="uploadSubtitle">Arraste e solte até 20 vídeos (mín. 1 / máx. 200 GB total)</div>
                            </div>
                            <div class="upload-formats">
                                <span class="format-badge">MP4</span>
                                <span class="format-badge">MP3</span>
                                <span class="format-badge">WebM</span>
                                <span class="format-badge">MOV</span>
                                <span class="format-badge">AVI</span>
                            </div>
                            <input class="file-input" id="file" name="item[]" type="file" required accept="video/*" multiple>
                        </div>
                    </label>
                    <div class="file-info" id="fileInfo" style="display: none;">
                        <small id="fileName"></small>
                    </div>
                </div>

                <!-- Título principal (playlist name ou titulo do video único) -->
                <div class="form-group">
                    <label for="titulo" id="tituloLabel">Título da Aula *</label>
                    <input
                        type="text"
                        id="titulo"
                        name="titulo"
                        class="form-input"
                        required
                        placeholder="Ex: Introdução a PHP — Variáveis e Tipos"
                        id-playlist-placeholder="Ex: Algoritmos e Estrutura de Dados"
                        maxlength="255"
                    >
                    <small class="form-help" id="tituloHelp">Máximo 255 caracteres</small>
                </div>

                <!-- Lista de títulos individuais dos vídeos (aparece só no modo playlist) -->
                <div id="videoTitlesList" style="display:none; flex-direction: column; gap: 12px;">
                    <div style="display: flex; align-items: center; justify-content: space-between;">
                        <label style="font-size: 13px; font-weight: 800; color: var(--text-mid); text-transform: uppercase; letter-spacing: 0.6px;">
                            🎬 Títulos dos Episódios
                        </label>
                        <span style="font-size: 12px; color: #94A3B8; font-weight: 500;">Edite ou deixe como está</span>
                    </div>
                    <div id="videoTitlesContainer"></div>
                </div>

                <!-- Descrição -->
                <div class="form-group">
                    <label for="descricao">Descrição/Legenda *</label>
                    <textarea
                        id="descricao"
                        name="descricao"
                        class="form-textarea"
                        required
                        placeholder="Descreva o conteúdo da aula, tópicos abordados, nível de dificuldade..."
                        maxlength="1000"
                        rows="5"
                    ></textarea>
                    <small class="form-help">Máximo 1000 caracteres</small>
                </div>

                <!-- Categoria -->
                <div class="form-group">
                    <label for="categoria">Categoria *</label>
                    <select id="categoria" name="categoria" class="form-input" required>
                        <option value="Tecnologia">Tecnologia</option>
                        <option value="Negócios">Negócios</option>
                        <option value="Finanças">Finanças</option>
                        <option value="Design">Design</option>
                        <option value="Marketing">Marketing</option>
                        <option value="Carreira">Carreira</option>
                        <option value="Cursos Técnicos">Cursos Técnicos</option>
                        <option value="Idiomas">Idiomas</option>
                        <option value="Trabalho remoto">Trabalho remoto</option>
                    </select>
                    <small class="form-help">Escolha a categoria que melhor descreve este conteúdo.</small>
                </div>

                <!-- Botões -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="btnPublicar">
                        <span><i data-lucide="rocket" class="icon-sm"></i> Publicar Aula</span>
                    </button>
                    <button type="reset" class="btn btn-secondary" id="btnLimpar">
                        <span>↺ Limpar</span>
                    </button>
                </div>

                <p class="form-footer">
                    <i data-lucide="sparkles" class="icon-sm"></i> Contribua para a educação com apenas um clique!
                </p>
            </form>

            <div class="info-box">
                <h3>💡 Dicas para uma ótima aula</h3>
                <ul>
                    <li>Use um título claro e descritivo</li>
                    <li>Descreva bem o conteúdo e pré-requisitos</li>
                    <li>Certifique-se que o vídeo está em boa qualidade</li>
                    <li>Forneça exemplos práticos e exercícios</li>
                </ul>
            </div>
        </div>
    </main>

    <script>
        // ── Elementos ──────────────────────────────────────────
        const fileInput        = document.getElementById('file');
        const fileInfo         = document.getElementById('fileInfo');
        const fileName         = document.getElementById('fileName');
        const isPlaylistCb     = document.getElementById('isPlaylist');
        const tituloInput      = document.getElementById('titulo');
        const tituloLabel      = document.getElementById('tituloLabel');
        const tituloHelp       = document.getElementById('tituloHelp');
        const videoTitlesList  = document.getElementById('videoTitlesList');
        const videoTitlesContainer = document.getElementById('videoTitlesContainer');
        const btnPublicar      = document.getElementById('btnPublicar');
        const btnLimpar        = document.getElementById('btnLimpar');
        const uploadSubtitle   = document.getElementById('uploadSubtitle');

        // Modo playlist (fixo se vier de ?playlist_id)
        const FIXED_PLAYLIST   = <?= $target_playlist ? 'true' : 'false' ?>;
        let   isPlaylistMode   = FIXED_PLAYLIST;

        // ── Helpers ────────────────────────────────────────────
        function cleanFileName(name) {
            // Remove extensão e substitui _, - por espaços, capitaliza
            return name
                .replace(/\.[^.]+$/, '')          // remove extensão
                .replace(/[_\-]+/g, ' ')           // underscores/hifens → espaço
                .replace(/\b\w/g, c => c.toUpperCase()); // capitaliza palavras
        }

        function updatePlaylistUI() {
            if (isPlaylistMode) {
                tituloLabel.textContent = 'Nome da Playlist *';
                tituloInput.placeholder = 'Ex: Algoritmos e Estrutura de Dados';
                tituloHelp.textContent  = 'Este será o título da playlist. Cada vídeo terá seu próprio nome abaixo.';
                btnPublicar.querySelector('span').innerHTML = '<i data-lucide="rocket" class="icon-sm"></i> Publicar Playlist';
            } else {
                tituloLabel.textContent = 'Título da Aula *';
                tituloInput.placeholder = 'Ex: Introdução a PHP — Variáveis e Tipos';
                tituloHelp.textContent  = 'Máximo 255 caracteres';
                btnPublicar.querySelector('span').innerHTML = '<i data-lucide="rocket" class="icon-sm"></i> Publicar Aula';
                videoTitlesList.style.display = 'none';
            }
            lucide.createIcons();
        }

        function buildVideoTitles(files) {
            videoTitlesContainer.innerHTML = '';
            if (!isPlaylistMode || files.length === 0) {
                videoTitlesList.style.display = 'none';
                return;
            }
            videoTitlesList.style.display = 'flex';

            Array.from(files).forEach((file, i) => {
                const suggestedTitle = cleanFileName(file.name);
                const card = document.createElement('div');
                card.className = 'video-title-card';
                card.innerHTML = `
                    <div class="video-title-card-ep">E${i + 1}</div>
                    <div class="video-title-card-body">
                        <div class="video-title-card-file">${file.name}</div>
                        <input
                            type="text"
                            name="titulo_video[]" 
                            class="form-input video-title-input"
                            value="${suggestedTitle}"
                            placeholder="Título deste episódio"
                            maxlength="255"
                        >
                    </div>
                `;
                videoTitlesContainer.appendChild(card);
            });
        }

        // ── Evento: checkbox playlist ───────────────────────────
        if (isPlaylistCb) {
            isPlaylistCb.addEventListener('change', function () {
                isPlaylistMode = this.checked;
                updatePlaylistUI();
                if (fileInput.files.length > 0) buildVideoTitles(fileInput.files);
            });
        }

        // ── Evento: seleção de arquivos ─────────────────────────
        fileInput.addEventListener('change', function () {
            if (!this.files || this.files.length === 0) return;

            const count = this.files.length;
            let totalSize = 0;
            for (let i = 0; i < count; i++) totalSize += this.files[i].size;
            const sizeMB = (totalSize / (1024 * 1024)).toFixed(1);

            fileName.textContent = `✓ ${count} arquivo(s) selecionado(s) · ${sizeMB} MB`;
            fileInfo.style.display = 'block';

            if (count > 20) {
                alert('O máximo permitido são 20 vídeos por upload.');
                this.value = '';
                fileInfo.style.display = 'none';
                videoTitlesList.style.display = 'none';
                return;
            }

            // Se modo playlist, mostra títulos individuais
            buildVideoTitles(this.files);

            // Ativa automaticamente o checkbox de playlist se vieram múltiplos arquivos
            if (isPlaylistCb && count > 1 && !isPlaylistCb.checked) {
                isPlaylistCb.checked = true;
                isPlaylistMode = true;
                updatePlaylistUI();
                buildVideoTitles(this.files);
            }
        });

        // ── Limpar form ─────────────────────────────────────────
        if (btnLimpar) {
            btnLimpar.addEventListener('click', function () {
                videoTitlesList.style.display = 'none';
                fileInfo.style.display = 'none';
                if (isPlaylistCb) { isPlaylistCb.checked = false; isPlaylistMode = false; }
                updatePlaylistUI();
            });
        }

        // ── Drag and drop ───────────────────────────────────────
        const fileUploadBox = document.querySelector('.file-upload-box');
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(ev => {
            fileUploadBox.addEventListener(ev, e => { e.preventDefault(); e.stopPropagation(); });
        });
        ['dragenter', 'dragover'].forEach(ev => fileUploadBox.addEventListener(ev, () => fileUploadBox.classList.add('highlight')));
        ['dragleave', 'drop'].forEach(ev => fileUploadBox.addEventListener(ev, () => fileUploadBox.classList.remove('highlight')));
        fileUploadBox.addEventListener('drop', function (e) {
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event('change', { bubbles: true }));
        });

        // ── Auto redirect on success ────────────────────────────
        if (document.querySelector('.alert-success')) {
            setTimeout(() => { window.location.href = '../meuCanal/'; }, 2000);
        }

        // ── Init ────────────────────────────────────────────────
        updatePlaylistUI();
    </script>
<script>lucide.createIcons();</script>
</body>
</html>
