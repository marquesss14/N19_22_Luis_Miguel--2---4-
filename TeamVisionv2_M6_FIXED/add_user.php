<?php
/**
 * add_user.php - Adicionar novo utilizador (só admin)
 * Envia email de boas-vindas após criação.
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_admin()) { header('Location: dashboard.php'); exit; }
require_once 'functions/db.php';
require_once 'functions/email.php';

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = clean_input($_POST['name']     ?? '');
    $email    = clean_input($_POST['email']    ?? '');
    $password = $_POST['password']              ?? '';
    $role     = in_array($_POST['role'] ?? '', ['admin', 'user']) ? $_POST['role'] : 'user';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Preencha todos os campos.';
    } elseif (strlen($name) < 2) {
        $error = 'O nome deve ter pelo menos 2 caracteres.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido.';
    } elseif (strlen($password) < 6) {
        $error = 'A password deve ter pelo menos 6 caracteres.';
    } else {
        $link = connect_db();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $link->prepare("INSERT INTO app_users (name, email, password, role) VALUES (:n,:e,:p,:r)");
            $stmt->execute([':n' => $name, ':e' => $email, ':p' => $hash, ':r' => $role]);

            // Email de boas-vindas ao novo utilizador
            $corpo = "
                <h2 style='color:#0d6efd;'>Bem-vindo ao Team Vision! &#9917;</h2>
                <p>Olá <strong>" . htmlspecialchars($name) . "</strong>,</p>
                <p>A sua conta foi criada com sucesso na plataforma <strong>Team Vision</strong>.</p>
                <table style='background:#f8f9fa; padding:15px; border-radius:8px; width:100%;'>
                    <tr><td><strong>Email:</strong></td><td>" . htmlspecialchars($email) . "</td></tr>
                    <tr><td><strong>Perfil:</strong></td><td>" . ucfirst($role) . "</td></tr>
                </table>
                <div style='text-align:center; margin:25px 0;'>
                    <a href='http://localhost/TeamVisionv2_M6/login.php'
                       style='background:#0d6efd; color:#fff; padding:12px 24px;
                              border-radius:8px; text-decoration:none; font-weight:bold;
                              display:inline-block;'>
                        Entrar na Plataforma
                    </a>
                </div>
                <p style='color:#6c757d; font-size:12px;'>
                    Por razões de segurança, a sua password não é incluída neste email.
                    Se não reconhece esta conta, contacte o administrador.
                </p>
            ";
            enviar_email($email, 'Bem-vindo ao Team Vision!', $corpo);
            $success = "Utilizador <strong>" . htmlspecialchars($name) . "</strong> criado com sucesso! Email de boas-vindas enviado.";

        } catch (PDOException $e) {
            $error = 'Este email já está registado ou ocorreu um erro. Tente outro email.';
        }
    }
}

include 'header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-4" style="border-radius:15px;">
            <h4 class="fw-bold mb-4">
                <i class="fas fa-user-plus text-success me-2"></i>Novo Utilizador
            </h4>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nome <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control"
                           placeholder="Nome completo" minlength="2" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control"
                           placeholder="email@exemplo.pt" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" id="password" class="form-control"
                           minlength="6" placeholder="Mínimo 6 caracteres" required>
                    <div class="form-text text-muted">Mínimo 6 caracteres.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Perfil</label>
                    <select name="role" class="form-select">
                        <option value="user">Utilizador</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success fw-bold flex-grow-1">
                        <i class="fas fa-save me-2"></i>Criar Utilizador
                    </button>
                    <a href="admin_users.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
