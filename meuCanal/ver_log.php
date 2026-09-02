<?php
/**
 * Ver o LOG de DEBUG
 * Acede a: http://localhost/eco/meuCanal/ver_log.php
 */

session_start();
include_once("../conexao.php");

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$log_file = __DIR__ . '/debug.log';

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Log de Debug</title>
    <style>
        body {
            font-family: monospace;
            background: #1e1e1e;
            color: #00ff00;
            padding: 20px;
            margin: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: #252526;
            border: 1px solid #3e3e42;
            border-radius: 4px;
            padding: 20px;
        }
        h1 {
            margin-top: 0;
            color: #4ec9b0;
        }
        .log-content {
            background: #1e1e1e;
            border: 1px solid #3e3e42;
            padding: 15px;
            border-radius: 4px;
            max-height: 600px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-wrap: break-word;
            font-size: 12px;
            line-height: 1.4;
        }
        .error {
            color: #f48771;
        }
        .success {
            color: #6a9955;
        }
        .info {
            color: #9cdcfe;
        }
        button {
            background: #0e639c;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
            margin-right: 5px;
        }
        button:hover {
            background: #1177bb;
        }
        .buttons {
            margin-top: 10px;
        }
        .refresh-info {
            color: #858585;
            font-size: 12px;
            margin-top: 10px;
        }
    </style>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <div class="container">
        <h1><i data-lucide="search" class="icon-sm"></i> Log de Debug - Editar Canal</h1>
        
        <?php if (file_exists($log_file)): ?>
            <div class="log-content" id="logContent">
                <?php
                $content = file_get_contents($log_file);
                
                // Colorir o conteúdo
                $lines = explode("\n", $content);
                foreach ($lines as $line) {
                    if (empty($line)) continue;
                    
                    if (strpos($line, 'ERRO') !== false || strpos($line, '<i data-lucide="x-circle" class="icon-sm"></i>') !== false) {
                        echo "<span class='error'>$line</span>\n";
                    } elseif (strpos($line, '<i data-lucide="check-circle" class="icon-sm"></i>') !== false || strpos($line, 'SUCESSO') !== false) {
                        echo "<span class='success'>$line</span>\n";
                    } else {
                        echo "<span class='info'>$line</span>\n";
                    }
                }
                ?>
            </div>
            
            <div class="buttons">
                <button onclick="location.reload()">🔄 Atualizar Log</button>
                <button onclick="clearLog()" title="Limpar Log"><i data-lucide="trash-2" class="icon-sm"></i> Limpar Log</button>
                <button onclick="goBack()" title="Voltar"><i data-lucide="arrow-left"></i> Voltar</button>
            </div>
            
            <div class="refresh-info">
                Última atualização: <?= date('H:i:s', filemtime($log_file)) ?>
                | Tamanho: <?= filesize($log_file) ?> bytes
            </div>
        <?php else: ?>
            <p style="color: #ff6b6b;">Nenhum log encontrado ainda.</p>
            <p>Tenta editar o canal para gerar logs.</p>
            <button onclick="goBack()" title="Voltar"><i data-lucide="arrow-left"></i></button>
        <?php endif; ?>
    </div>

    <script>
        function clearLog() {
            if (confirm('Tem a certeza que quer limpar o log?')) {
                fetch('limpar_log.php', { method: 'POST' })
                    .then(() => location.reload());
            }
        }
        
        function goBack() {
            window.location.href = './';
        }
        
        // Auto-scroll para o fim
        const logContent = document.getElementById('logContent');
        if (logContent) {
            logContent.scrollTop = logContent.scrollHeight;
        }
    </script>
<script>if (typeof lucide !== 'undefined') { lucide.createIcons(); }</script>
</body>
</html>
