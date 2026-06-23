<?php
/**
 * Teste de Permissões e Debug
 * Delete este arquivo após diagnosticar o problema
 */

echo "<h1>🔧 Teste de Permissões - Editar Canal</h1>";
echo "<hr>";

// Teste 1: Pasta existe?
$imagens_dir = __DIR__ . '/imagens/';
echo "<b>1. Pasta de imagens:</b><br>";
echo "Caminho: " . $imagens_dir . "<br>";
if (is_dir($imagens_dir)) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Pasta existe<br>";
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Pasta não existe<br>";
}

// Teste 2: Permissões de escrita
echo "<br><b>2. Permissões:</b><br>";
if (is_writable($imagens_dir)) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Pasta tem permissão de escrita<br>";
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Pasta NÃO tem permissão de escrita<br>";
    echo "Execute isso no terminal:<br>";
    echo "<code>chmod 755 " . $imagens_dir . "</code>";
}

// Teste 3: Conexão com banco de dados
echo "<br><b>3. Banco de Dados:</b><br>";
session_start();
include_once("../conexao.php");

if (isset($conexao)) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Conexão ativa<br>";
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Conexão falhou<br>";
    exit;
}

// Teste 4: Usuário logado?
echo "<br><b>4. Sessão do Utilizador:</b><br>";
if (isset($_SESSION['utilizador'])) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Utilizador logado: " . htmlspecialchars($_SESSION['utilizador']['Nome']) . "<br>";
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Nenhum utilizador logado<br>";
}

// Teste 5: Canal existe?
if (isset($_SESSION['utilizador'])) {
    echo "<br><b>5. Verificação do Canal:</b><br>";
    $usuario_id = $_SESSION['utilizador']['ID'];
    
    $query = "SELECT id, nome, foto_perfil, foto_fundo FROM canal WHERE usuario_id = ?";
    $stmt = mysqli_prepare($conexao, $query);
    mysqli_stmt_bind_param($stmt, "i", $usuario_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $canal = mysqli_fetch_assoc($result);
    
    if ($canal) {
        echo "<i data-lucide="check-circle" class="icon-sm"></i> Canal encontrado<br>";
        echo "ID: " . $canal['id'] . "<br>";
        echo "Nome: " . htmlspecialchars($canal['nome']) . "<br>";
        echo "Foto Perfil: " . ($canal['foto_perfil'] ? htmlspecialchars($canal['foto_perfil']) : "Nenhuma") . "<br>";
        echo "Foto Fundo: " . ($canal['foto_fundo'] ? htmlspecialchars($canal['foto_fundo']) : "Nenhuma") . "<br>";
    } else {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> Canal não encontrado<br>";
    }
}

// Teste 6: Tags MIME suportadas
echo "<br><b>6. Suporte a MIME Types:</b><br>";
$mimes_json = function_exists('mime_content_type') ? "Função mime_content_type disponível" : "Use fileinfo diretamente";
echo "Status: " . $mimes_json . "<br>";

echo "<hr>";
echo "<p style='color: #999;'>Delete este arquivo depois de resolver o problema: <code>teste_permissoes.php</code></p>";
?>
