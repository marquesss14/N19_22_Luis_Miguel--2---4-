<?php
/**
 * delete_file.php - Eliminar ficheiro do disco e da BD
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_logged_in()) { header('Location: login.php'); exit; }
require_once 'functions/db.php';

$file    = basename($_GET['file'] ?? '');
$user_id = (int)$_SESSION['user_id'];

if ($file) {
    $link = connect_db();
    try {
        // Verificar que o ficheiro pertence ao utilizador autenticado
        $stmt = $link->prepare("SELECT id FROM app_ficheiros WHERE nome_ficheiro = :f AND user_id = :uid");
        $stmt->execute([':f' => $file, ':uid' => $user_id]);
        $row = $stmt->fetch();

        if ($row) {
            // Eliminar ficheiro do disco
            $path = __DIR__ . '/uploads/' . $file;
            if (file_exists($path)) unlink($path);

            // Eliminar registo da BD
            $link->prepare("DELETE FROM app_ficheiros WHERE id = :id")->execute([':id' => $row['id']]);
        }
    } catch (PDOException $e) {
        error_log("Erro ao apagar ficheiro: " . $e->getMessage());
    }
}

header('Location: documentos.php');
exit;
