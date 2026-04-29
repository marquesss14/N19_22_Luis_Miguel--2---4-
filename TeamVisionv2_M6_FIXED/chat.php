<?php
/**
 * chat.php - Chat em tempo real entre utilizadores
 * Usa Fetch API com polling a cada 2 segundos.
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_logged_in()) { header('Location: login.php'); exit; }

// Garantir que a sessão tem o nome do utilizador
$user_name = $_SESSION['name'] ?? 'Utilizador';

include 'header.php';
?>
<style>
    #chat-box {
        height: 420px;
        overflow-y: auto;
        background: #f8f9fa;
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #dee2e6;
    }
    .msg-own   { text-align: right; }
    .msg-other { text-align: left; }
    .bubble {
        display: inline-block;
        max-width: 70%;
        padding: 10px 16px;
        border-radius: 18px;
        font-size: 0.95rem;
        word-break: break-word;
    }
    .bubble-own   { background: #0d6efd; color: #fff; border-bottom-right-radius: 4px; }
    .bubble-other { background: #e9ecef; color: #212529; border-bottom-left-radius: 4px; }
    .msg-meta     { font-size: 0.72rem; color: #adb5bd; margin-top: 3px; }
    #typing-indicator { font-size: 0.8rem; color: #6c757d; height: 20px; }
</style>

<div class="row justify-content-center">
    <div class="col-lg-7 col-md-10">
        <div class="card border-0 shadow-sm" style="border-radius:16px; overflow:hidden;">
            <div class="card-header bg-primary text-white py-3 d-flex align-items-center gap-2">
                <i class="fas fa-comments fa-lg"></i>
                <strong>Chat da Equipa</strong>
                <span class="badge bg-light text-primary ms-auto" id="online-badge">
                    <i class="fas fa-circle text-success" style="font-size:8px;"></i> Online
                </span>
            </div>

            <div id="chat-box">
                <div class="text-center text-muted py-4">
                    <div class="spinner-border spinner-border-sm text-primary me-2"></div>
                    A carregar mensagens...
                </div>
            </div>

            <div class="px-3 pb-1">
                <small id="typing-indicator"></small>
            </div>

            <div class="card-footer bg-white p-0 border-top border-primary border-2">
                <div class="input-group">
                    <input type="text" id="msg-input" class="form-control border-0 py-3 px-4"
                           placeholder="Escreva uma mensagem..." maxlength="500" autocomplete="off">
                    <button class="btn btn-primary px-4" id="btn-enviar" onclick="enviarMensagem()">
                        <i class="fas fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        </div>
        <p class="text-muted small text-center mt-2">
            <i class="fas fa-info-circle me-1"></i>Mensagens atualizadas automaticamente a cada 2 segundos.
        </p>
    </div>
</div>

<script>
/** Nome do utilizador autenticado (escapado pelo servidor) */
const MEU_NOME = <?= json_encode($user_name) ?>;
let ultimoId   = 0;

/**
 * Sanitiza HTML para evitar XSS
 */
function escapeHTML(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

/**
 * Carrega mensagens via Fetch API GET → JSON
 * Usa o parâmetro "desde" para carregar apenas mensagens novas (incremental)
 */
function carregarMensagens() {
    fetch(`api/chat.php?desde=${ultimoId}`)
        .then(r => {
            if (!r.ok) throw new Error('Resposta inválida');
            return r.json();
        })
        .then(data => {
            if (!data.success || data.mensagens.length === 0) return;

            const box      = document.getElementById('chat-box');
            const noFundo  = (box.scrollHeight - box.scrollTop) <= (box.clientHeight + 50);

            data.mensagens.forEach(msg => {
                const propria = msg.user_name === MEU_NOME;
                const hora    = new Date(msg.created_at).toLocaleTimeString('pt-PT', { hour: '2-digit', minute: '2-digit' });

                const div         = document.createElement('div');
                div.className     = `mb-3 ${propria ? 'msg-own' : 'msg-other'}`;
                div.id            = `msg-${msg.id}`;
                div.innerHTML     = `
                    <div class="bubble ${propria ? 'bubble-own' : 'bubble-other'}">
                        ${escapeHTML(msg.mensagem)}
                    </div>
                    <div class="msg-meta">
                        ${propria ? '' : '<strong>' + escapeHTML(msg.user_name) + '</strong> · '}${hora}
                    </div>
                `;
                box.appendChild(div);
                ultimoId = Math.max(ultimoId, parseInt(msg.id));
            });

            if (noFundo) {
                box.scrollTop = box.scrollHeight;
            }
        })
        .catch(() => {
            // Falha silenciosa no polling — tenta na próxima vez
        });
}

/**
 * Envia nova mensagem via Fetch API POST com JSON
 */
function enviarMensagem() {
    const input   = document.getElementById('msg-input');
    const btn     = document.getElementById('btn-enviar');
    const texto   = input.value.trim();

    if (!texto) return;

    input.value    = '';
    input.disabled = true;
    btn.disabled   = true;
    btn.innerHTML  = '<span class="spinner-border spinner-border-sm"></span>';

    fetch('api/chat.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ mensagem: texto })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            carregarMensagens();
        } else {
            alert(data.message || 'Erro ao enviar mensagem.');
        }
    })
    .catch(() => {
        alert('Erro de ligação. Tente novamente.');
    })
    .finally(() => {
        input.disabled = false;
        btn.disabled   = false;
        btn.innerHTML  = '<i class="fas fa-paper-plane"></i>';
        input.focus();
    });
}

/** Enviar ao pressionar Enter */
document.getElementById('msg-input').addEventListener('keydown', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        enviarMensagem();
    }
});

/** Polling a cada 2 segundos */
carregarMensagens();
setInterval(carregarMensagens, 2000);
</script>

<?php include 'footer.php'; ?>
