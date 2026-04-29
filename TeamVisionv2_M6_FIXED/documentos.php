<?php
/**
 * documentos.php - Upload de ficheiros com Dropzone.js + listagem via Fetch API
 * Drag & Drop File Uploading — Módulo 6
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_logged_in()) { header('Location: login.php'); exit; }
include 'header.php';
?>

<!-- Dropzone CSS via CDN -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.css">
<style>
    .dropzone {
        border: 2px dashed #0d6efd;
        border-radius: 15px;
        background: #f8f9fa;
        min-height: 180px;
        padding: 30px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    .dropzone:hover,
    .dropzone.dz-drag-hover { background: #e7f1ff; border-color: #0a58ca; }
    .dropzone .dz-message i { font-size: 2.5rem; display: block; margin-bottom: 10px; color: #0d6efd; }
    .dropzone .dz-message    { font-weight: 600; color: #6c757d; }
    .file-card .img-preview  { height: 100px; object-fit: cover; border-radius: 8px 8px 0 0; width:100%; }
    .file-card .pdf-thumb    {
        height: 100px; background: #fff5f5;
        display: flex; align-items: center; justify-content: center;
        border-radius: 8px 8px 0 0;
    }
    .file-card { transition: transform .2s; }
    .file-card:hover { transform: translateY(-3px); }
</style>

<div class="row mb-4">
    <div class="col-12 text-center">
        <h2 class="fw-bold"><i class="fas fa-cloud-upload-alt text-primary me-2"></i>Gestão de Documentos</h2>
        <p class="text-muted">Arraste os seus ficheiros para a área de upload ou clique para selecionar.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Zona de upload (Dropzone) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100" style="border-radius:15px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">
                    <i class="fas fa-upload text-primary me-2"></i>Novo Upload
                </h5>

                <!-- Dropzone aponta para a API do servidor -->
                <form id="myDropzone" class="dropzone">
                    <div class="dz-message text-center">
                        <i class="fas fa-file-import"></i>
                        <span>Arraste ficheiros aqui<br><small>ou clique para selecionar</small></span>
                    </div>
                </form>

                <div id="upload-status" class="mt-3 small text-center" style="min-height:24px;"></div>

                <div class="mt-2 small text-muted">
                    <i class="fas fa-info-circle me-1"></i>
                    Formatos aceites: <strong>JPG, PNG, GIF, PDF</strong><br>
                    <i class="fas fa-weight me-1"></i>Tamanho máximo: <strong>5 MB</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Lista de ficheiros via Fetch API -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100" style="border-radius:15px;">
            <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold">
                    <i class="fas fa-folder-open text-warning me-2"></i>
                    Os Meus Ficheiros
                    <span id="contador-ficheiros" class="badge bg-secondary ms-1">0</span>
                </h5>
                <button class="btn btn-sm btn-outline-secondary" onclick="carregarFicheiros()">
                    <i class="fas fa-sync-alt me-1"></i>Atualizar
                </button>
            </div>
            <div class="card-body p-4">
                <div id="ficheiros-grid" class="row g-3">
                    <div class="col-12 text-center py-5">
                        <div class="spinner-border text-primary"></div>
                        <p class="mt-2 text-muted">A carregar...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Dropzone JS via CDN -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/dropzone/5.9.3/dropzone.min.js"></script>
<script>
Dropzone.autoDiscover = false;

/**
 * Configuração do Dropzone — aponta para a API do servidor (api/upload.php)
 * Drag & Drop File Uploading implementado com Dropzone.js
 */
const dz = new Dropzone('#myDropzone', {
    url:              'api/upload.php',  // endpoint servidor
    paramName:        'file',
    maxFilesize:      5,                 // MB
    acceptedFiles:    '.jpg,.jpeg,.png,.gif,.pdf',
    autoProcessQueue: true,
    addRemoveLinks:   true,
    maxFiles:         10,
    dictRemoveFile:       'Remover',
    dictCancelUpload:     'Cancelar',
    dictDefaultMessage:   '',
    dictMaxFilesExceeded: 'Limite de 10 ficheiros por sessão.',
    dictInvalidFileType:  'Tipo de ficheiro não permitido.',
    dictFileTooBig:       'Ficheiro demasiado grande (máx. 5MB).',

    /**
     * Upload concluído com sucesso — recarregar lista via Fetch API
     */
    success: function(file, response) {
        const statusEl = document.getElementById('upload-status');
        if (response.success) {
            statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle me-1"></i>Upload concluído!</span>';
        } else {
            statusEl.innerHTML = `<span class="text-danger"><i class="fas fa-times-circle me-1"></i>${response.message}</span>`;
        }
        setTimeout(() => {
            carregarFicheiros();
            this.removeFile(file);
            statusEl.innerHTML = '';
        }, 1500);
    },

    error: function(file, msg) {
        document.getElementById('upload-status').innerHTML =
            `<span class="text-danger"><i class="fas fa-times-circle me-1"></i>${msg.message || msg}</span>`;
        setTimeout(() => this.removeFile(file), 3000);
    }
});

