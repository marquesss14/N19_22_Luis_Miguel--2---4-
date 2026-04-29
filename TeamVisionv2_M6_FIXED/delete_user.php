<?php
/**
 * delete_user.php - Apagar utilizador (só admin)
 * Não permite que um admin apague a sua própria conta.
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_admin()) { header('Location: dashboard.php'); exit; }
require_once 'functions/db.php';

$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $link = connect_db();
    // Verificar que não é a própria conta do admin
    $stmt = $link->prepare("SELECT email FROM app_users WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $u = $stmt->fetch();

    if ($u && $u['email'] !== $_SESSION['auth_user']) {
        $link->prepare("DELETE FROM app_users WHERE id = :id")->execute([':id' => $id]);
    }
}

header('Location: admin_users.php');
exit;
