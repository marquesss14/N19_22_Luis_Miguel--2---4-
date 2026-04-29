<?php
/**
 * extras.php - Extras & Curiosidades com quiz via Fetch API
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_logged_in()) { header('Location: login.php'); exit; }
include 'header.php';
?>

<div class="text-center mb-5">
    <h2 class="fw-bold"><i class="fas fa-star text-warning me-2"></i>Extras & Curiosidades</h2>
    <p class="text-muted">Estatísticas históricas e um pequeno passatempo interativo.</p>
</div>

<div class="row g-4">
    <!-- Recordes do clube -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm h-100" style="border-radius:15px;">
            <div class="card-header bg-dark text-white py-3 border-0" style="border-radius:15px 15px 0 0;">
                <h5 class="mb-0"><i class="fas fa-chart-bar me-2 text-primary"></i>Recordes do Clube</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-4">
                    <label class="text-muted small text-uppercase fw-bold">Melhor Marcador</label>
                    <div class="d-flex align-items-center mt-1">
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fw-bold">Neymar Jr.</h6>
                            <div class="progress mt-1" style="height:6px;">
                                <div class="progress-bar bg-primary" style="width:85%"></div>
                            </div>
                        </div>
                        <span class="ms-3 fw-bold">329 <small>golos</small></span>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small text-uppercase fw-bold">Assistências</label>
                    <div class="d-flex align-items-center mt-1">
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fw-bold">Kevin De Bruyne</h6>
                            <div class="progress mt-1" style="height:6px;">
                                <div class="progress-bar bg-success" style="width:90%"></div>
                            </div>
                        </div>
                        <span class="ms-3 fw-bold">355 <small>assist.</small></span>
                    </div>
                </div>

                <div class="list-group list-group-flush mt-4">
                    <div class="list-group-item px-0 bg-transparent">
                        <i class="fas fa-landmark text-muted me-2"></i><strong>Fundação:</strong> 1912
                    </div>
                    <div class="list-group-item px-0 bg-transparent">
                        <i class="fas fa-building text-muted me-2"></i><strong>Estádio:</strong> Estádio da Esperança
                    </div>
                    <div class="list-group-item px-0 bg-transparent border-0">
                        <i class="fas fa-users text-muted me-2"></i><strong>Lotação:</strong> 45.000 lugares
                    </div>
                </div>

                <button class="btn btn-primary w-100 mt-4 fw-bold" onclick="toggleStats()">
                    <i class="fas fa-sync-alt me-2"></i>Ver Estatísticas da Época
                </button>
                <div id="estatisticas" class="alert alert-info mt-3 mb-0 text-center shadow-sm" style="display:none; border-radius:10px;">
                    <div class="row">
                        <div class="col-4 border-end"><strong>27</strong><br><small>Golos</small></div>
                        <div class="col-4 border-end"><strong>8</strong><br><small>Vitórias</small></div>
                        <div class="col-4"><strong>8</strong><br><small>Jogos</small></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Jogo de Penáltis -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm h-100" style="border-radius:15px;">
            <div class="card-header bg-primary text-white py-3 border-0 text-center" style="border-radius:15px 15px 0 0;">
                <h5 class="mb-0 fw-bold"><i class="fas fa-gamepad me-2"></i>Passatempo: Penáltis</h5>
            </div>
            <div class="card-body text-center p-4">
                <p class="text-muted mb-3">Consegues bater o guarda-redes? Escolhe o teu lado!</p>

                <!-- Marcador -->
                <div class="d-flex justify-content-center gap-4 mb-4">
                    <div class="text-center">
                        <div class="fs-1 fw-bold text-success" id="placar-golos">0</div>
                        <small class="text-muted">Golos</small>
                    </div>
                    <div class="text-center">
                        <div class="fs-1 fw-bold text-danger" id="placar-defesas">0</div>
                        <small class="text-muted">Defesas</small>
                    </div>
                    <div class="text-center">
                        <div class="fs-1 fw-bold text-dark" id="placar-tentativas">0</div>
                        <small class="text-muted">Tentativas</small>
                    </div>
                </div>

                <!-- Baliza SVG simples -->
                <div class="mb-4 mx-auto position-relative" style="max-width:400px; height:200px; background:linear-gradient(to bottom,#87CEEB,#4CAF50); border-radius:10px; overflow:hidden; border:3px solid #333;">
                    <!-- Rede da baliza -->
                    <div style="position:absolute; top:20%; left:15%; width:70%; height:60%; border:4px solid #fff; border-bottom:none; background:rgba(255,255,255,0.1);">
                        <div style="display:grid; grid-template-columns:repeat(6,1fr); height:100%; opacity:0.4;">
                            <?php for($i=0; $i<18; $i++): ?>
                            <div style="border:1px solid #fff;"></div>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <!-- Guarda-redes -->
                    <div id="guarda-redes" style="position:absolute; bottom:10%; left:40%; width:20%; height:40%; background:#e74c3c; border-radius:5px 5px 0 0; transition:left 0.3s;">
                        <div style="width:100%; height:30%; background:#f39c12; border-radius:50%; margin:auto;"></div>
                    </div>
                    <!-- Bola -->
                    <div id="bola" style="position:absolute; bottom:5%; left:45%; width:30px; height:30px; background:#fff; border-radius:50%; border:2px solid #333;"></div>
                    <!-- Resultado overlay -->
                    <div id="resultado-overlay" style="position:absolute; inset:0; display:none; align-items:center; justify-content:center; background:rgba(0,0,0,0.5);">
                        <div id="resultado-texto" class="text-white fw-bold fs-3"></div>
                    </div>
                </div>

                <div class="d-flex justify-content-center gap-3 mb-3">
                    <button class="btn btn-outline-primary px-4 fw-bold" onclick="rematar('esquerda')">
                        <i class="fas fa-arrow-left me-2"></i>Esquerda
                    </button>
                    <button class="btn btn-outline-success px-4 fw-bold" onclick="rematar('centro')">
                        <i class="fas fa-circle me-2"></i>Centro
                    </button>
                    <button class="btn btn-outline-danger px-4 fw-bold" onclick="rematar('direita')">
                        Direita<i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </div>
                <button class="btn btn-sm btn-outline-secondary" onclick="resetarJogo()">
                    <i class="fas fa-redo me-1"></i>Reiniciar Jogo
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Quiz de Futebol (valor acrescentado) -->
<div class="card border-0 shadow-sm mt-4" style="border-radius:15px;">
    <div class="card-header bg-success text-white py-3 border-0" style="border-radius:15px 15px 0 0;">
        <h5 class="mb-0 fw-bold"><i class="fas fa-question-circle me-2"></i>Quiz de Futebol</h5>
    </div>
    <div class="card-body p-4">
        <div id="quiz-container">
            <div class="text-center py-3">
                <div class="spinner-border text-success"></div>
                <p class="mt-2 text-muted">A carregar perguntas...</p>
            </div>
        </div>
        <div id="quiz-resultado" class="text-center mt-3" style="display:none;"></div>
    </div>
</div>

<script>
// ====== ESTATÍSTICAS ======
function toggleStats() {
    const div = document.getElementById('estatisticas');
    div.style.display = div.style.display === 'none' ? 'block' : 'none';
}

// ====== JOGO PENÁLTIS ======
let placarGolos    = 0;
let placarDefesas  = 0;
let placarTotal    = 0;
let animando       = false;

function rematar(lado) {
    if (animando) return;
    animando = true;

    const gr      = document.getElementById('guarda-redes');
    const bola    = document.getElementById('bola');
    const overlay = document.getElementById('resultado-overlay');
    const textoEl = document.getElementById('resultado-texto');

    // Mover GR aleatoriamente
    const posicoes  = { esquerda: '10%', centro: '40%', direita: '70%' };
    const ladosGR   = ['esquerda', 'centro', 'direita'];
    const movGR     = ladosGR[Math.floor(Math.random() * 3)];
    gr.style.left   = posicoes[movGR];

    // Mover bola para o lado escolhido
    const posBola   = { esquerda: '10%', centro: '45%', direita: '75%' };
    bola.style.left = posBola[lado];
    bola.style.bottom = '40%';
    bola.style.transition = 'all 0.4s ease';

    // Verificar golo
    const golo = movGR !== lado;
    placarTotal++;
    document.getElementById('placar-tentativas').textContent = placarTotal;

    setTimeout(() => {
        if (golo) {
            placarGolos++;
            document.getElementById('placar-golos').textContent = placarGolos;
            textoEl.innerHTML = '⚽ GOOOOOLO!';
            overlay.style.background = 'rgba(0,100,0,0.6)';
        } else {
            placarDefesas++;
            document.getElementById('placar-defesas').textContent = placarDefesas;
            textoEl.innerHTML = '🧤 DEFENDEU!';
            overlay.style.background = 'rgba(150,0,0,0.6)';
        }
        overlay.style.display = 'flex';

        setTimeout(() => {
            overlay.style.display = 'none';
            bola.style.left       = '45%';
            bola.style.bottom     = '5%';
            bola.style.transition = 'none';
            gr.style.left         = '40%';
            animando = false;
        }, 1500);
    }, 400);
}

function resetarJogo() {
    placarGolos = placarDefesas = placarTotal = 0;
    document.getElementById('placar-golos').textContent     = '0';
    document.getElementById('placar-defesas').textContent   = '0';
    document.getElementById('placar-tentativas').textContent = '0';
}

// ====== QUIZ via Fetch API ======
const perguntas = [
    { p: 'Quantos jogadores tem uma equipa de futebol em campo?',  opcoes: ['9','10','11','12'], correta: 2 },
    { p: 'Qual o país que mais vezes venceu o Mundial?',           opcoes: ['Alemanha','Argentina','Brasil','Espanha'], correta: 2 },
    { p: 'Quantos minutos tem um jogo de futebol normal?',         opcoes: ['80','90','100','120'], correta: 1 },
    { p: 'Qual a dimensão mínima de um campo de futebol (comprimento)?', opcoes: ['80m','90m','100m','110m'], correta: 1 },
    { p: 'Quantas substituições são permitidas por equipa num jogo?', opcoes: ['3','4','5','6'], correta: 2 },
];

let perguntaAtual = 0;
let pontuacao     = 0;

/**
 * Carrega o quiz usando Fetch API para simular chamada à API (demonstração).
 * Em produção, as perguntas viriam de um endpoint da API do servidor.
 */
