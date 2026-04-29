<?php
/**
 * api/contacto.php - API REST para mensagens de contacto
 * GET (admin): listar | POST: enviar | PUT (admin): marcar lida | DELETE (admin): apagar
 * TeamVision - Módulo 6
 */
ob_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../functions/db.php';
require_once __DIR__ . '/../functions/email.php';

$link   = connect_db();
$method = $_SERVER['REQUEST_METHOD'];

if (!$link) {
    ob_end_clean();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de ligação à base de dados.']);
    exit;
}

// Criar tabela automaticamente se não existir
try {
    $link->exec("CREATE TABLE IF NOT EXISTS `app_contactos` (
        `id` int NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `email` varchar(150) NOT NULL,
        `subject` varchar(255) DEFAULT NULL,
        `message` text NOT NULL,
        `lida` tinyint(1) NOT NULL DEFAULT '0',
        `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) { /* tabela já existe */ }

// ── GET: listar mensagens (admin) ────────────────────────────────────────────
if ($method === 'GET') {
    if (!is_admin()) {
        ob_end_clean();
        http_response_code(403);
        echo json_encode(['success'=>false,'message'=>'Sem permissões.']);
        exit;
    }
    try {
        $msgs = $link->query("SELECT * FROM app_contactos ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        $nao_lidas = count(array_filter($msgs, fn($m) => $m['lida'] == 0));
        ob_end_clean();
        echo json_encode(['success' => true, 'mensagens' => $msgs, 'total' => count($msgs), 'nao_lidas' => $nao_lidas]);
    } catch (PDOException $e) {
        ob_end_clean();
        echo json_encode(['success' => true, 'mensagens' => [], 'total' => 0, 'nao_lidas' => 0]);
    }
    exit;
}

// ── POST: enviar mensagem ────────────────────────────────────────────────────
if ($method === 'POST') {
    $input    = json_decode(file_get_contents('php://input'), true);
    $nome     = trim($input['nome']     ?? '');
    $email    = trim($input['email']    ?? '');
    $assunto  = trim($input['assunto']  ?? 'Contacto via Site');
    $mensagem = trim($input['mensagem'] ?? '');

    if (empty($nome) || empty($email) || empty($mensagem)) {
        ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Preencha todos os campos.']); exit;
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Email inválido.']); exit;
    }
    if (strlen($nome)>100 || strlen($mensagem)>2000) {
        ob_end_clean(); echo json_encode(['success'=>false,'message'=>'Dados demasiado longos.']); exit;
    }
    if (empty($assunto)) $assunto = 'Contacto via Site';

    try {
        $stmt = $link->prepare("INSERT INTO app_contactos (name,email,subject,message,lida) VALUES (:n,:e,:s,:m,0)");
        $stmt->execute([
            ':n' => htmlspecialchars($nome,     ENT_QUOTES,'UTF-8'),
            ':e' => $email,
            ':s' => htmlspecialchars($assunto,  ENT_QUOTES,'UTF-8'),
            ':m' => htmlspecialchars($mensagem, ENT_QUOTES,'UTF-8'),
        ]);

        $corpo_user = "
            <h2 style='color:#0d6efd;'>Mensagem Recebida! &#10003;</h2>
            <p>Olá <strong>".htmlspecialchars($nome)."</strong>,</p>
            <p>Recebemos a sua mensagem: <strong>".htmlspecialchars($assunto)."</strong></p>
            <p>Entraremos em contacto brevemente.</p>
            <hr style='border:none;border-top:1px solid #dee2e6;margin:15px 0;'>
            <p style='color:#6c757d;font-size:12px;'>".nl2br(htmlspecialchars($mensagem))."</p>";
        enviar_email($email, 'Confirmação de Contacto - Team Vision', $corpo_user);

        $corpo_admin = "
            <h2 style='color:#dc3545;'>&#128276; Nova Mensagem</h2>
            <p><b>Nome:</b> ".htmlspecialchars($nome)."</p>
            <p><b>Email:</b> ".htmlspecialchars($email)."</p>
            <p><b>Assunto:</b> ".htmlspecialchars($assunto)."</p>
            <p><b>Mensagem:</b><br>".nl2br(htmlspecialchars($mensagem))."</p>";
        enviar_email('admin@teamvision.pt', '[TeamVision] Nova Mensagem: '.$assunto, $corpo_admin);

        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Mensagem enviada! Verifique o seu email.']);
    } catch (PDOException $e) {
        ob_end_clean(); http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao guardar mensagem.']);
    }
    exit;
}

// ── PUT: marcar lida (admin) ──────────────────────────────────────────────────
if ($method === 'PUT') {
    if (!is_admin()) { ob_end_clean(); http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'ID inválido.']); exit; }
    try {
        $link->prepare("UPDATE app_contactos SET lida=1 WHERE id=:id")->execute([':id'=>$id]);
        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Marcada como lida.']);
    } catch (PDOException $e) {
        ob_end_clean(); http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao atualizar.']);
    }
    exit;
}

// ── DELETE: apagar (admin) ─────────────────────────────────────────────────────
if ($method === 'DELETE') {
    if (!is_admin()) { ob_end_clean(); http_response_code(403); echo json_encode(['success'=>false,'message'=>'Sem permissões.']); exit; }
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { ob_end_clean(); echo json_encode(['success'=>false,'message'=>'ID inválido.']); exit; }
    try {
        $link->prepare("DELETE FROM app_contactos WHERE id=:id")->execute([':id'=>$id]);
        ob_end_clean();
        echo json_encode(['success'=>true,'message'=>'Mensagem apagada.']);
    } catch (PDOException $e) {
        ob_end_clean(); http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Erro ao apagar.']);
    }
    exit;
}

ob_end_clean();
http_response_code(405);
echo json_encode(['success'=>false,'message'=>'Método não suportado.']);
