<?php
require_once 'includes/db.php';

$tables = ['user_progress','lessons','modules','courses','gosto','canal','usuario','postagem','comentario','seguidores','view_logs','postagem_excluida','usuario_excluido'];
foreach($tables as $t) {
    $r = $pdo->query("SHOW TABLES LIKE '$t'");
    echo $t . ($r->rowCount() ? ' EXISTE' : ' NAO EXISTE') . "\n";
}

