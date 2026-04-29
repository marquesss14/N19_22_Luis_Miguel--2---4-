<?php
/**
 * edit_user.php - Editar dados de utilizador (só admin)
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_admin()) { header('Location: dashboard.php'); exit; }
require_once 'functions/db.php';

$link = connect_db();
$id   = (int)($_GET['id'] ?? 0);

if (!$id) { header('Location: admin_users.php'); exit; }

$stmt = $link->prepare("SELECT * FROM app_users WHERE id = :id");
$stmt->execute([':id' => $id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { header('Location: admin_users.php'); exit; }

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'dados';

    // ── Guardar nome e perfil ─────────────────────────────────────────────
    if ($acao === 'dados') {
        $name = clean_input($_POST['name'] ?? '');
        $role = in_array($_POST['role'] ?? '', ['admin', 'user']) ? $_POST['role'] : 'user';

        if (strlen($name) < 2) {
            $error = 'O nome deve ter pelo menos 2 caracteres.';
        } else {
            $link->prepare("UPDATE app_users SET name = :n, role = :r WHERE id = :id")
                 ->execute([':n' => $name, ':r' => $role, ':id' => $id]);
            $success      = 'Dados atualizados com sucesso!';
            $user['name'] = $name;
            $user['role'] = $role;
        }
    }

    // ── Alterar password (admin pode mudar a de qualquer utilizador) ──────
    if ($acao === 'password') {
        $nova_pass    = $_POST['nova_pass']    ?? '';
        $confirmar    = $_POST['confirmar_pass'] ?? '';

        if (strlen($nova_pass) < 6) {
            $error = 'A nova password deve ter pelo menos 6 caracteres.';
        } elseif ($nova_pass !== $confirmar) {
            $error = 'As passwords não coincidem.';
        } else {
            $hash = password_hash($nova_pass, PASSWORD_DEFAULT);
            $link->prepare("UPDATE app_users SET password = :p WHERE id = :id")
                 ->execute([':p' => $hash, ':id' => $id]);
            $success = 'Password do utilizador <strong>' . htmlspecialchars($user['name']) . '</strong> alterada com sucesso!';
        }
    }
}

include 'header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm p-4" style="border-radius:15px;">
            <h4 class="fw-bold mb-4">
                <i class="fas fa-user-edit text-primary me-2"></i>Editar Utilizador
            </h4>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i><?= $success ?>
                </div>
            <?php endif; ?>

            <!-- Formulário: Dados gerais -->
            <form method="POST" class="mb-4">
                <input type="hidden" name="acao" value="dados">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nome <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control"
                           value="<?= htmlspecialchars($user['name']) ?>"
                           minlength="2" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email <small class="text-muted">(não editável)</small></label>
                    <input type="email" class="form-control bg-light"
                           value="<?= htmlspecialchars($user['email']) ?>" disabled>
                    <div class="form-text text-muted">O email não pode ser alterado por razões de segurança.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Perfil</label>
                    <select name="role" class="form-select"
                            <?= $user['email'] === $_SESSION['auth_user'] ? 'disabled title="Não pode alterar o seu próprio perfil"' : '' ?>>
                        <option value="user"  <?= $user['role'] === 'user'  ? 'selected' : '' ?>>Utilizador</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
                    </select>
                    <?php if ($user['email'] === $_SESSION['auth_user']): ?>
                        <input type="hidden" name="role" value="<?= htmlspecialchars($user['role']) ?>">
                        <div class="form-text text-muted">Não pode alterar o seu próprio perfil.</div>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary fw-bold flex-grow-1">
                        <i class="fas fa-save me-2"></i>Guardar Dados
                    </button>
                    <a href="admin_users.php" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Cancelar
                    </a>
                </div>
            </form>

            <hr>

            <!-- Formulário: Alterar password -->
            <div class="mt-3">
                <h6 class="fw-bold mb-3 text-danger">
                    <i class="fas fa-key me-2"></i>Alterar Password
                    <?php if ($user['email'] === $_SESSION['auth_user']): ?>
                        <small class="text-muted fw-normal">(a sua própria conta)</small>
                    <?php endif; ?>
                </h6>
                <form method="POST">
                    <input type="hidden" name="acao" value="password">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nova Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="nova_pass" id="nova_pass" class="form-control"
                                   placeholder="Mínimo 6 caracteres" minlength="6" required>
                            <span class="input-group-text" style="cursor:pointer;"
                                  onclick="togglePass('nova_pass','icon1')" title="Mostrar/ocultar">
                                <i class="fas fa-eye" id="icon1"></i>
                            </span>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Confirmar Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" name="confirmar_pass" id="confirmar_pass" class="form-control"
                                   placeholder="Repetir nova password" minlength="6" required>
                            <span class="input-group-text" style="cursor:pointer;"
                                  onclick="togglePass('confirmar_pass','icon2')" title="Mostrar/ocultar">
                                <i class="fas fa-eye" id="icon2"></i>
                            </span>
                        </div>
                        <div id="pass-match-msg" class="form-text mt-1"></div>
                    </div>
                    <button type="submit" class="btn btn-danger fw-bold w-100"
                            onclick="return confirm('Tem a certeza que quer alterar a password de <?= htmlspecialchars(addslashes($user['name'])) ?>?')">
                        <i class="fas fa-key me-2"></i>Alterar Password
                    </button>
                </form>
            </div>

<script>
function togglePass(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    const isText = input.type === 'text';
    input.type   = isText ? 'password' : 'text';
    icon.className = isText ? 'fas fa-eye' : 'fas fa-eye-slash';
}

// Validação em tempo real: as duas passwords coincidem?
['nova_pass','confirmar_pass'].forEach(id => {
    document.getElementById(id).addEventListener('input', function() {
        const p1  = document.getElementById('nova_pass').value;
        const p2  = document.getElementById('confirmar_pass').value;
        const msg = document.getElementById('pass-match-msg');
        if (!p2) { msg.innerHTML = ''; return; }
        if (p1 === p2) {
            msg.innerHTML = '<span class="text-success"><i class="fas fa-check me-1"></i>As passwords coincidem.</span>';
        } else {
            msg.innerHTML = '<span class="text-danger"><i class="fas fa-times me-1"></i>As passwords não coincidem.</span>';
        }
    });
});
</script>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
