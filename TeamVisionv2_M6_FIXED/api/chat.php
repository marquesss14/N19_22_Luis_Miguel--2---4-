<?php
ob_start();
/**
 * api/chat.php - API REST para o Chat em tempo real
 * Separação total cliente/servidor. Retorna sempre JSON.
 * TeamVision - Módulo 6
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions/db.php';

// Requer autenticação
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado.']);
    exit;
}

$link = connect_db();
if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de ligação à base de dados.']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: buscar mensagens a partir de um ID ─────────────────────────────────
if ($method === 'GET') {
    $desde_id = (int)($_GET['desde'] ?? 0);
    try {
        $stmt = $link->prepare(
            "SELECT id, user_id, user_name, mensagem, created_at
             FROM app_chat
             WHERE id > :desde
             ORDER BY created_at ASC
             LIMIT 50"
        );
        $stmt->execute([':desde' => $desde_id]);
        $msgs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'mensagens' => $msgs]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao obter mensagens.']);
    }
    exit;
}

// ── POST: enviar nova mensagem ──────────────────────────────────────────────
if ($method === 'POST') {
    $input    = json_decode(file_get_contents('php://input'), true);
    $mensagem = trim($input['mensagem'] ?? '');

    if (empty($mensagem)) {
        echo json_encode(['success' => false, 'message' => 'Mensagem vazia.']);
        exit;
    }
    if (strlen($mensagem) > 500) {
        echo json_encode(['success' => false, 'message' => 'Mensagem demasiado longa (máx. 500 caracteres).']);
        exit;
    }

    $user_id   = (int)$_SESSION['user_id'];
    $user_name = $_SESSION['name'] ?? 'Utilizador';

    try {
        $stmt = $link->prepare(
            "INSERT INTO app_chat (user_id, user_name, mensagem) VALUES (:uid, :uname, :msg)"
        );
        $stmt->execute([
            ':uid'   => $user_id,
            ':uname' => $user_name,
            ':msg'   => htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8')
        ]);
        echo json_encode([
            'success' => true,
            'id'      => (int)$link->lastInsertId(),
            'message' => 'Mensagem enviada.'
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao guardar mensagem.']);
    }
    exit;
}

// ── DELETE: apagar mensagem (apenas o próprio utilizador ou admin) ──────────
if ($method === 'DELETE') {
    $id      = (int)($_GET['id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'ID inválido.']);
        exit;
    }

    try {
        // Admin pode apagar qualquer mensagem; utilizador apenas as suas
        if (is_admin()) {
            $stmt = $link->prepare("DELETE FROM app_chat WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $link->prepare("DELETE FROM app_chat WHERE id = :id AND user_id = :uid");
            $stmt->execute([':id' => $id, ':uid' => $user_id]);
        }
        echo json_encode(['success' => true, 'message' => 'Mensagem eliminada.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao eliminar mensagem.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Método não suportado.']);
