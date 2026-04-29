<?php
if (session_status() === PHP_SESSION_NONE) session_start();

/**
 * Verifica se o utilizador está autenticado (sessão ativa).
 * @return bool true se existir sessão autenticada
 */
function is_logged_in() {
    return isset($_SESSION['auth_user']);
}

/**
 * Verifica se o utilizador autenticado tem perfil de administrador.
 * @return bool true se for admin
 */
function is_admin() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Obtém os dados completos do utilizador autenticado a partir da BD.
 * @return array|null Array associativo com os dados ou null
 */
function get_logged_user() {
    if (!is_logged_in()) return null;

    require_once __DIR__ . '/functions/db.php';
    $link = connect_db();
    if (!$link) return null;

    try {
        // esconder created_at  se nao existir 
        $stmt = $link->prepare("SELECT id, name, email, role FROM app_users WHERE email = :email");
        $stmt->bindParam(":email", $_SESSION['auth_user'], PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    } catch (PDOException $e) {
        return null;
    }
}


function logout() {
    session_unset();
    session_destroy();
}


function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Atualiza a password de um utilizador na BD.
 * @param string $email Email do utilizador
 * @param string $password Nova password (texto limpo)
 * @return bool true se atualizado com sucesso
 */
function update_user_password($email, $password) {
    require_once __DIR__ . '/functions/db.php';
    $link = connect_db();
    if (!$link) return false;

    try {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $link->prepare("UPDATE app_users SET password = :password WHERE email = :email");
        $stmt->bindParam(":password", $hash, PDO::PARAM_STR);
        $stmt->bindParam(":email", $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}
?>
