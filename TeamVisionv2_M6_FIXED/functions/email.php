<?php
/**
 * functions/email.php - Envio de email com PHPMailer via SMTP
 *
 * CONFIGURAÇÃO SMTP (altere para as suas credenciais):
 *   - Para Gmail: ative "Acesso a app menos segura" ou use uma App Password
 *   - Para Mailtrap (teste local): use as credenciais do Mailtrap.io
 *   - Para produção: use SendGrid, Mailgun, etc.
 *
 * TeamVision - Módulo 6
 */

// ── Configuração SMTP ────────────────────────────────────────────────────────
define('SMTP_HOST',     'smtp.gmail.com');   // servidor SMTP
define('SMTP_PORT',     587);                // 587 = TLS | 465 = SSL
define('SMTP_USER',     'noreply@teamvision.pt');  // email remetente
define('SMTP_PASS',     'SUA_APP_PASSWORD_AQUI');  // password / app password
define('SMTP_FROM_NAME','Team Vision');
define('SMTP_SECURE',   'tls');              // 'tls' ou 'ssl'

/**
 * Envia email HTML usando PHPMailer (se disponível) ou mail() como fallback.
 *
 * @param string $para    Email do destinatário
 * @param string $assunto Assunto do email
 * @param string $corpo   Corpo HTML do email
 * @return bool           true se enviado com sucesso
 */
function enviar_email(string $para, string $assunto, string $corpo): bool
{
    // Template HTML profissional
    $html = '<!DOCTYPE html><html lang="pt"><head><meta charset="UTF-8"></head>
    <body style="font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px;">
        <div style="max-width:600px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.1);">
            <div style="background:#0d6efd;padding:25px;text-align:center;">
                <h1 style="color:#fff;margin:0;font-size:22px;">&#9917; Team Vision</h1>
            </div>
            <div style="padding:30px;">' . $corpo . '</div>
            <div style="background:#f8f9fa;padding:15px;text-align:center;font-size:12px;color:#6c757d;border-top:1px solid #dee2e6;">
                &copy; ' . date('Y') . ' Team Vision &middot; Todos os direitos reservados<br>
                <small>Email automático &mdash; não responda a esta mensagem.</small>
            </div>
        </div>
    </body></html>';

    // Tentar PHPMailer (se instalado via Composer)
    $phpmailer_path = __DIR__ . '/../vendor/autoload.php';
    if (file_exists($phpmailer_path)) {
        return _enviar_phpmailer($para, $assunto, $html);
    }

    // Fallback: mail() nativo (funciona em produção com sendmail configurado)
    return _enviar_mail_nativo($para, $assunto, $html);
}

/**
 * Envio via PHPMailer com SMTP autenticado.
 */
function _enviar_phpmailer(string $para, string $assunto, string $html): bool
{
    require_once __DIR__ . '/../vendor/autoload.php';

    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE === 'ssl'
            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($para);
        $mail->isHTML(true);
        $mail->Subject = $assunto;
        $mail->Body    = $html;

        $mail->send();
        error_log("[TeamVision] Email (PHPMailer) enviado para: {$para}");
        return true;
    } catch (Exception $e) {
        error_log("[TeamVision] Erro PHPMailer para {$para}: " . $e->getMessage());
        return false;
    }
}

/**
 * Envio via mail() nativo — fallback quando PHPMailer não está disponível.
 * Funciona em produção com servidor de email configurado.
 */
function _enviar_mail_nativo(string $para, string $assunto, string $html): bool
{
    $de = SMTP_USER;
    $nome_de = SMTP_FROM_NAME;

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$nome_de} <{$de}>\r\n";
    $headers .= "Reply-To: {$de}\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
    $headers .= "X-Priority: 3\r\n";

    $assunto_encoded = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
    $resultado = @mail($para, $assunto_encoded, $html, $headers);

    if ($resultado) {
        error_log("[TeamVision] Email (mail nativo) enviado para: {$para}");
    } else {
        error_log("[TeamVision] Falha mail() para: {$para} | Assunto: {$assunto}");
    }
    return $resultado;
}
