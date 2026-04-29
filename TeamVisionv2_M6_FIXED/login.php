<?php
/**
 * login.php - Página de autenticação
 * TeamVision - Módulo 6
 */
require_once 'auth.php';

// Se já autenticado, redirecionar para o dashboard
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = clean_input($_POST['email']    ?? '');
    $password = $_POST['password']              ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Preencha todos os campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email inválido.';
    } else {
        require_once 'functions/db.php';
        $link = connect_db();
        if ($link) {
            $stmt = $link->prepare("SELECT id, name, email, password, role FROM app_users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {
                // Regenerar ID de sessão para evitar session fixation
                session_regenerate_id(true);

                $_SESSION['auth_user'] = $user['email'];
                $_SESSION['name']      = $user['name'];
                $_SESSION['user_id']   = (int)$user['id'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['email']     = $user['email'];

                // Redirecionar para a página pedida antes do login (se existir)
                $redirect = $_GET['redirect'] ?? 'dashboard.php';
                // Segurança: apenas redirecionar para páginas internas
                if (!preg_match('/^[a-zA-Z0-9_\-]+\.php$/', $redirect)) {
                    $redirect = 'dashboard.php';
                }
                header("Location: {$redirect}");
                exit;
            } else {
                $error = 'Email ou password incorretos.';
            }
        } else {
            $error = 'Erro de ligação à base de dados. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Team Vision</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0d6efd 0%, #0a3d91 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card { border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .toggle-pw  { cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4 col-sm-8">
                <div class="card login-card border-0 p-4">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fa-solid fa-futbol fa-3x text-primary mb-2"></i>
                            <h3 class="fw-bold mt-2">Team Vision</h3>
                            <p class="text-muted small">Gestão de Equipas de Futebol</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger small">
                                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" novalidate>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control"
                                           placeholder="email@exemplo.pt"
                                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                           required autofocus>
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" id="password"
                                           class="form-control" placeholder="••••••••" required>
                                    <span class="input-group-text toggle-pw" onclick="togglePassword()"
                                          title="Mostrar/ocultar password">
                                        <i class="fas fa-eye" id="icon-pw"></i>
                                    </span>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2">
                                <i class="fas fa-sign-in-alt me-2"></i>Entrar
                            </button>
                        </form>

                        <div class="text-center mt-3">
                            <a href="forgot_password.php" class="text-muted small">
                                <i class="fas fa-key me-1"></i>Esqueceu a password?
                            </a>
                        </div>
                    </div>
                </div>

                <p class="text-center text-white-50 small mt-3">
                    <a href="index.php" class="text-white-50 text-decoration-none">
                        <i class="fas fa-arrow-left me-1"></i>Voltar ao início
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function togglePassword() {
        const input  = document.getElementById('password');
        const icon   = document.getElementById('icon-pw');
        const isText = input.type === 'text';
        input.type   = isText ? 'password' : 'text';
        icon.className = isText ? 'fas fa-eye' : 'fas fa-eye-slash';
    }
    </script>
</body>
</html>
