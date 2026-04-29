<?php
/**
 * estatisticas_jogadores.php - Gestão completa do plantel via Fetch API + CRUD (admin)
 * Dados armazenados na BD app_jogadores. Gráficos com Chart.js.
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_logged_in()) { header('Location: login.php'); exit; }
include 'header.php';
?>

<style>
    .chart-box  { position: relative; height: 300px; width: 100%; }
    .pos-badge  {
        display:inline-block; width:36px; height:36px; border-radius:50%;
        font-size:11px; font-weight:700; line-height:36px; text-align:center;
    }
    .pos-GR { background:#dc3545; color:#fff; }
    .pos-DC,.pos-LA,.pos-LD { background:#0d6efd; color:#fff; }
    .pos-MC,.pos-MA { background:#198754; color:#fff; }
    .pos-PL { background:#fd7e14; color:#fff; }
    .table-hover tbody tr:hover { background:#f0f4ff; }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold mb-0">
        <i class="fas fa-users-line text-primary me-2"></i>Gestão de Plantel
        <span id="total-badge" class="badge bg-primary fs-6 ms-2">...</span>
    </h2>
    <?php if (is_admin()): ?>
    <button class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#modalJogador" onclick="abrirModalNovo()">
        <i class="fas fa-plus me-2"></i>Novo Jogador
    </button>
    <?php endif; ?>
</div>

<!-- Filtros e pesquisa -->
<div class="row g-2 mb-4">
    <div class="col-md-5">
        <input type="text" id="pesquisa" class="form-control" placeholder="🔍 Pesquisar por nome ou posição..." oninput="filtrar()">
    </div>
    <div class="col-md-3">
        <select id="filtro-tipo" class="form-select" onchange="filtrar()">
            <option value="">Todos</option>
            <option value="titular">Titulares</option>
            <option value="suplente">Suplentes</option>
        </select>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-outline-secondary" onclick="carregarJogadores()">
            <i class="fas fa-sync-alt me-1"></i>Atualizar
        </button>
    </div>
</div>

<!-- Tabela de jogadores -->
<div class="card border-0 shadow-sm mb-4" style="border-radius:14px; overflow:hidden;">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>#</th><th>Nome</th><th class="text-center">Pos.</th>
                    <th class="text-center">Tipo</th><th class="text-center">Golos</th>
                    <th class="text-center">Jogos</th>
                    <?php if (is_admin()): ?><th class="text-center">Ações</th><?php endif; ?>
                </tr>
            </thead>
            <tbody id="tabela-jogadores">
                <tr><td colspan="7" class="text-center py-4">
                    <div class="spinner-border text-primary"></div>
                </td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Gráficos Chart.js -->
<div class="row">
    <div class="col-md-7 mb-4">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-header bg-white fw-bold border-0 pt-3">
                <i class="fas fa-chart-bar text-primary me-2"></i>Ranking de Golos
            </div>
            <div class="card-body">
                <div class="chart-box"><canvas id="chartGolos"></canvas></div>
            </div>
        </div>
    </div>
    <div class="col-md-5 mb-4">
        <div class="card shadow-sm border-0" style="border-radius:14px;">
            <div class="card-header bg-white fw-bold border-0 pt-3">
                <i class="fas fa-chart-pie text-primary me-2"></i>Presenças em Campo
            </div>
            <div class="card-body">
                <div class="chart-box"><canvas id="chartJogos"></canvas></div>
            </div>
        </div>
    </div>
</div>

<?php if (is_admin()): ?>
<!-- Modal: Criar / Editar jogador -->
<div class="modal fade" id="modalJogador" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="modal-titulo">
                    <i class="fas fa-user-plus me-2"></i>Novo Jogador
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div id="modal-msg" class="mb-2"></div>
                <input type="hidden" id="j-id">
                <div class="row g-3">
                    <div class="col-8">
                        <label class="form-label fw-semibold">Nome *</label>
                        <input type="text" id="j-nome" class="form-control" placeholder="Nome do jogador" maxlength="100">
                    </div>
                    <div class="col-4">
                        <label class="form-label fw-semibold">Nº Camisola</label>
                        <input type="number" id="j-numero" class="form-control" min="1" max="99" value="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Posição *</label>
                        <select id="j-posicao" class="form-select">
                            <option value="GR">GR — Guarda-Redes</option>
                            <option value="DC">DC — Defesa Central</option>
                            <option value="LA">LA — Lateral Esq.</option>
                            <option value="LD">LD — Lateral Dir.</option>
                            <option value="MC" selected>MC — Médio Centro</option>
                            <option value="MA">MA — Médio Avanç.</option>
                            <option value="PL">PL — Ponta de Lança</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Tipo</label>
                        <select id="j-tipo" class="form-select">
                            <option value="titular">Titular</option>
                            <option value="suplente">Suplente</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Golos</label>
                        <input type="number" id="j-golos" class="form-control" min="0" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Jogos</label>
                        <input type="number" id="j-jogos" class="form-control" min="0" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success fw-bold" id="btn-guardar" onclick="guardarJogador()">
                    <i class="fas fa-save me-2"></i>Guardar
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const IS_ADMIN   = <?= is_admin() ? 'true' : 'false' ?>;
let todosJogadores = [];
let chartGolos     = null;
let chartJogos     = null;

const cores = [
    '#2ecc71','#3498db','#9b59b6','#f1c40f','#e67e22',
    '#e74c3c','#1abc9c','#34495e','#e91e63','#00bcd4',
    '#ff5722','#607d8b','#8bc34a','#ffc107','#673ab7','#795548'
];

/**
 * Carrega jogadores via Fetch API GET → JSON
 */
