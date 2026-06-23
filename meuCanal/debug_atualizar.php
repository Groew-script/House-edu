<?php
/**
 * DEBUG AVANÇADO - Testar atualização do canal
 * Acede a: http://localhost/eco/meuCanal/debug_atualizar.php
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include_once("../conexao.php");

echo "<h1>🔧 Debug Avançado - Atualizar Canal</h1>";
echo "<hr>";

// Teste 1: Verificar sessão
echo "<b>1. Verificar Que Você Está Logado:</b><br>";
if (isset($_SESSION['utilizador'])) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Utilizador: " . htmlspecialchars($_SESSION['utilizador']['Nome']) . "<br>";
    echo "ID: " . $_SESSION['utilizador']['ID'] . "<br>";
    $usuario_id = $_SESSION['utilizador']['ID'];
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Nenhum utilizador logado!<br>";
    exit;
}

// Teste 2: Pegar dados do canal
echo "<br><b>2. Dados Atuais do Canal:</b><br>";
$query = "SELECT id, usuario_id, nome, descricao, foto_perfil, foto_fundo FROM canal WHERE usuario_id = ?";
$stmt = mysqli_prepare($conexao, $query);
mysqli_stmt_bind_param($stmt, "i", $usuario_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$canal = mysqli_fetch_assoc($result);

if ($canal) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Canal encontrado<br>";
    echo "ID do Canal: " . $canal['id'] . "<br>";
    echo "Nome: " . htmlspecialchars($canal['nome']) . "<br>";
    echo "Descrição: " . htmlspecialchars($canal['descricao'] ?? 'Nenhuma') . "<br>";
    echo "Foto Perfil: " . ($canal['foto_perfil'] ? htmlspecialchars($canal['foto_perfil']) : 'Nenhuma') . "<br>";
    echo "Foto Fundo: " . ($canal['foto_fundo'] ? htmlspecialchars($canal['foto_fundo']) : 'Nenhuma') . "<br>";
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Canal não encontrado!<br>";
    exit;
}

// Teste 3: Teste de UPDATE simples
echo "<br><b>3. Teste de UPDATE Simples (sem arquivos):</b><br>";

$novo_nome = "Teste " . date('H:i:s');
$nova_descricao = "Descrição de teste - " . date('Y-m-d H:i:s');
$canal_id = $canal['id'];

echo "Tentando atualizar para:<br>";
echo "Nome: " . htmlspecialchars($novo_nome) . "<br>";
echo "Descrição: " . htmlspecialchars($nova_descricao) . "<br>";

$query_test = "UPDATE canal SET nome = ?, descricao = ? WHERE id = ?";
$stmt_test = mysqli_prepare($conexao, $query_test);

if (!$stmt_test) {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Erro ao preparar query: " . mysqli_error($conexao) . "<br>";
} else {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Query preparada com sucesso<br>";
    
    mysqli_stmt_bind_param($stmt_test, "ssi", $novo_nome, $nova_descricao, $canal_id);
    
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Parâmetros associados<br>";
    
    if (mysqli_stmt_execute($stmt_test)) {
        echo "<i data-lucide="check-circle" class="icon-sm"></i> Query executada com sucesso!<br>";
        echo "Linhas afetadas: " . mysqli_stmt_affected_rows($stmt_test) . "<br>";
        
        // Verificar se atualizou
        $query_verify = "SELECT nome, descricao FROM canal WHERE id = ?";
        $stmt_verify = mysqli_prepare($conexao, $query_verify);
        mysqli_stmt_bind_param($stmt_verify, "i", $canal_id);
        mysqli_stmt_execute($stmt_verify);
        $result_verify = mysqli_stmt_get_result($stmt_verify);
        $updated = mysqli_fetch_assoc($result_verify);
        
        if ($updated['nome'] === $novo_nome && $updated['descricao'] === $nova_descricao) {
            echo "<i data-lucide="check-circle" class="icon-sm"></i> <b>Base de dados ATUALIZADA CORRETAMENTE!</b><br>";
            
            // Desfazer a mudança
            echo "<br><b>4. Revertendo mudança de teste...</b><br>";
            $query_revert = "UPDATE canal SET nome = ?, descricao = ? WHERE id = ?";
            $stmt_revert = mysqli_prepare($conexao, $query_revert);
            mysqli_stmt_bind_param($stmt_revert, "ssi", $canal['nome'], $canal['descricao'], $canal_id);
            mysqli_stmt_execute($stmt_revert);
            echo "<i data-lucide="check-circle" class="icon-sm"></i> Revertido ao original<br>";
        } else {
            echo "<i data-lucide="x-circle" class="icon-sm"></i> Atualização registrada mas dados não correspondem!<br>";
            echo "Esperava: " . htmlspecialchars($novo_nome) . "<br>";
            echo "Obtive: " . htmlspecialchars($updated['nome']) . "<br>";
        }
    } else {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> Erro ao executar query: " . mysqli_error($conexao) . "<br>";
    }
}

// Teste 4: Pasta de uploads
echo "<br><b>5. Status da Pasta de Uploads:</b><br>";
$imagens_dir = __DIR__ . '/imagens/';
if (is_dir($imagens_dir)) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Pasta existe: " . $imagens_dir . "<br>";
    if (is_writable($imagens_dir)) {
        echo "<i data-lucide="check-circle" class="icon-sm"></i> Pasta é gravável<br>";
    } else {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> Pasta NÃO é gravável<br>";
    }
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Pasta não existe: " . $imagens_dir . "<br>";
}

// Teste 5: Conexão
echo "<br><b>6. Status da Conexão:</b><br>";
if ($conexao) {
    echo "<i data-lucide="check-circle" class="icon-sm"></i> Conexão ativa<br>";
    echo "Servidor: " . mysqli_get_server_info($conexao) . "<br>";
} else {
    echo "<i data-lucide="x-circle" class="icon-sm"></i> Conexão falhou<br>";
}

echo "<hr>";
echo "<p style='color: #999;'>";
echo "<b>📋 Resumo:</b><br>";
echo "<i data-lucide="check-circle" class="icon-sm"></i> Se todos os testes estão verdes = Sistema está funcionando<br>";
echo "<i data-lucide="x-circle" class="icon-sm"></i> Se algum está vermelho = Vê o problema descriotp acima<br>";
echo "<br>";
echo "Delete este arquivo depois: <code>debug_atualizar.php</code>";
echo "</p>";
?>
