<?php
ob_start();
/**
 * api/noticias.php - API REST para notícias com paginação
 * GET: listar (paginado) | POST: criar (admin) | DELETE: apagar (admin)
 * TeamVision - Módulo 6
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../functions/db.php';
require_once __DIR__ . '/../auth.php';

$link   = connect_db();
$method = $_SERVER['REQUEST_METHOD'];

if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de ligação à base de dados.']);
    exit;
}

// ── GET: listar notícias com paginação ───────────────────────────────────────
if ($method === 'GET') {
    $limit     = min((int)($_GET['limit'] ?? 6), 100);
    $pagina    = max((int)($_GET['pagina'] ?? 1), 1);
    $offset    = ($pagina - 1) * $limit;
    $categoria = trim($_GET['categoria'] ?? '');
    $cats_validas = ['Geral','Competição','Clube','Transferências'];

    try {
        // Total de registos (para paginação)
        if ($categoria && in_array($categoria, $cats_validas)) {
            $stmtTotal = $link->prepare("SELECT COUNT(*) FROM app_noticias WHERE categoria = :cat");
            $stmtTotal->execute([':cat' => $categoria]);
        } else {
            $stmtTotal = $link->query("SELECT COUNT(*) FROM app_noticias");
        }
        $total_registos = (int)$stmtTotal->fetchColumn();
        $total_paginas  = max(1, (int)ceil($total_registos / $limit));

        // Registos da página atual
        if ($categoria && in_array($categoria, $cats_validas)) {
            $stmt = $link->prepare(
                "SELECT id,titulo,resumo,categoria,created_at FROM app_noticias
                 WHERE categoria = :cat ORDER BY created_at DESC LIMIT :lim OFFSET :off"
            );
            $stmt->bindValue(':cat', $categoria, PDO::PARAM_STR);
        } else {
            $stmt = $link->prepare(
                "SELECT id,titulo,resumo,categoria,created_at FROM app_noticias
                 ORDER BY created_at DESC LIMIT :lim OFFSET :off"
            );
        }
        $stmt->bindValue(':lim', $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $noticias = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success'        => true,
            'noticias'       => $noticias,
            'total'          => $total_registos,
            'total_paginas'  => $total_paginas,
            'pagina_atual'   => $pagina,
            'limit'          => $limit,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao obter notícias.']);
    }
    exit;
}

// ── POST: criar notícia (admin) ──────────────────────────────────────────────
if ($method === 'POST') {
    if (!is_admin()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }

    $input     = json_decode(file_get_contents('php://input'), true);
    $titulo    = trim($input['titulo']    ?? '');
    $resumo    = trim($input['resumo']    ?? '');
    $categoria = trim($input['categoria'] ?? 'Geral');
    $user_id   = (int)$_SESSION['user_id'];
    $cats_validas = ['Geral','Competição','Clube','Transferências'];

    if (empty($titulo) || empty($resumo)) { echo json_encode(['success'=>false,'message'=>'Título e resumo são obrigatórios.']); exit; }
    if (strlen($titulo) > 255)            { echo json_encode(['success'=>false,'message'=>'Título demasiado longo.']); exit; }
    if (!in_array($categoria, $cats_validas)) $categoria = 'Geral';

    try {
        $stmt = $link->prepare("INSERT INTO app_noticias (titulo,resumo,categoria,user_id) VALUES (:t,:r,:c,:u)");
        $stmt->execute([':t'=>$titulo,':r'=>$resumo,':c'=>$categoria,':u'=>$user_id]);
        echo json_encode(['success'=>true,'message'=>'Notícia publicada!','id'=>(int)$link->lastInsertId()]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao criar notícia.']);
    }
    exit;
}

// ── DELETE: apagar notícia (admin) ───────────────────────────────────────────
if ($method === 'DELETE') {
    if (!is_admin()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }

    $id = (int)($_GET['id'] ?? 0);
    if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'ID inválido.']); exit; }

    try {
        $stmt = $link->prepare("DELETE FROM app_noticias WHERE id=:id");
        $stmt->execute([':id'=>$id]);
        echo json_encode($stmt->rowCount() > 0
            ? ['success'=>true,'message'=>'Notícia eliminada.']
            : ['success'=>false,'message'=>'Notícia não encontrada.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao eliminar.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success'=>false,'message'=>'Método não suportado.']);