function carregarJogadores() {
    fetch('api/jogadores.php')
        .then(r => {
            if (!r.ok) throw new Error('Erro ' + r.status);
            return r.json();
        })
        .then(data => {
            if (!data.success) throw new Error(data.message);
            todosJogadores = data.jogadores;
            document.getElementById('total-badge').textContent = data.total + ' jogadores';
            filtrar();
            renderGraficos(data.jogadores);
        })
        .catch(err => {
            document.getElementById('tabela-jogadores').innerHTML =
                `<tr><td colspan="7" class="text-center text-danger py-4">
                    <i class="fas fa-exclamation-circle me-2"></i>Erro ao carregar plantel: ${err.message}
                </td></tr>`;
        });
}

/**
 * Filtra jogadores na tabela sem nova chamada ao servidor
 */
function filtrar() {
    const termo = document.getElementById('pesquisa').value.toLowerCase().trim();
    const tipo  = document.getElementById('filtro-tipo').value;

    const filtrados = todosJogadores.filter(j => {
        const matchTermo = !termo || j.nome.toLowerCase().includes(termo) || j.posicao.toLowerCase().includes(termo);
        const matchTipo  = !tipo  || j.tipo === tipo;
        return matchTermo && matchTipo;
    });

    renderTabela(filtrados);
}

