<?php
/**
 * contactos.php - Formulário de contacto + painel admin via Fetch API
 * Todas as ações admin (ler/apagar) via Fetch — sem reloads de página.
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
require_once 'functions/db.php';

$email_logado = is_logged_in() ? $_SESSION['auth_user'] : '';

include 'header.php';
?>

<div class="row justify-content-center mb-5">
    <!-- Formulário de contacto -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm p-4" style="border-radius:16px;">
            <h3 class="fw-bold mb-4"><i class="fas fa-envelope text-primary me-2"></i>Contacte-nos</h3>
            <div id="form-msg" class="mb-3"></div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nome *</label>
                <input type="text" id="c-nome" class="form-control" placeholder="O seu nome">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Email *</label>
                <input type="email" id="c-email" class="form-control"
                       value="<?= htmlspecialchars($email_logado) ?>"
                       <?= $email_logado ? 'readonly' : '' ?>
                       placeholder="email@exemplo.pt">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Assunto</label>
                <input type="text" id="c-assunto" class="form-control" placeholder="Assunto da mensagem">
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Mensagem *</label>
                <textarea id="c-mensagem" class="form-control" rows="5" placeholder="A sua mensagem..."></textarea>
            </div>

            <button id="btn-enviar" class="btn btn-primary w-100 fw-bold py-2" onclick="enviarContacto()">
                <i class="fas fa-paper-plane me-2"></i>Enviar Mensagem
            </button>
        </div>
    </div>

    <!-- Informações -->
    <div class="col-md-4 mt-4 mt-md-0">
        <div class="card border-0 shadow-sm p-4 h-100" style="border-radius:16px; background:#f8f9fa;">
            <h5 class="fw-bold mb-3">Informações</h5>
            <p><i class="fas fa-phone text-primary me-2"></i>+351 912 345 678</p>
            <p><i class="fas fa-envelope text-primary me-2"></i>info@teamvision.pt</p>
            <p><i class="fas fa-map-marker-alt text-primary me-2"></i>Lisboa, Portugal</p>
            <hr>
            <p class="text-muted small"><i class="fas fa-clock me-1"></i>Respondemos em até 24 horas úteis.</p>
            <div class="mt-auto">
                <a href="chat.php" class="btn btn-outline-primary w-100">
                    <i class="fas fa-comments me-2"></i>Chat em Tempo Real
                </a>
            </div>
        </div>
    </div>
</div>

<?php if (is_admin()): ?>
<!-- Painel admin: mensagens via Fetch API (sem reload) -->
<div id="painel-admin" class="mt-2">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0" id="mensagens">
            <i class="fas fa-inbox text-primary me-2"></i>Mensagens Recebidas
            <span id="badge-nao-lidas" class="badge bg-danger ms-2" style="display:none;"></span>
        </h4>
        <button class="btn btn-sm btn-outline-secondary" onclick="carregarMensagens()">
            <i class="fas fa-sync-alt me-1"></i>Atualizar
        </button>
    </div>
    <div id="tabela-msgs-container">
        <div class="text-center py-4">
            <div class="spinner-border text-primary"></div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const IS_ADMIN   = <?= is_admin() ? 'true' : 'false' ?>;
const EMAIL_LOGADO = <?= json_encode($email_logado) ?>;

/**
 * Envia mensagem de contacto via Fetch API POST com JSON
 */
function enviarContacto() {
    const nome     = document.getElementById('c-nome').value.trim();
    const email    = document.getElementById('c-email').value.trim();
    const assunto  = document.getElementById('c-assunto').value.trim() || 'Contacto via Site';
    const mensagem = document.getElementById('c-mensagem').value.trim();
    const msgEl    = document.getElementById('form-msg');
    const btn      = document.getElementById('btn-enviar');

    if (!nome) { msgEl.innerHTML = '<div class="alert alert-danger">Por favor insira o seu nome.</div>'; document.getElementById('c-nome').focus(); return; }
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { msgEl.innerHTML = '<div class="alert alert-danger">Email inválido.</div>'; return; }
    if (!mensagem) { msgEl.innerHTML = '<div class="alert alert-danger">Por favor escreva uma mensagem.</div>'; return; }

    btn.disabled  = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>A enviar...';
    msgEl.innerHTML = '';

    fetch('api/contacto.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ nome, email, assunto, mensagem })
    })
    .then(r => {
        if (!r.ok) throw new Error('Erro de servidor');
        return r.json();
    })
    .then(data => {
        if (data.success) {
            msgEl.innerHTML = `<div class="alert alert-success"><i class="fas fa-check-circle me-2"></i>${data.message}</div>`;
            document.getElementById('c-nome').value     = '';
            document.getElementById('c-mensagem').value = '';
            document.getElementById('c-assunto').value  = '';
            if (!EMAIL_LOGADO) document.getElementById('c-email').value = '';
            if (IS_ADMIN) carregarMensagens();
        } else {
            msgEl.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
        }
    })
    .catch(() => { msgEl.innerHTML = '<div class="alert alert-danger">Erro de ligação. Tente novamente.</div>'; })
    .finally(() => {
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Enviar Mensagem';
    });
}