function carregarQuiz() {
    // Simula chamada Fetch API ao servidor
    fetch('api/noticias.php?limit=1')
        .then(() => {
            // Após confirmar que a API responde, inicia quiz
            renderPergunta();
        })
        .catch(() => {
            // Mesmo com erro na API, mostra quiz com dados locais
            renderPergunta();
        });
}

function renderPergunta() {
    const container = document.getElementById('quiz-container');
    const resultado  = document.getElementById('quiz-resultado');

    if (perguntaAtual >= perguntas.length) {
        container.style.display = 'none';
        resultado.style.display = 'block';
        const pct = Math.round((pontuacao / perguntas.length) * 100);
        resultado.innerHTML = `
            <i class="fas fa-trophy fa-3x text-warning mb-3 d-block"></i>
            <h4 class="fw-bold">Quiz Terminado!</h4>
            <p class="text-muted">Acertaste <strong>${pontuacao}/${perguntas.length}</strong> perguntas (${pct}%)</p>
            <div class="progress mb-3" style="height:20px;">
                <div class="progress-bar bg-success" style="width:${pct}%">${pct}%</div>
            </div>
            <button class="btn btn-success fw-bold" onclick="reiniciarQuiz()">
                <i class="fas fa-redo me-2"></i>Jogar Novamente
            </button>
        `;
        return;
    }

    const q = perguntas[perguntaAtual];
    container.innerHTML = `
        <div class="mb-3 d-flex justify-content-between">
            <span class="fw-bold">Pergunta ${perguntaAtual + 1} de ${perguntas.length}</span>
            <span class="badge bg-success">Pontuação: ${pontuacao}</span>
        </div>
        <div class="progress mb-4" style="height:8px;">
            <div class="progress-bar bg-success" style="width:${((perguntaAtual)/perguntas.length)*100}%"></div>
        </div>
        <h5 class="fw-bold mb-4">${q.p}</h5>
        <div class="row g-2">
            ${q.opcoes.map((op, i) => `
                <div class="col-6">
                    <button class="btn btn-outline-dark w-100 py-3 quiz-btn" onclick="responder(${i})">
                        ${op}
                    </button>
                </div>
            `).join('')}
        </div>
    `;
}

function responder(idx) {
    const q    = perguntas[perguntaAtual];
    const btns = document.querySelectorAll('.quiz-btn');

    btns.forEach((b, i) => {
        b.disabled = true;
        if (i === q.correta) {
            b.classList.remove('btn-outline-dark');
            b.classList.add('btn-success');
        } else if (i === idx && idx !== q.correta) {
            b.classList.remove('btn-outline-dark');
            b.classList.add('btn-danger');
        }
    });

    if (idx === q.correta) pontuacao++;

    setTimeout(() => {
        perguntaAtual++;
        renderPergunta();
    }, 1000);
}

function reiniciarQuiz() {
    perguntaAtual = 0;
    pontuacao     = 0;
    document.getElementById('quiz-container').style.display = 'block';
    document.getElementById('quiz-resultado').style.display = 'none';
    renderPergunta();
}

document.addEventListener('DOMContentLoaded', carregarQuiz);
</script>

<?php include 'footer.php'; ?>
