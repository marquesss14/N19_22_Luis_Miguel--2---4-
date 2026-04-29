<?php
/**
 * api/jogadores.php - API REST para gestão do plantel
 * GET: listar | POST: criar (admin) | PUT: editar (admin) | DELETE: apagar (admin)
 * TeamVision - Módulo 6
 */
ob_start(); // captura qualquer output indesejado (warnings PHP, etc.)
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions/db.php';

if (!is_logged_in()) {
    ob_end_clean();
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Não autenticado.']);
    exit;
}

$link   = connect_db();
$method = $_SERVER['REQUEST_METHOD'];

if (!$link) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de ligação à base de dados.']);
    exit;
}

// Criar tabela automaticamente se não existir (evita erro 500)
try {
    $link->exec("CREATE TABLE IF NOT EXISTS `app_jogadores` (
        `id` int NOT NULL AUTO_INCREMENT,
        `nome` varchar(100) NOT NULL,
        `posicao` varchar(5) NOT NULL DEFAULT 'MC',
        `numero` int NOT NULL DEFAULT 0,
        `tipo` enum('titular','suplente') NOT NULL DEFAULT 'titular',
        `golos` int NOT NULL DEFAULT 0,
        `jogos` int NOT NULL DEFAULT 0,
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Inserir dados iniciais se tabela vazia
    $count = $link->query("SELECT COUNT(*) FROM app_jogadores")->fetchColumn();
    if ($count == 0) {
        $link->exec("INSERT INTO `app_jogadores` (`nome`,`posicao`,`numero`,`tipo`,`golos`,`jogos`) VALUES
            ('Rui Silva','GR',1,'titular',0,25),
            ('João Costa','DC',4,'titular',2,24),
            ('Miguel Pinto','DC',5,'titular',1,22),
            ('André Lopes','LA',3,'titular',3,23),
            ('Pedro Santos','LD',2,'titular',2,24),
            ('Carlos Dias','MC',8,'titular',5,25),
            ('Bruno Reis','MC',6,'titular',4,23),
            ('Ricardo Neves','MA',10,'titular',8,24),
            ('Filipe Rocha','PL',7,'titular',12,25),
            ('Tiago Melo','PL',9,'titular',18,25),
            ('Gonçalo Faria','PL',11,'titular',10,22),
            ('Luís Moreira','GR',12,'suplente',0,3),
            ('Vasco Pereira','DC',13,'suplente',1,10),
            ('Nuno Alves','MC',14,'suplente',2,15),
            ('Hugo Ferreira','PL',15,'suplente',5,12),
            ('Diogo Silva','PL',16,'suplente',3,8)");
    }
} catch (PDOException $e) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao inicializar tabela: ' . $e->getMessage()]);
    exit;
}

$posicoes_validas = ['GR','DC','LA','LD','MC','MA','PL'];
$tipos_validos    = ['titular','suplente'];

// ── GET ──────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    try {
        $tipo = trim($_GET['tipo'] ?? '');
        if ($tipo && in_array($tipo, $tipos_validos)) {
            $stmt = $link->prepare("SELECT * FROM app_jogadores WHERE tipo=:t ORDER BY numero ASC");
            $stmt->execute([':t' => $tipo]);
        } else {
            $stmt = $link->query("SELECT * FROM app_jogadores ORDER BY tipo ASC, numero ASC");
        }
        $jogadores = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ob_end_clean();
        echo json_encode(['success' => true, 'jogadores' => $jogadores, 'total' => count($jogadores)]);
    } catch (PDOException $e) {
        ob_end_clean();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erro ao obter jogadores: ' . $e->getMessage()]);
    }
    exit;
}

// ── POST: criar (admin) ───────────────────────────────────────────────────────
if ($method === 'POST') {
    if (!is_admin()) { ob_end_clean(); http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }
    $input   = json_decode(file_get_contents('php://input'), true);
    $nome    = trim($input['nome']    ?? '');
    $posicao = strtoupper(trim($input['posicao'] ?? ''));
    $numero  = (int)($input['numero'] ?? 0);
    $tipo    = trim($input['tipo']    ?? 'titular');
    $golos   = max(0,(int)($input['golos'] ?? 0));
    $jogos   = max(0,(int)($input['jogos'] ?? 0));
    if (strlen($nome) < 2) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Nome inválido.']); exit; }
    if (!in_array($posicao,$posicoes_validas)) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Posição inválida.']); exit; }
    if (!in_array($tipo,$tipos_validos)) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Tipo inválido.']); exit; }
    try {
        $stmt = $link->prepare("INSERT INTO app_jogadores (nome,posicao,numero,tipo,golos,jogos) VALUES (:n,:p,:num,:t,:g,:j)");
        $stmt->execute([':n'=>$nome,':p'=>$posicao,':num'=>$numero,':t'=>$tipo,':g'=>$golos,':j'=>$jogos]);
        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Jogador adicionado!','id'=>(int)$link->lastInsertId()]);
    } catch (PDOException $e) {
        ob_end_clean(); http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao adicionar jogador.']);
    }
    exit;
}

// ── PUT: editar (admin) ───────────────────────────────────────────────────────
if ($method === 'PUT') {
    if (!is_admin()) { ob_end_clean(); http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }
    $id    = (int)($_GET['id'] ?? 0);
    $input = json_decode(file_get_contents('php://input'), true);
    $nome    = trim($input['nome']    ?? '');
    $posicao = strtoupper(trim($input['posicao'] ?? ''));
    $numero  = (int)($input['numero'] ?? 0);
    $tipo    = trim($input['tipo']    ?? 'titular');
    $golos   = max(0,(int)($input['golos'] ?? 0));
    $jogos   = max(0,(int)($input['jogos'] ?? 0));
    if (!$id || strlen($nome)<2 || !in_array($posicao,$posicoes_validas) || !in_array($tipo,$tipos_validos)) {
        ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Dados inválidos.']); exit;
    }
    try {
        $stmt = $link->prepare("UPDATE app_jogadores SET nome=:n,posicao=:p,numero=:num,tipo=:t,golos=:g,jogos=:j WHERE id=:id");
        $stmt->execute([':n'=>$nome,':p'=>$posicao,':num'=>$numero,':t'=>$tipo,':g'=>$golos,':j'=>$jogos,':id'=>$id]);
        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Jogador atualizado!']);
    } catch (PDOException $e) {
        ob_end_clean(); http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao atualizar.']);
    }
    exit;
}

// ── DELETE: apagar (admin) ────────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!is_admin()) { ob_end_clean(); http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'ID inválido.']); exit; }
    try {
        $link->prepare("DELETE FROM app_jogadores WHERE id=:id")->execute([':id'=>$id]);
        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Jogador removido.']);
    } catch (PDOException $e) {
        ob_end_clean(); http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao remover.']);
    }
    exit;
}

ob_end_clean();
http_response_code(405);
echo json_encode(['success'=>false,'message'=>'Método não suportado.']);
