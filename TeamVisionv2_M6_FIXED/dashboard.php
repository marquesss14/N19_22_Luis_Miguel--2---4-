<?php
/**
 * dashboard.php - Painel de controlo do utilizador autenticado
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
require_once 'functions/db.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user    = get_logged_user();
$isAdmin = is_admin();
$link    = connect_db();

$stats = [
    'total_users'      => 0,
    'total_news'       => 0,
    'total_messages'   => 0,
    'unread_messages'  => 0,
    'total_newsletter' => 0,
];

if ($link) {
    try {
        $stats['total_users']     = $link->query("SELECT COUNT(*) FROM app_users")->fetchColumn();
        $stats['total_news']      = $link->query("SELECT COUNT(*) FROM app_noticias")->fetchColumn();
        $stats['total_messages']  = $link->query("SELECT COUNT(*) FROM app_contactos")->fetchColumn();
        $stats['unread_messages'] = $link->query("SELECT COUNT(*) FROM app_contactos WHERE lida = 0")->fetchColumn();
    } catch (PDOException $e) { /* sem resultados */ }

    try {
        $stats['total_newsletter'] = $link->query("SELECT COUNT(*) FROM app_newsletter")->fetchColumn();
    } catch (PDOException $e) { $stats['total_newsletter'] = 0; }
}

$recentNews = [];
if ($link) {
    try {
        $stmt       = $link->query("SELECT titulo, created_at FROM app_noticias ORDER BY created_at DESC LIMIT 5");
        $recentNews = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) { $recentNews = []; }
}

include 'header.php';
?>
<div class="row">
    <!-- Sidebar -->
    <div class="col-md-3 mb-4">
        <div class="card border-0 shadow-sm" style="border-radius:15px;">
            <div class="card-body">
                <div class="text-center mb-4">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['name']) ?>&size=100&background=0d6efd&color=fff"
                         class="rounded-circle mb-3 shadow-sm" alt="Avatar">
                    <h5 class="mb-0 fw-bold"><?= htmlspecialchars($_SESSION['name']) ?></h5>
                    <small class="text-muted"><?= htmlspecialchars($_SESSION['auth_user']) ?></small><br>
                    <span class="badge bg-<?= $isAdmin ? 'danger' : 'primary' ?> mt-1">
                        <?= $isAdmin ? 'Admin' : 'Utilizador' ?>
                    </span>
                </div>

                <div class="list-group list-group-flush">
                    <a href="index.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-home me-2 text-primary"></i>Início
                    </a>
                    <a href="estatisticas_jogadores.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-users-line me-2 text-info"></i>Plantel
                    </a>
                    <a href="documentos.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-folder me-2 text-warning"></i>Documentos
                    </a>
                    <a href="chat.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-comments me-2 text-success"></i>Chat
                    </a>
                    <a href="noticias.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-newspaper me-2 text-info"></i>Notícias
                    </a>
                    <a href="contactos.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-envelope me-2 text-primary"></i>Contacto
                    </a>
                    <a href="extras.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-star me-2 text-warning"></i>Extras
                    </a>
                    <?php if ($isAdmin): ?>
                    <hr class="my-2">
                    <a href="admin_users.php" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-users-cog me-2 text-danger"></i>Utilizadores
                    </a>
                    <a href="contactos.php#mensagens" class="list-group-item list-group-item-action border-0 py-2 rounded mb-1">
                        <i class="fas fa-inbox me-2 text-danger"></i>Mensagens
                        <?php if ($stats['unread_messages'] > 0): ?>
                            <span class="badge bg-danger float-end"><?= $stats['unread_messages'] ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Conteúdo principal -->
    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0">Painel de Controlo</h2>
            <span class="badge bg-white text-dark shadow-sm p-2">
                <i class="fas fa-calendar me-1"></i><?= date('d/m/Y') ?>
            </span>
        </div>

        <!-- Estatísticas -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm text-white bg-primary" style="border-radius:15px;">
                    <div class="card-body text-center py-4">
                        <i class="fas fa-users fa-2x mb-2 opacity-75"></i>
                        <div class="fs-2 fw-bold"><?= $stats['total_users'] ?></div>
                        <div class="small text-uppercase fw-bold">Utilizadores</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm text-white bg-success" style="border-radius:15px;">
                    <div class="card-body text-center py-4">
                        <i class="fas fa-newspaper fa-2x mb-2 opacity-75"></i>
                        <div class="fs-2 fw-bold"><?= $stats['total_news'] ?></div>
                        <div class="small text-uppercase fw-bold">Notícias</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm text-dark bg-warning" style="border-radius:15px;">
                    <div class="card-body text-center py-4">
                        <i class="fas fa-envelope fa-2x mb-2 opacity-75"></i>
                        <div class="fs-2 fw-bold"><?= $stats['total_messages'] ?></div>
                        <div class="small text-uppercase fw-bold">Mensagens</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm text-white bg-info" style="border-radius:15px;">
                    <div class="card-body text-center py-4">
                        <i class="fas fa-bell fa-2x mb-2 opacity-75"></i>
                        <div class="fs-2 fw-bold"><?= $stats['total_newsletter'] ?></div>
                        <div class="small text-uppercase fw-bold">Newsletter</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Atividade Recente -->
        <div class="card border-0 shadow-sm" style="border-radius:15px;">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-history text-primary me-2"></i>Notícias Recentes</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Título</th>
                                <th>Data</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentNews)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">
                                    <i class="fas fa-newspaper me-2"></i>Sem notícias ainda.
                                </td></tr>
                            <?php else: ?>
                                <?php foreach ($recentNews as $news): ?>
                                <tr>
                                    <td><?= htmlspecialchars($news['titulo']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($news['created_at'])) ?></td>
                                    <td><span class="badge bg-success">Publicado</span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Acções rápidas -->
        <div class="row g-3 mt-3">
            <div class="col-md-4">
                <a href="chat.php" class="card border-0 shadow-sm text-decoration-none h-100" style="border-radius:12px;">
                    <div class="card-body text-center py-3">
                        <i class="fas fa-comments fa-2x text-success mb-2"></i>
                        <div class="fw-bold">Chat da Equipa</div>
                        <small class="text-muted">Fala com os colegas</small>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="documentos.php" class="card border-0 shadow-sm text-decoration-none h-100" style="border-radius:12px;">
                    <div class="card-body text-center py-3">
                        <i class="fas fa-cloud-upload-alt fa-2x text-primary mb-2"></i>
                        <div class="fw-bold">Documentos</div>
                        <small class="text-muted">Gerir ficheiros</small>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="estatisticas_jogadores.php" class="card border-0 shadow-sm text-decoration-none h-100" style="border-radius:12px;">
                    <div class="card-body text-center py-3">
                        <i class="fas fa-futbol fa-2x text-warning mb-2"></i>
                        <div class="fw-bold">Plantel</div>
                        <small class="text-muted">Ver jogadores</small>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
