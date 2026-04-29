<?php
/**
 * noticias.php - Listagem de notícias com paginação, filtros e CRUD admin via Fetch API
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_logged_in()) { header('Location: login.php'); exit; }
include 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold"><i class="fas fa-newspaper text-primary me-2"></i>Notícias</h2>
    <?php if (is_admin()): ?>
    <button class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalNoticia">
        <i class="fas fa-plus me-2"></i>Nova Notícia
    </button>
    <?php endif; ?>
</div>

<!-- Filtros de categoria -->
<div class="mb-4 d-flex gap-2 flex-wrap">
    <button class="btn btn-sm btn-primary fw-bold filtro-btn active" data-cat="">Todas</button>
    <button class="btn btn-sm btn-outline-primary filtro-btn" data-cat="Geral">Geral</button>
    <button class="btn btn-sm btn-outline-primary filtro-btn" data-cat="Competição">Competição</button>
    <button class="btn btn-sm btn-outline-primary filtro-btn" data-cat="Clube">Clube</button>
    <button class="btn btn-sm btn-outline-primary filtro-btn" data-cat="Transferências">Transferências</button>
</div>

<!-- Lista de notícias -->
<div id="noticias-lista" class="row g-4">
    <div class="col-12 text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="mt-2 text-muted">A carregar notícias...</p>
    </div>
</div>

<!-- Paginação -->
<div id="paginacao" class="d-flex justify-content-center mt-4 gap-2" style="display:none!important;"></div>

<?php if (is_admin()): ?>
<div class="modal fade" id="modalNoticia" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fas fa-plus me-2"></i>Nova Notícia</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="modal-msg" class="mb-2"></div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Título *</label>
                    <input type="text" id="n-titulo" class="form-control" placeholder="Título da notícia" maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Resumo / Conteúdo *</label>
                    <textarea id="n-resumo" class="form-control" rows="5" placeholder="Conteúdo..."></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Categoria</label>
                    <select id="n-categoria" class="form-select">
                        <option value="Geral">Geral</option>
                        <option value="Competição">Competição</option>
                        <option value="Clube">Clube</option>
                        <option value="Transferências">Transferências</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary fw-bold" id="btn-publicar" onclick="criarNoticia()">
                    <i class="fas fa-save me-2"></i>Publicar
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const IS_ADMIN      = <?= is_admin() ? 'true' : 'false' ?>;
let categoriaAtiva  = '';
let paginaAtual     = 1;
const LIMIT         = 6;

/**
 * Carrega notícias via Fetch API com paginação e filtro de categoria
 */
function carregarNoticias(pagina = 1) {
    paginaAtual = pagina;
    const container = document.getElementById('noticias-lista');
    container.innerHTML = '<div class="col-12 text-center py-4"><div class="spinner-border text-primary"></div></div>';

    let url = `api/noticias.php?limit=${LIMIT}&pagina=${pagina}`;
    if (categoriaAtiva) url += `&categoria=${encodeURIComponent(categoriaAtiva)}`;

    fetch(url)
        .then(r => {
            if (!r.ok) throw new Error('Erro de servidor ' + r.status);
            return r.json();
        })
        .then(data => {
            if (!data.success) throw new Error(data.message || 'Erro desconhecido');

            if (data.noticias.length === 0) {
                container.innerHTML = `
                    <div class="col-12 text-center text-muted py-5">
                        <i class="fas fa-newspaper fa-3x mb-3 d-block"></i>
                        <p>Não há notícias${categoriaAtiva ? ' nesta categoria' : ''}.</p>
                    </div>`;
                document.getElementById('paginacao').innerHTML = '';
                return;
            }

            const badgeColors = { 'Geral':'primary','Competição':'success','Clube':'info','Transferências':'warning' };

            container.innerHTML = data.noticias.map(n => {
                const cor     = badgeColors[n.categoria] || 'secondary';
                const dataFmt = new Date(n.created_at).toLocaleDateString('pt-PT');
                const resumo  = escHTML(n.resumo).substring(0, 160) + (n.resumo.length > 160 ? '…' : '');
                return `
                    <div class="col-md-6 col-lg-4" id="noticia-${n.id}">
                        <div class="card h-100 border-0 shadow-sm" style="border-radius:14px;">
                            <div class="card-body p-4">
                                <span class="badge bg-${cor} mb-2">${escHTML(n.categoria)}</span>
                                <h5 class="fw-bold">${escHTML(n.titulo)}</h5>
                                <p class="text-muted small">${resumo}</p>
                                <small class="text-muted"><i class="fas fa-calendar me-1"></i>${dataFmt}</small>
                            </div>
                            ${IS_ADMIN ? `
                            <div class="card-footer bg-white border-0 pt-0">
                                <button onclick="apagarNoticia(${n.id})" class="btn btn-sm btn-outline-danger w-100">
                                    <i class="fas fa-trash me-1"></i>Eliminar
                                </button>
                            </div>` : ''}
                        </div>
                    </div>`;
            }).join('');

            // Renderizar paginação
            renderPaginacao(data.pagina_atual, data.total_paginas);
        })
        .catch(err => {
            container.innerHTML = `
                <div class="col-12 text-center text-danger py-4">
                    <i class="fas fa-exclamation-circle fa-2x mb-2 d-block"></i>
                    <p>Erro ao carregar: ${err.message}</p>
                    <button class="btn btn-sm btn-outline-danger" onclick="carregarNoticias()">Tentar novamente</button>
                </div>`;
        });
}