/**
 * Carrega mensagens do admin via Fetch API GET → JSON
 */
function carregarMensagens() {
    if (!IS_ADMIN) return;
    const cont = document.getElementById('tabela-msgs-container');
    cont.innerHTML = '<div class="text-center py-3"><div class="spinner-border text-primary spinner-border-sm"></div></div>';

    fetch('api/contacto.php')
        .then(r => {
            if (!r.ok) throw new Error('Erro ' + r.status);
            return r.json();
        })
        .then(data => {
            if (!data.success) throw new Error(data.message);

            const naoLidas = data.mensagens.filter(m => m.lida == 0).length;
            const badge    = document.getElementById('badge-nao-lidas');
            if (naoLidas > 0) { badge.textContent = naoLidas + ' novas'; badge.style.display = ''; }
            else { badge.style.display = 'none'; }

            if (data.mensagens.length === 0) {
                cont.innerHTML = '<div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>Ainda não há mensagens de contacto.</div>';
                return;
            }

            cont.innerHTML = `
                <div class="card border-0 shadow-sm" style="border-radius:15px;">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr><th>Nome</th><th>Email</th><th>Assunto</th><th>Data</th><th>Estado</th><th>Ações</th></tr>
                            </thead>
                            <tbody>
                                ${data.mensagens.map(m => `
                                <tr id="msg-${m.id}" class="${m.lida == 0 ? 'table-warning' : ''}">
                                    <td><strong>${escHTML(m.name)}</strong></td>
                                    <td>${escHTML(m.email)}</td>
                                    <td>${escHTML(m.subject || '-')}</td>
                                    <td>${m.created_at ? new Date(m.created_at).toLocaleDateString('pt-PT') : '-'}</td>
                                    <td>${m.lida == 0
                                        ? '<span class="badge bg-danger">Não lida</span>'
                                        : '<span class="badge bg-secondary">Lida</span>'}</td>
                                    <td>
                                        ${m.lida == 0 ? `<button onclick="marcarLida(${m.id})" class="btn btn-sm btn-success me-1" title="Marcar como lida"><i class="fas fa-check"></i></button>` : ''}
                                        <button onclick="apagarMensagem(${m.id})" class="btn btn-sm btn-danger" title="Apagar"><i class="fas fa-trash"></i></button>
                                    </td>
                                </tr>`).join('')}
                            </tbody>
                        </table>
                    </div>
                </div>`;
        })
        .catch(err => { cont.innerHTML = `<div class="alert alert-danger">Erro ao carregar mensagens: ${err.message}</div>`; });
}

/**
 * Marca mensagem como lida via Fetch API PUT — sem reload
 */
function marcarLida(id) {
    fetch(`api/contacto.php?id=${id}`, { method: 'PUT' })
        .then(r => {
            if (!r.ok) throw new Error('Erro ' + r.status);
            return r.json();
        })
        .then(data => {
            if (data.success) {
                const row = document.getElementById(`msg-${id}`);
                if (row) {
                    row.classList.remove('table-warning');
                    // Atualizar badge e botão sem recarregar tudo
                    const estadoTd = row.querySelector('td:nth-child(5)');
                    if (estadoTd) estadoTd.innerHTML = '<span class="badge bg-secondary">Lida</span>';
                    const acoesTd = row.querySelector('td:nth-child(6)');
                    if (acoesTd) {
                        const btnLida = acoesTd.querySelector('.btn-success');
                        if (btnLida) btnLida.remove();
                    }
                    // Atualizar contador
                    const badge = document.getElementById('badge-nao-lidas');
                    const atual = parseInt(badge.textContent) || 0;
                    if (atual <= 1) { badge.style.display = 'none'; }
                    else { badge.textContent = (atual - 1) + ' novas'; }
                }
            }
        })
        .catch(err => alert('Erro: ' + err.message));
}

/**
 * Apaga mensagem via Fetch API DELETE — sem reload
 */
function apagarMensagem(id) {
    if (!confirm('Apagar esta mensagem de contacto?')) return;

    fetch(`api/contacto.php?id=${id}`, { method: 'DELETE' })
        .then(r => {
            if (!r.ok) throw new Error('Erro ' + r.status);
            return r.json();
        })
        .then(data => {
            if (data.success) {
                const row = document.getElementById(`msg-${id}`);
                if (row) { row.style.transition = 'opacity 0.3s'; row.style.opacity = '0'; setTimeout(() => row.remove(), 300); }
            } else {
                alert(data.message);
            }
        })
        .catch(err => alert('Erro: ' + err.message));
}

function escHTML(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

// Carregar mensagens admin ao abrir
if (IS_ADMIN) document.addEventListener('DOMContentLoaded', carregarMensagens);
</script>

<?php include 'footer.php'; ?>
