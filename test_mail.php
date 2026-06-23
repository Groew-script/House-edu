<?php
require 'includes/Mailer.php';
$res = enviarEmail('williammateta.dev@gmail.com', 'William', '123456');
echo $res ? "Email enviado com sucesso!\n" : "Falha ao enviar email.\n";
