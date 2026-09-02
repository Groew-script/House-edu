<?php
/**
 * Teste DIRETO da atualização
 * Sem redirecção - diz te o erro imediatamente
 */

session_start();
include_once("../conexao.php");

if (!isset($_SESSION['utilizador'])) {
    header("Location: ../Login/");
    exit;
}

$usuario_id = $_SESSION['utilizador']['ID'];

// Busca o canal
$query_canal = "SELECT * FROM canal WHERE usuario_id = ?";
$stmt_c = mysqli_prepare($conexao, $query_canal);
mysqli_stmt_bind_param($stmt_c, "i", $usuario_id);
mysqli_stmt_execute($stmt_c);
$res_canal = mysqli_stmt_get_result($stmt_c);
$meu_canal = mysqli_fetch_assoc($res_canal);

if (!$meu_canal) {
    die("<i data-lucide="x-circle" class="icon-sm"></i> Canal não encontrado");
}

// Processar formulário
$resultado = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
    $descricao = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';
    
    echo "<h2>📋 Teste de Atualização</h2>";
    echo "Nome: <strong>" . htmlspecialchars($nome) . "</strong><br>";
    echo "Descrição: <strong>" . htmlspecialchars($descricao) . "</strong><br><br>";
    
    if (empty($nome)) {
        echo "<i data-lucide="x-circle" class="icon-sm"></i> <strong>ERRO:</strong> Nome não pode estar vazio<br>";
    } else {
        // Fazer o UPDATE
        $query = "UPDATE canal SET nome = ?, descricao = ? WHERE id = ?";
        $stmt = mysqli_prepare($conexao, $query);
        
        if (!$stmt) {
            echo "<i data-lucide="x-circle" class="icon-sm"></i> <strong>ERRO ao preparar query:</strong> " . mysqli_error($conexao) . "<br>";
        } else {
            mysqli_stmt_bind_param($stmt, "ssi", $nome, $descricao, $meu_canal['id']);
            
            if (mysqli_stmt_execute($stmt)) {
                $linhas = mysqli_stmt_affected_rows($stmt);
                echo "<i data-lucide="check-circle" class="icon-sm"></i> <strong>UPDATE EXECUTADO!</strong><br>";
                echo "Linhas afetadas: <strong>$linhas</strong><br><br>";
                
                // Verificar
                $verify_query = "SELECT nome, descricao FROM canal WHERE id = ?";
                $verify_stmt = mysqli_prepare($conexao, $verify_query);
                mysqli_stmt_bind_param($verify_stmt, "i", $meu_canal['id']);
                mysqli_stmt_execute($verify_stmt);
                $verify_result = mysqli_stmt_get_result($verify_stmt);
                $verify = mysqli_fetch_assoc($verify_result);
                
                echo "<strong>Verificação da base de dados:</strong><br>";
                echo "Nome guardado: <strong>" . htmlspecialchars($verify['nome']) . "</strong><br>";
                echo "Descrição guardada: <strong>" . htmlspecialchars($verify['descricao']) . "</strong><br>";
                
                if ($verify['nome'] === $nome && $verify['descricao'] === $descricao) {
                    echo "<br><i data-lucide="check-circle" class="icon-sm"></i> <strong style='color: green;'>DADOS ATUALIZADOS CORRETAMENTE NA BASE DE DADOS!</strong>";
                } else {
                    echo "<br>⚠️ UPDATE executado mas dados não correspondem!";
                }
            } else {
                echo "<i data-lucide="x-circle" class="icon-sm"></i> <strong>ERRO ao executar UPDATE:</strong> " . mysqli_error($conexao) . "<br>";
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste Direto - Atualizar Canal</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Outfit', Arial, sans-serif;
            background: #F4F7FE;
            padding: 20px;
            color: #1B2559;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        h1 {
            color: #004AAD;
            margin-bottom: 20px;
        }
        h2 {
            color: #004AAD;
            font-size: 20px;
            margin-top: 20px;
            margin-bottom: 15px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 700;
            margin-bottom: 8px;
            color: #1B2559;
        }
        input[type="text"],
        textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #E0E5F2;
            border-radius: 8px;
            font-family: inherit;
            font-size: 14px;
            transition: all 0.3s;
        }
        input[type="text"]:focus,
        textarea:focus {
            outline: none;
            border-color: #004AAD;
            box-shadow: 0 0 0 3px rgba(0, 74, 173, 0.1);
        }
        textarea {
            resize: vertical;
            min-height: 80px;
        }
        button {
            background: linear-gradient(135deg, #004AAD 0%, #0055cc 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 74, 173, 0.3);
        }
        .info-box {
            background: #F4F7FE;
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #004AAD;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .result {
            background: #DCFCE7;
            border: 1px solid #16A34A;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            color: #16A34A;
        }
        .error-result {
            background: #FEE2E2;
            border: 1px solid #DC2626;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            color: #DC2626;
        }
        strong {
            font-weight: 700;
        }
    </style>
    <script src="../assets/js/lucide.min.js"></script>
</head>
<body>
    <div class="container">
        <h1>🧪 Teste Direto - Atualizar Canal</h1>
        
        <div class="info-box">
            <strong>📌 Este teste não redireciona.</strong> Se houver erro, verás aqui. Dados atuais:<br>
            Nome: <strong><?= htmlspecialchars($meu_canal['nome']) ?></strong><br>
            Descrição: <strong><?= htmlspecialchars($meu_canal['descricao'] ?? '(vazia)') ?></strong>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label for="nome">Nome do Canal</label>
                <input 
                    type="text" 
                    id="nome" 
                    name="nome" 
                    value="<?= htmlspecialchars($meu_canal['nome']) ?>"
                    required
                >
            </div>
            
            <div class="form-group">
                <label for="descricao">Descrição</label>
                <textarea 
                    id="descricao" 
                    name="descricao"
                ><?= htmlspecialchars($meu_canal['descricao'] ?? '') ?></textarea>
            </div>
            
            <button type="submit"><i data-lucide="save" class="icon-sm"></i> Testar Atualização</button>
        </form>
        
        <p style="margin-top: 30px; text-align: center; color: #64748B; font-size: 13px;">
            <a href="./" style="color: #004AAD; text-decoration: none;">← Voltar ao Canal</a>
        </p>
    </div>
<script>if (typeof lucide !== 'undefined') { lucide.createIcons(); }</script>
</body>
</html>
