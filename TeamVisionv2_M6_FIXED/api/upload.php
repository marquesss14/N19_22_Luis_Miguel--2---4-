<?php
ob_start();
/**
 * api/upload.php - Endpoint de upload de ficheiros (Dropzone.js)
 * Lado do servidor completamente separado do cliente. Retorna JSON.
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido.']);
    exit;
}

// Verificar se o ficheiro foi recebido e sem erros
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $erros = [
        UPLOAD_ERR_INI_SIZE   => 'Ficheiro demasiado grande (limite do servidor).',
        UPLOAD_ERR_FORM_SIZE  => 'Ficheiro demasiado grande (limite do formulário).',
        UPLOAD_ERR_PARTIAL    => 'Upload incompleto.',
        UPLOAD_ERR_NO_FILE    => 'Nenhum ficheiro enviado.',
        UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária em falta.',
        UPLOAD_ERR_CANT_WRITE => 'Erro ao escrever no disco.',
    ];
    $codigo = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $msg    = $erros[$codigo] ?? 'Erro desconhecido no upload.';
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

// Configurações
$upload_dir      = __DIR__ . '/../uploads/';
$tipos_permitidos = ['image/jpeg', 'image/png', 'image/gif', 'application/pdf'];
$max_tamanho     = 5 * 1024 * 1024; // 5 MB

// Criar pasta se não existir
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

$file      = $_FILES['file'];
$nome_orig = basename($file['name']);
$tamanho   = $file['size'];

// Verificar tamanho
if ($tamanho > $max_tamanho) {
    echo json_encode(['success' => false, 'message' => 'Ficheiro demasiado grande. Máximo: 5 MB.']);
    exit;
}

// Verificar tipo MIME real (não confiar no cliente)
$tipo = mime_content_type($file['tmp_name']);
if (!in_array($tipo, $tipos_permitidos)) {
    echo json_encode(['success' => false, 'message' => 'Tipo de ficheiro não permitido. Use JPG, PNG, GIF ou PDF.']);
    exit;
}

// Validar extensão também
$ext_permitidas = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];
$ext            = strtolower(pathinfo($nome_orig, PATHINFO_EXTENSION));
if (!in_array($ext, $ext_permitidas)) {
    echo json_encode(['success' => false, 'message' => 'Extensão não permitida.']);
    exit;
}

// Gerar nome único para evitar colisões e path traversal
$nome_ficheiro = uniqid('file_', true) . '.' . $ext;
$destino       = $upload_dir . $nome_ficheiro;

if (!move_uploaded_file($file['tmp_name'], $destino)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao guardar o ficheiro no servidor.']);
    exit;
}

// Registar na base de dados
$link    = connect_db();
$user_id = (int)$_SESSION['user_id'];

try {
    $stmt = $link->prepare(
        "INSERT INTO app_ficheiros (user_id, nome_original, nome_ficheiro, tipo, tamanho)
         VALUES (:uid, :nori, :nfich, :tipo, :tam)"
    );
    $stmt->execute([
        ':uid'   => $user_id,
        ':nori'  => $nome_orig,
        ':nfich' => $nome_ficheiro,
        ':tipo'  => $tipo,
        ':tam'   => $tamanho,
    ]);

    echo json_encode([
        'success'  => true,
        'message'  => 'Upload concluído com sucesso!',
        'ficheiro' => $nome_ficheiro,
        'id'       => (int)$link->lastInsertId(),
    ]);
} catch (PDOException $e) {
    // Se falhou a BD, apagar o ficheiro do disco para não ficar órfão
    if (file_exists($destino)) unlink($destino);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erro ao registar ficheiro na base de dados.']);
}
