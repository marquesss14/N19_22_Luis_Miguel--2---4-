<?php
ob_start();
/**
 * api/newsletter.php - API para subscrição de newsletter
 * Verifica duplicados, guarda na BD e envia email de confirmação.
 * TeamVision - Módulo 6
 */
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../functions/db.php';
require_once __DIR__ . '/../functions/email.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$email = filter_var(trim($input['email'] ?? ''), FILTER_VALIDATE_EMAIL);

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Por favor insira um email válido.']);
    exit;
}

$link = connect_db();
if (!$link) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro de ligação à base de dados.']);
    exit;
}

try {
    // Verificar se já está subscrito
    $stmt = $link->prepare("SELECT id FROM app_newsletter WHERE email = :e");
    $stmt->execute([':e' => $email]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Este email já está subscrito na newsletter!']);
        exit;
    }

    // Inserir nova subscrição
    $link->prepare("INSERT INTO app_newsletter (email) VALUES (:e)")->execute([':e' => $email]);

    // Email de confirmação ao subscritor
    $corpo = "
        <h2 style='color:#0d6efd;'>Subscrição Confirmada! &#9917;</h2>
        <p>Olá,</p>
        <p>A sua subscrição da <strong>newsletter do Team Vision</strong> foi confirmada com sucesso.</p>
        <p>Irá receber as últimas novidades e resultados da equipa diretamente no seu email.</p>
        <br>
        <p style='color:#6c757d; font-size:12px;'>
            Para cancelar a subscrição, contacte-nos em
            <a href='mailto:info@teamvision.pt'>info@teamvision.pt</a>
        </p>
    ";
    enviar_email($email, 'Confirmação de Newsletter - Team Vision', $corpo);

    echo json_encode([
        'success' => true,
        'message' => 'Subscrito com sucesso! Verifique o seu email de confirmação.'
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao processar a subscrição.']);
}
