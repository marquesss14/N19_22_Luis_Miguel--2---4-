<?php
ob_start();
/**
 * api/ficheiros.php - Listar e apagar ficheiros do utilizador
 * GET: lista ficheiros do utilizador autenticado
 * DELETE: apaga um ficheiro (disco + BD), verificando que é do próprio utilizador
 * TeamVision - Módulo 6
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions/db.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado.']);
    exit;
}

$link    = connect_db();
$user_id = (int)$_SESSION['user_id'];
$method  = $_SERVER['REQUEST_METHOD'];

if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de ligação à base de dados.']);
    exit;
}

// ── GET: listar ficheiros do utilizador ─────────────────────────────────────
if ($method === 'GET') {
    try {
        // Admin vê todos os ficheiros; utilizador normal vê só os seus
        if (is_admin() && isset($_GET['todos'])) {
            $stmt = $link->prepare(
                "SELECT f.id, f.user_id, u.name as user_name, f.nome_original,
                        f.nome_ficheiro, f.tipo, f.tamanho, f.created_at
                 FROM app_ficheiros f
                 LEFT JOIN app_users u ON f.user_id = u.id
                 ORDER BY f.created_at DESC"
            );
            $stmt->execute();
        } else {
            $stmt = $link->prepare(
                "SELECT id, user_id, nome_original, nome_ficheiro, tipo, tamanho, created_at
                 FROM app_ficheiros
                 WHERE user_id = :uid
                 ORDER BY created_at DESC"
            );
            $stmt->execute([':uid' => $user_id]);
        }
        $ficheiros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'ficheiros' => $ficheiros, 'total' => count($ficheiros)]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao listar ficheiros.']);
    }
    exit;
}

// ── DELETE: apagar ficheiro ──────────────────────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'ID inválido.']);
        exit;
    }

    try {
        // Verificar que o ficheiro existe e pertence ao utilizador (ou admin)
        if (is_admin()) {
            $stmt = $link->prepare("SELECT nome_ficheiro FROM app_ficheiros WHERE id = :id");
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $link->prepare("SELECT nome_ficheiro FROM app_ficheiros WHERE id = :id AND user_id = :uid");
            $stmt->execute([':id' => $id, ':uid' => $user_id]);
        }
        $fich = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fich) {
            echo json_encode(['success' => false, 'message' => 'Ficheiro não encontrado ou sem permissão.']);
            exit;
        }

        // Apagar do disco
        $path = __DIR__ . '/../uploads/' . $fich['nome_ficheiro'];
        if (file_exists($path)) {
            unlink($path);
        }

        // Apagar da BD
        $link->prepare("DELETE FROM app_ficheiros WHERE id = :id")->execute([':id' => $id]);

        echo json_encode(['success' => true, 'message' => 'Ficheiro eliminado com sucesso.']);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao eliminar ficheiro.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Método não suportado.']);
