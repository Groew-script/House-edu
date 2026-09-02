<?php
$files = [
    "c:/xampp/htdocs/eco/adm/canais.php",
    "c:/xampp/htdocs/eco/adm/comentarios.php",
    "c:/xampp/htdocs/eco/adm/processar_verificacao.php",
    "c:/xampp/htdocs/eco/adm/usuarios.php",
    "c:/xampp/htdocs/eco/adm/ver_usuario.php",
    "c:/xampp/htdocs/eco/adm-login/index.php",
    "c:/xampp/htdocs/eco/create_missing_tables.php",
    "c:/xampp/htdocs/eco/Criarconta/index.php",
    "c:/xampp/htdocs/eco/Login/index.php",
    "c:/xampp/htdocs/eco/meuCanal/courses.php",
    "c:/xampp/htdocs/eco/meuCanal/debug_atualizar.php",
    "c:/xampp/htdocs/eco/meuCanal/deletar_canal.php",
    "c:/xampp/htdocs/eco/meuCanal/editar_canal.php",
    "c:/xampp/htdocs/eco/meuCanal/editar_video.php",
    "c:/xampp/htdocs/eco/meuCanal/executar_migracao.php",
    "c:/xampp/htdocs/eco/meuCanal/index.php",
    "c:/xampp/htdocs/eco/meuCanal/manage_course.php",
    "c:/xampp/htdocs/eco/meuCanal/teste_atualizar.php",
    "c:/xampp/htdocs/eco/meuCanal/teste_permissoes.php",
    "c:/xampp/htdocs/eco/meuCanal/ver_log.php",
    "c:/xampp/htdocs/eco/notificacoes/notificacoes.php",
    "c:/xampp/htdocs/eco/perfil/editar.php",
    "c:/xampp/htdocs/eco/Post/index.php",
    "c:/xampp/htdocs/eco/post.php",
    "c:/xampp/htdocs/eco/Senha_esqueceu/confirmar_codigo.php",
    "c:/xampp/htdocs/eco/Senha_esqueceu/index.php",
    "c:/xampp/htdocs/eco/Senha_esqueceu/redefinir_senha.php",
    "c:/xampp/htdocs/eco/_audit_db_check.php",
    "c:/xampp/htdocs/eco/_final_test.php",
    "c:/xampp/htdocs/eco/_fix_db.php"
];

$emojiMap = [
    '✅' => '<i data-lucide="check-circle" class="icon-sm"></i>',
    '❌' => '<i data-lucide="x-circle" class="icon-sm"></i>',
    '👁️' => '<i data-lucide="eye" class="icon-sm"></i>',
    '👁' => '<i data-lucide="eye" class="icon-sm"></i>',
    '🎬' => '<i data-lucide="clapperboard" class="icon-sm"></i>',
    '🏆' => '<i data-lucide="award" class="icon-sm"></i>',
    '▶' => '<i data-lucide="play" class="icon-sm"></i>',
    '▶️' => '<i data-lucide="play" class="icon-sm"></i>',
    '📄' => '<i data-lucide="file-text" class="icon-sm"></i>',
    '👍' => '<i data-lucide="thumbs-up" class="icon-sm"></i>',
    '👎' => '<i data-lucide="thumbs-down" class="icon-sm"></i>',
    '🔗' => '<i data-lucide="link" class="icon-sm"></i>',
    '✏️' => '<i data-lucide="edit-2" class="icon-sm"></i>',
    '✏' => '<i data-lucide="edit-2" class="icon-sm"></i>',
    '🗑️' => '<i data-lucide="trash-2" class="icon-sm"></i>',
    '🗑' => '<i data-lucide="trash-2" class="icon-sm"></i>',
    '⏳' => '<i data-lucide="clock" class="icon-sm"></i>',
    '🖼️' => '<i data-lucide="image" class="icon-sm"></i>',
    '🖼' => '<i data-lucide="image" class="icon-sm"></i>',
    '🎓' => '<i data-lucide="graduation-cap" class="icon-sm"></i>',
    '💾' => '<i data-lucide="save" class="icon-sm"></i>',
    '⬅' => '<i data-lucide="arrow-left" class="icon-sm"></i>',
    '📚' => '<i data-lucide="book" class="icon-sm"></i>',
    '🔒' => '<i data-lucide="lock" class="icon-sm"></i>',
    '🔓' => '<i data-lucide="unlock" class="icon-sm"></i>',
    '✉️' => '<i data-lucide="mail" class="icon-sm"></i>',
    '✉' => '<i data-lucide="mail" class="icon-sm"></i>',
    '📧' => '<i data-lucide="mail" class="icon-sm"></i>',
    '⚙️' => '<i data-lucide="settings" class="icon-sm"></i>',
    '⚙' => '<i data-lucide="settings" class="icon-sm"></i>',
    '📅' => '<i data-lucide="calendar" class="icon-sm"></i>',
    '👋' => '<i data-lucide="hand" class="icon-sm"></i>',
    '🛡️' => '<i data-lucide="shield" class="icon-sm"></i>',
    '🛡' => '<i data-lucide="shield" class="icon-sm"></i>',
    '✨' => '<i data-lucide="sparkles" class="icon-sm"></i>',
    '🚀' => '<i data-lucide="rocket" class="icon-sm"></i>',
    '🔑' => '<i data-lucide="key" class="icon-sm"></i>',
    '👤' => '<i data-lucide="user" class="icon-sm"></i>',
    '🔍' => '<i data-lucide="search" class="icon-sm"></i>',
    '🔔' => '<i data-lucide="bell" class="icon-sm"></i>'
];

foreach ($files as $file) {
    if (!file_exists($file)) continue;
    
    $content = file_get_contents($file);
    $original = $content;
    
    foreach ($emojiMap as $emoji => $icon) {
        $content = str_replace($emoji, $icon, $content);
    }
    
    if ($content !== $original) {
        if (stripos($content, 'lucide@latest') === false && stripos($content, '<head>') !== false) {
            $content = str_ireplace('</head>', "    <script src=\"https://unpkg.com/lucide@latest\"></script>\n</head>", $content);
        }
        if (stripos($content, 'lucide.createIcons(') === false && stripos($content, '</body>') !== false) {
            $content = str_ireplace('</body>', "<script>if (typeof lucide !== 'undefined') { lucide.createIcons(); }</script>\n</body>", $content);
        }
        
        file_put_contents($file, $content);
        echo "Updated: $file\n";
    }
}
?>
