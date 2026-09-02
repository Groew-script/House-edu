<?php
// Helper de URLs para Acesso Local e Rede Wi-Fi (LAN)

function getHostIp() {
    $ip = gethostbyname(gethostname());
    if ($ip === '127.0.0.1' || strpos($ip, '127.') === 0 || empty($ip)) {
        // Fallback para IP de rede comun
        $ip = '192.168.1.41';
    }
    return $ip;
}

function getBaseUrl() {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'] ?? (getHostIp());
    
    // Pega o caminho base do projeto
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $baseDir = rtrim(explode('/eco', $scriptDir)[0] ?? '', '/') . '/eco';
    
    return "$protocol://$host" . ($baseDir === '/eco' ? '/eco' : $baseDir);
}

function getLanAccessUrl() {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http";
    $ip = getHostIp();
    return "$protocol://$ip/eco/";
}

function getQrCodeUrl($urlToEncode) {
    // Retorna URL de gerador de QR Code limpo via CDN/API pública rápida
    return "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" . urlencode($urlToEncode);
}