function renderTabela(lista) {
    const tbody = document.getElementById('tabela-jogadores');
    if (lista.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-4">Nenhum jogador encontrado.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map(j => `
        <tr id="jog-${j.id}">
            <td class="text-muted small">${j.numero}</td>
            <td><strong>${escHTML(j.nome)}</strong></td>
            <td class="text-center">
                <span class="pos-badge pos-${escHTML(j.posicao)}">${escHTML(j.posicao)}</span>
            </td>
            <td class="text-center">
                <span class="badge bg-${j.tipo === 'titular' ? 'primary' : 'secondary'}">
                    ${j.tipo === 'titular' ? 'Titular' : 'Suplente'}
                </span>
            </td>
            <td class="text-center fw-bold text-primary">${j.golos}</td>
            <td class="text-center text-muted">${j.jogos}</td>
            ${IS_ADMIN ? `
            <td class="text-center">
                <button onclick="abrirModalEditar(${j.id})" class="btn btn-sm btn-outline-primary me-1" title="Editar">
                    <i class="fas fa-edit"></i>
                </button>
                <button onclick="apagarJogador(${j.id}, '${escHTML(j.nome)}')" class="btn btn-sm btn-outline-danger" title="Remover">
                    <i class="fas fa-trash"></i>
                </button>
            </td>` : '<td></td>'}
        </tr>
    `).join('');
}

function renderGraficos(jogadores) {
    const nomes = jogadores.map(j => j.nome);
    const golos = jogadores.map(j => parseInt(j.golos));
    const jogos = jogadores.map(j => parseInt(j.jogos));

    // Destruir gráficos anteriores se existirem
    if (chartGolos) chartGolos.destroy();
    if (chartJogos) chartJogos.destroy();

    chartGolos = new Chart(document.getElementById('chartGolos'), {
        type: 'bar',
        data: {
            labels: nomes,
            datasets: [{ label: 'Golos', data: golos, backgroundColor: '#0d6efd', borderRadius: 6, hoverBackgroundColor: '#0a58ca' }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, grid: { display: false } }, x: { grid: { display: false }, ticks: { maxRotation: 45, font: { size: 10 } } } }
        }
    });

    chartJogos = new Chart(document.getElementById('chartJogos'), {
        type: 'doughnut',
        data: { labels: nomes, datasets: [{ data: jogos, backgroundColor: cores, borderWidth: 2, hoverOffset: 8 }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { padding: 10, usePointStyle: true, font: { size: 10 } } } }
        }
    });
}

// ── CRUD Admin ───────────────────────────────────────────────────────────────

function abrirModalNovo() {
    document.getElementById('modal-titulo').innerHTML = '<i class="fas fa-user-plus me-2"></i>Novo Jogador';
    document.getElementById('modal-msg').innerHTML = '';
    document.getElementById('j-id').value     = '';
    document.getElementById('j-nome').value   = '';
    document.getElementById('j-numero').value = '1';
    document.getElementById('j-posicao').value= 'MC';
    document.getElementById('j-tipo').value   = 'titular';
    document.getElementById('j-golos').value  = '0';
    document.getElementById('j-jogos').value  = '0';
    document.getElementById('btn-guardar').className = 'btn btn-success fw-bold';
}

function abrirModalEditar(id) {
    const j = todosJogadores.find(x => x.id == id);
    if (!j) return;
    document.getElementById('modal-titulo').innerHTML = '<i class="fas fa-user-edit me-2"></i>Editar Jogador';
    document.getElementById('modal-msg').innerHTML = '';
    document.getElementById('j-id').value     = j.id;
    document.getElementById('j-nome').value   = j.nome;
    document.getElementById('j-numero').value = j.numero;
    document.getElementById('j-posicao').value= j.posicao;
    document.getElementById('j-tipo').value   = j.tipo;
    document.getElementById('j-golos').value  = j.golos;
    document.getElementById('j-jogos').value  = j.jogos;
    document.getElementById('btn-guardar').className = 'btn btn-primary fw-bold';
    new bootstrap.Modal(document.getElementById('modalJogador')).show();
}

/**
 * Guardar jogador via Fetch API POST (novo) ou PUT (editar)
 */
function guardarJogador() {
    const id     = document.getElementById('j-id').value;
    const nome   = document.getElementById('j-nome').value.trim();
    const numero = parseInt(document.getElementById('j-numero').value);
    const posicao= document.getElementById('j-posicao').value;
    const tipo   = document.getElementById('j-tipo').value;
    const golos  = parseInt(document.getElementById('j-golos').value) || 0;
    const jogos  = parseInt(document.getElementById('j-jogos').value) || 0;
    const msgEl  = document.getElementById('modal-msg');
    const btn    = document.getElementById('btn-guardar');

    if (!nome || nome.length < 2) {
        msgEl.innerHTML = '<div class="alert alert-danger small p-2">Nome inválido (mínimo 2 caracteres).</div>';
        return;
    }

    btn.disabled  = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>A guardar...';

    const method = id ? 'PUT' : 'POST';
    const url    = id ? `api/jogadores.php?id=${id}` : 'api/jogadores.php';

    fetch(url, {
        method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ nome, numero, posicao, tipo, golos, jogos })
    })
    .then(r => {
        if (!r.ok) throw new Error('Erro de servidor ' + r.status);
        return r.json();
    })
    .then(data => {
        if (data.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalJogador')).hide();
            carregarJogadores();
        } else {
            msgEl.innerHTML = `<div class="alert alert-danger small p-2">${data.message}</div>`;
        }
    })
    .catch(err => {
        msgEl.innerHTML = `<div class="alert alert-danger small p-2">Erro: ${err.message}</div>`;
    })
    .finally(() => {
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-save me-2"></i>Guardar';
    });
}

/**
 * Apagar jogador via Fetch API DELETE
 */
function apagarJogador(id, nome) {
    if (!confirm(`Remover o jogador "${nome}" do plantel?`)) return;

    fetch(`api/jogadores.php?id=${id}`, { method: 'DELETE' })
        .then(r => {
            if (!r.ok) throw new Error('Erro ' + r.status);
            return r.json();
        })
        .then(data => {
            if (data.success) {
                todosJogadores = todosJogadores.filter(j => j.id != id);
                document.getElementById('total-badge').textContent = todosJogadores.length + ' jogadores';
                filtrar();
                renderGraficos(todosJogadores);
            } else {
                alert(data.message);
            }
        })
        .catch(err => alert('Erro: ' + err.message));
}

function escHTML(str) {
    const d = document.createElement('div');
    d.textContent = String(str);
    return d.innerHTML;
}

document.addEventListener('DOMContentLoaded', carregarJogadores);
</script>

<?php include 'footer.php'; ?>
