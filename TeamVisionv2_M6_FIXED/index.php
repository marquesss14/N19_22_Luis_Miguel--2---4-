<?php
/**
 * index.php - Página principal pública
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
require_once 'functions/db.php';

include 'header.php';
?>

<!-- Hero Section -->
<div class="p-5 mb-5 rounded-3 text-white text-center"
     style="background: linear-gradient(135deg, #0d6efd, #0a3d91); border-radius:20px !important;">
    <i class="fa-solid fa-futbol fa-4x mb-3 opacity-75"></i>
    <h1 class="fw-bold display-5">Bem-vindo ao Team Vision</h1>
    <p class="lead opacity-75">Plataforma de gestão de equipa de futebol</p>
    <?php if (!is_logged_in()): ?>
        <a href="login.php" class="btn btn-light btn-lg fw-bold mt-2">
            <i class="fas fa-sign-in-alt me-2"></i>Entrar na Plataforma
        </a>
    <?php else: ?>
        <a href="dashboard.php" class="btn btn-light btn-lg fw-bold mt-2">
            <i class="fas fa-tachometer-alt me-2"></i>Ir para o Dashboard
        </a>
    <?php endif; ?>
</div>

<!-- Funcionalidades (para utilizadores não autenticados) -->
<?php if (!is_logged_in()): ?>
<div class="row g-4 mb-5">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 text-center p-4" style="border-radius:15px;">
            <i class="fas fa-comments fa-3x text-primary mb-3"></i>
            <h5 class="fw-bold">Chat em Tempo Real</h5>
            <p class="text-muted small">Comunica com toda a equipa instantaneamente.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 text-center p-4" style="border-radius:15px;">
            <i class="fas fa-cloud-upload-alt fa-3x text-success mb-3"></i>
            <h5 class="fw-bold">Gestão de Documentos</h5>
            <p class="text-muted small">Upload e partilha de ficheiros com a equipa.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100 text-center p-4" style="border-radius:15px;">
            <i class="fas fa-futbol fa-3x text-warning mb-3"></i>
            <h5 class="fw-bold">Gestão de Plantel</h5>
            <p class="text-muted small">Estatísticas e dados de todos os jogadores.</p>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Últimas Notícias via Fetch API -->
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold"><i class="fas fa-newspaper text-primary me-2"></i>Últimas Notícias</h3>
        <button class="btn btn-outline-primary btn-sm" onclick="carregarNoticias()">
            <i class="fas fa-sync-alt me-1"></i>Atualizar
        </button>
    </div>
    <div id="noticias-container" class="row g-4">
        <div class="col-12 text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 text-muted">A carregar notícias...</p>
        </div>
    </div>
</div>

<!-- Newsletter -->
<div class="card border-0 shadow-sm mb-5"
     style="border-radius:15px; background:linear-gradient(135deg,#f8f9fa,#e9ecef);">
    <div class="card-body p-4 text-center">
        <h4 class="fw-bold"><i class="fas fa-bell text-warning me-2"></i>Newsletter</h4>
        <p class="text-muted">Subscreva para receber as últimas novidades da equipa por email.</p>
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="input-group">
                    <input type="email" id="newsletter-email" class="form-control"
                           placeholder="O seu email..."
                           onkeydown="if(event.key==='Enter') subscreverNewsletter()">
                    <button class="btn btn-primary fw-bold" onclick="subscreverNewsletter()">
                        <i class="fas fa-paper-plane me-1"></i>Subscrever
                    </button>
                </div>
                <div id="newsletter-msg" class="mt-2 small"></div>
            </div>
        </div>
    </div>
</div>

<script>
/**
 * Carrega as últimas notícias via Fetch API GET → JSON
 */
function carregarNoticias() {
    const container = document.getElementById('noticias-container');
    container.innerHTML = '<div class="col-12 text-center py-4"><div class="spinner-border text-primary"></div></div>';

    fetch('api/noticias.php?limit=3')
        .then(r => {
            if (!r.ok) throw new Error('Erro de servidor');
            return r.json();
        })
        .then(data => {
            if (!data.success || data.noticias.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center text-muted py-4">
                        <i class="fas fa-newspaper fa-3x mb-2 d-block"></i>
                        <p>Sem notícias disponíveis de momento.</p>
                    </div>`;
                return;
            }

            container.innerHTML = data.noticias.map(noticia => {
                const dataFmt = new Date(noticia.created_at).toLocaleDateString('pt-PT');
                const resumo  = noticia.resumo ? noticia.resumo.substring(0, 120) + (noticia.resumo.length > 120 ? '…' : '') : '';
                return `
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm" style="border-radius:15px;">
                            <div class="card-body p-4">
                                <span class="badge bg-primary mb-2">${escHTML(noticia.categoria || 'Geral')}</span>
                                <h5 class="fw-bold">${escHTML(noticia.titulo)}</h5>
                                <p class="text-muted small">${escHTML(resumo)}</p>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i>${dataFmt}
                                </small>
                            </div>
                        </div>
                    </div>`;
            }).join('');
        })
        .catch(() => {
            container.innerHTML = `
                <div class="col-12 text-center text-danger py-4">
                    <i class="fas fa-exclamation-circle fa-2x mb-2 d-block"></i>
                    <p>Erro ao carregar notícias. Verifique a ligação.</p>
                </div>`;
        });
}

/**
 * Subscrição de newsletter via Fetch API POST com JSON
 */
function subscreverNewsletter() {
    const emailInput = document.getElementById('newsletter-email');
    const email      = emailInput.value.trim();
    const msgEl      = document.getElementById('newsletter-msg');

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        msgEl.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>Por favor insira um email válido.</span>';
        emailInput.focus();
        return;
    }

    msgEl.innerHTML = '<span class="text-muted"><span class="spinner-border spinner-border-sm me-1"></span>A processar...</span>';

    fetch('api/newsletter.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ email })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            msgEl.innerHTML = `<span class="text-success"><i class="fas fa-check-circle me-1"></i>${data.message}</span>`;
            emailInput.value = '';
        } else {
            msgEl.innerHTML = `<span class="text-danger"><i class="fas fa-times-circle me-1"></i>${data.message}</span>`;
        }
    })
    .catch(() => {
        msgEl.innerHTML = '<span class="text-danger"><i class="fas fa-wifi me-1"></i>Erro de ligação. Tente novamente.</span>';
    });
}

function escHTML(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

document.addEventListener('DOMContentLoaded', carregarNoticias);
</script>

<?php include 'footer.php'; ?>