/**
 * Carrega lista de ficheiros via Fetch API (GET → JSON)
 */
function carregarFicheiros() {
    const grid = document.getElementById('ficheiros-grid');
    grid.innerHTML = '<div class="col-12 text-center py-4"><div class="spinner-border text-primary"></div></div>';

    fetch('api/ficheiros.php')
        .then(r => {
            if (!r.ok) throw new Error('Erro de servidor');
            return r.json();
        })
        .then(data => {
            // Atualizar contador
            document.getElementById('contador-ficheiros').textContent = data.ficheiros?.length || 0;

            if (!data.success || !data.ficheiros || data.ficheiros.length === 0) {
                grid.innerHTML = `
                    <div class="col-12 text-center py-5">
                        <i class="fas fa-box-open fa-3x text-secondary mb-3 d-block"></i>
                        <p class="text-muted">Ainda não carregou nenhum ficheiro.</p>
                        <p class="text-muted small">Use a área de upload à esquerda.</p>
                    </div>`;
                return;
            }

            grid.innerHTML = data.ficheiros.map(f => {
                const isImg   = ['image/jpeg', 'image/png', 'image/gif'].includes(f.tipo);
                const tamanho = f.tamanho >= 1024 * 1024
                    ? (f.tamanho / 1024 / 1024).toFixed(1) + ' MB'
                    : (f.tamanho / 1024).toFixed(1) + ' KB';
                const dataStr = new Date(f.created_at).toLocaleDateString('pt-PT');

                return `
                    <div class="col-md-4 col-6" id="fich-${f.id}">
                        <div class="card border-0 shadow-sm file-card" style="border-radius:12px; overflow:hidden;">
                            ${isImg
                                ? `<img src="uploads/${escHTML(f.nome_ficheiro)}"
                                        class="img-preview" alt="${escHTML(f.nome_original)}"
                                        onerror="this.src='https://placehold.co/200x100?text=Imagem'">`
                                : `<div class="pdf-thumb"><i class="fas fa-file-pdf fa-3x text-danger"></i></div>`
                            }
                            <div class="card-body p-2 text-center">
                                <p class="small text-truncate mb-1 fw-bold" title="${escHTML(f.nome_original)}">
                                    ${escHTML(f.nome_original)}
                                </p>
                                <small class="text-muted d-block">${tamanho} &middot; ${dataStr}</small>
                                <div class="d-flex justify-content-between mt-2 px-1">
                                    <a href="uploads/${escHTML(f.nome_ficheiro)}" target="_blank"
                                       class="btn btn-sm btn-link p-0 text-primary fw-bold small">
                                       <i class="fas fa-eye me-1"></i>Ver
                                    </a>
                                    <button onclick="apagarFicheiro(${f.id}, '${escHTML(f.nome_original)}')"
                                            class="btn btn-sm btn-link p-0 text-danger small">
                                        <i class="fas fa-trash me-1"></i>Eliminar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>`;
            }).join('');
        })
        .catch(() => {
            grid.innerHTML = `
                <div class="col-12 text-center text-danger py-4">
                    <i class="fas fa-exclamation-circle fa-2x mb-2 d-block"></i>
                    <p>Erro ao carregar ficheiros. Tente novamente.</p>
                    <button class="btn btn-sm btn-outline-danger" onclick="carregarFicheiros()">Tentar novamente</button>
                </div>`;
        });
}

/**
 * Apaga ficheiro via Fetch API (DELETE)
 */
function apagarFicheiro(id, nome) {
    if (!confirm(`Tem a certeza que quer eliminar "${nome}"?`)) return;

    fetch(`api/ficheiros.php?id=${id}`, { method: 'DELETE' })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                // Remover card da UI sem recarregar a página
                const card = document.getElementById(`fich-${id}`);
                if (card) {
                    card.style.transition = 'opacity 0.3s';
                    card.style.opacity    = '0';
                    setTimeout(() => { card.remove(); }, 300);
                }
                // Atualizar contador
                const cont  = document.getElementById('contador-ficheiros');
                const atual = parseInt(cont.textContent) || 0;
                cont.textContent = Math.max(0, atual - 1);
            } else {
                alert(data.message || 'Erro ao eliminar ficheiro.');
            }
        })
        .catch(() => alert('Erro de ligação. Tente novamente.'));
}

function escHTML(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

// Carregar ficheiros ao abrir a página
document.addEventListener('DOMContentLoaded', carregarFicheiros);
</script>

<?php include 'footer.php'; ?>