function renderPaginacao(atual, total) {
    const div = document.getElementById('paginacao');
    if (total <= 1) { div.innerHTML = ''; return; }

    let html = '';
    html += `<button class="btn btn-sm btn-outline-primary" onclick="carregarNoticias(${atual-1})" ${atual<=1?'disabled':''}>
                <i class="fas fa-chevron-left"></i>
             </button>`;
    for (let p = 1; p <= total; p++) {
        html += `<button class="btn btn-sm ${p===atual?'btn-primary':'btn-outline-primary'}"
                         onclick="carregarNoticias(${p})">${p}</button>`;
    }
    html += `<button class="btn btn-sm btn-outline-primary" onclick="carregarNoticias(${atual+1})" ${atual>=total?'disabled':''}>
                <i class="fas fa-chevron-right"></i>
             </button>`;
    div.innerHTML = html;
    div.style.display = 'flex';
}

/** Cria notícia via Fetch API POST com JSON */
function criarNoticia() {
    const titulo    = document.getElementById('n-titulo').value.trim();
    const resumo    = document.getElementById('n-resumo').value.trim();
    const categoria = document.getElementById('n-categoria').value;
    const msgEl     = document.getElementById('modal-msg');
    const btn       = document.getElementById('btn-publicar');

    if (!titulo || !resumo) {
        msgEl.innerHTML = '<div class="alert alert-danger small p-2">Preencha o título e o resumo.</div>'; return;
    }
    btn.disabled  = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>A publicar...';

    fetch('api/noticias.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ titulo, resumo, categoria })
    })
    .then(r => {
        if (!r.ok) throw new Error('Erro de servidor ' + r.status);
        return r.json();
    })
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalNoticia')).hide();
            document.getElementById('n-titulo').value = '';
            document.getElementById('n-resumo').value = '';
            msgEl.innerHTML = '';
            carregarNoticias(1);
        } else {
            msgEl.innerHTML = `<div class="alert alert-danger small p-2">${data.message}</div>`;
        }
    })
    .catch(err => { msgEl.innerHTML = `<div class="alert alert-danger small p-2">Erro: ${err.message}</div>`; })
    .finally(() => { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save me-2"></i>Publicar'; });
}

/** Apaga notícia via Fetch API DELETE */
function apagarNoticia(id) {
    if (!confirm('Tem a certeza que quer eliminar esta notícia?')) return;
    fetch(`api/noticias.php?id=${id}`, { method: 'DELETE' })
        .then(r => {
            if (!r.ok) throw new Error('Erro ' + r.status);
            return r.json();
        })
        .then(data => {
            if (data.success) carregarNoticias(paginaAtual);
            else alert(data.message);
        })
        .catch(err => alert('Erro: ' + err.message));
}

/** Filtros de categoria */
document.querySelectorAll('.filtro-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filtro-btn').forEach(b => { b.classList.remove('active','btn-primary'); b.classList.add('btn-outline-primary'); });
        this.classList.add('active','btn-primary'); this.classList.remove('btn-outline-primary');
        categoriaAtiva = this.dataset.cat;
        carregarNoticias(1);
    });
});

function escHTML(str) { const d = document.createElement('div'); d.textContent = str; return d.innerHTML; }

document.addEventListener('DOMContentLoaded', () => carregarNoticias(1));
</script>

<?php include 'footer.php'; ?>
