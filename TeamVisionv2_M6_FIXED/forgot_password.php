<?php
/**
 * forgot_password.php - Recuperação de password via email com token
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
require_once 'functions/db.php';
require_once 'functions/email.php';

// Se já autenticado, redirecionar
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean_input($_POST['email'] ?? '');

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor insira um email válido.';
    } else {
        $link = connect_db();
        if ($link) {
            $stmt = $link->prepare("SELECT id FROM app_users WHERE email = :e");
            $stmt->execute([':e' => $email]);

            if ($stmt->fetch()) {
                // Gerar token seguro
                $token = bin2hex(random_bytes(32));

                // Guardar token na BD (com validade implícita — pode adicionar coluna expires_at)
                $link->prepare("UPDATE app_users SET reset_token = :t WHERE email = :e")
                     ->execute([':t' => $token, ':e' => $email]);

                $link_reset = "http://localhost/TeamVisionv2_M6/reset_password.php?email="
                            . urlencode($email) . "&token=" . $token;

                $corpo = "
                    <h2 style='color:#0d6efd;'>Recuperação de Password</h2>
                    <p>Recebemos um pedido de recuperação de password para a conta associada a este email.</p>
                    <p>Clique no botão abaixo para redefinir a sua password:</p>
                    <div style='text-align:center; margin:25px 0;'>
                        <a href='{$link_reset}'
                           style='background:#0d6efd; color:#fff; padding:14px 28px;
                                  border-radius:8px; text-decoration:none; font-weight:bold;
                                  display:inline-block;'>
                           Redefinir Password
                        </a>
                    </div>
                    <p style='color:#6c757d; font-size:12px;'>
                        Este link é válido por 24 horas.<br>
                        Se não solicitou esta alteração, ignore este email.
                    </p>
                ";
                enviar_email($email, 'Recuperação de Password - Team Vision', $corpo);
            }

            // Sempre mostrar a mesma mensagem (segurança — não revelar se email existe)
            $success = 'Se o email existir na nossa plataforma, receberá um link de recuperação em breve.';
        } else {
            $error = 'Erro de ligação. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Password - Team Vision</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #0d6efd 0%, #0a3d91 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .card { border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4 col-sm-8">
                <div class="card border-0 p-4">
                    <div class="card-body">
                        <div class="text-center mb-4">
                            <i class="fas fa-key fa-3x text-primary mb-3"></i>
                            <h4 class="fw-bold">Recuperar Password</h4>
                            <p class="text-muted small">
                                Insira o seu email e enviaremos um link para redefinir a sua password.
                            </p>
                        </div>

                        <?php if ($success): ?>
                            <div class="alert alert-success small">
                                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger small">
                                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Email</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control"
                                           placeholder="email@exemplo.pt" required autofocus>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 fw-bold py-2" data-no-load>
                                <i class="fas fa-paper-plane me-2"></i>Enviar Link de Recuperação
                            </button>
                        </form>

                        <div class="text-center mt-3">
                            <a href="login.php" class="text-muted small">
                                <i class="fas fa-arrow-left me-1"></i>Voltar ao Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
