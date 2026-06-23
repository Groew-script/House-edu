<?php
/**
 * Executar Migração - Adicionar colunas de fotos
 */

session_start();
include_once("../conexao.php");

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

echo "<h1>🔧 Migração - Adicionar Colunas de Fotos</h1>";
echo "<hr>";

// Verificar se as colunas já existem
$query_check = "SHOW COLUMNS FROM canal LIKE 'foto%'";
$result_check = mysqli_query($conexao, $query_check);
$existing_columns = [];

while ($row = mysqli_fetch_assoc($result_check)) {
    $existing_columns[] = $row['Field'];
}

echo "Colunas encontradas: " . implode(", ", $existing_columns) . "<br><br>";

// Adicionar foto_perfil se não existir
if (!in_array('foto_perfil', $existing_columns)) {
    echo "Adicionando coluna <strong>foto_perfil</strong>...<br>";
    $query1 = "ALTER TABLE canal ADD COLUMN foto_perfil VARCHAR(255) NULL DEFAULT NULL";
    if (mysqli_query($conexao, $query1)) {
        echo "<i data-lucide="check-circle" class="icon-sm"></i> <strong>foto_perfil</strong> adicionada com sucesso!<br>";
    } else {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> Erro ao adicionar foto_perfil: " . mysqli_error($conexao) . "<br>";
    }
} else {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Coluna <strong>foto_perfil</strong> já existe<br>";
}

// Adicionar foto_fundo se não existir
if (!in_array('foto_fundo', $existing_columns)) {
    echo "Adicionando coluna <strong>foto_fundo</strong>...<br>";
    $query2 = "ALTER TABLE canal ADD COLUMN foto_fundo VARCHAR(255) NULL DEFAULT NULL";
    if (mysqli_query($conexao, $query2)) {
        echo "<i data-lucide="check-circle" class="icon-sm"></i> <strong>foto_fundo</strong> adicionada com sucesso!<br>";
    } else {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> Erro ao adicionar foto_fundo: " . mysqli_error($conexao) . "<br>";
    }
} else {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Coluna <strong>foto_fundo</strong> já existe<br>";
}

echo "<hr>";
echo "<h2><i data-lucide="check-circle" class="icon-sm"></i> Migração Completa!</h2>";
echo "<p>Agora podes testar a atualização do canal.</p>";
echo "<p><a href='editar_canal.php'>← Voltar para Editar Canal</a></p>";
?>
