<?php
$css = file_get_contents('style.css');
$css = str_replace('body.tema-escuro', '[data-theme="dark"]', $css);
file_put_contents('style.css', $css);
echo "Replaced all body.tema-escuro with [data-theme='dark']";
