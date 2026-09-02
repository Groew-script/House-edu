<?php
require_once "../includes/db.php";
startSecureSession($pdo);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Receive JSON payload
    $input = json_decode(file_get_contents('php://input'), true);
    $raw_tema = isset($input['tema']) ? strtolower(trim($input['tema'])) : 'light';
    $tema_valido = in_array($raw_tema, ['dark', 'escuro']) ? 'dark' : 'light';

    // Salva na sessao
    $_SESSION['tema'] = $tema_valido;

    // Tenta atualizar no banco de dados
    if (isset($_SESSION['utilizador']['ID'])) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET theme_preference = ? WHERE id = ?");
            $stmt->execute([$tema_valido, $_SESSION['utilizador']['ID']]);
            echo json_encode(['success' => true, 'tema' => $tema_valido]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'error' => 'Database error']);
        }
    } else {
        echo json_encode(['success' => true, 'tema' => $tema_valido, 'msg' => 'Saved to session only']);
    }
    exit;
}

echo json_encode(['success' => false, 'error' => 'Requisicao invalida']);
