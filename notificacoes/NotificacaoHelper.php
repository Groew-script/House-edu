<?php
include_once("../conexao.php");

/**
 * Função para criar uma notificação para um usuário
 * 
 * @param int $usuario_id - ID do usuário
 * @param string $titulo - Título da notificação
 * @param string $mensagem - Mensagem da notificação
 * @param string $tipo - Tipo da notificação (default: 'geral')
 * @param string $link - Link opcional para a notificação
 * @return bool - Retorna true se criada com sucesso, false caso contrário
 */
function criarNotificacao($usuario_id, $titulo, $mensagem, $tipo = 'geral', $link = null) {
    global $conexao;
    
    $query = "INSERT INTO notificacoes (usuario_id, titulo, mensagem, tipo, link) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conexao, $query);
    
    if (!$stmt) {
        return false;
    }
    
    mysqli_stmt_bind_param($stmt, "issss", $usuario_id, $titulo, $mensagem, $tipo, $link);
    $resultado = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    return $resultado;
}

/**
 * Função para marcar uma notificação como lida
 * 
 * @param int $notif_id - ID da notificação
 * @return bool - Retorna true se marcada com sucesso
 */
function marcarNotificacaoComoLida($notif_id) {
    global $conexao;
    
    $query = "UPDATE notificacoes SET lida = 1 WHERE id = ?";
    $stmt = mysqli_prepare($conexao, $query);
    mysqli_stmt_bind_param($stmt, "i", $notif_id);
    $resultado = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    return $resultado;
}

/**
 * Função para buscar notificações não lidas de um usuário
 * 
 * @param int $usuario_id - ID do usuário
 * @return int - Número de notificações não lidas
 */
function obterTotalNotificacoesNaoLidas($usuario_id) {
    global $conexao;
    
    $query = "SELECT COUNT(*) as total FROM notificacoes WHERE usuario_id = ? AND lida = 0";
    $stmt = mysqli_prepare($conexao, $query);
    mysqli_stmt_bind_param($stmt, "i", $usuario_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $row['total'];
}
?>