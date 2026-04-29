<?php
/**
 * admin_users.php - Gestão de utilizadores (só admin)
 * TeamVision - Módulo 6
 */
require_once 'auth.php';
if (!is_admin()) { header('Location: dashboard.php'); exit; }
require_once 'functions/db.php';

$link  = connect_db();
$users = $link->query("SELECT id, name, email, role FROM app_users ORDER BY id DESC")->fetchAll();

include 'header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="fw-bold"><i class="fas fa-users-cog text-warning me-2"></i>Gestão de Utilizadores</h2>
    <a href="add_user.php" class="btn btn-success fw-bold">
        <i class="fas fa-user-plus me-2"></i>Novo Utilizador
    </a>
</div>

<!-- Barra de pesquisa via Fetch API -->
<div class="mb-3">
    <input type="text" id="pesquisa-user" class="form-control" placeholder="🔍 Pesquisar utilizador por nome ou email..."
           oninput="pesquisarUtilizadores(this.value)">
</div>

<div class="card border-0 shadow-sm" style="border-radius:15px;">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>Email</th>
                        <th>Perfil</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="tabela-users">
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td>
                            <span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                <?= ucfirst($u['role']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary me-1">
                                <i class="fas fa-edit"></i>
                            </a>
                            <?php if ($u['email'] !== $_SESSION['auth_user']): ?>
                            <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger"
                               onclick="return confirm('Apagar utilizador <?= htmlspecialchars(addslashes($u['name'])) ?>?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php else: ?>
                            <button class="btn btn-sm btn-outline-secondary" disabled title="Não pode apagar a sua própria conta">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
/**
 * Pesquisa de utilizadores via Fetch API (filtragem do lado do cliente)
 * Para demonstrar uso do Fetch, pode também ser feita no servidor.
 */
const todosUsers = <?= json_encode($users) ?>;

function pesquisarUtilizadores(termo) {
    termo = termo.toLowerCase().trim();
    const tbody = document.getElementById('tabela-users');

    if (!termo) {
        renderUsers(todosUsers);
        return;
    }

    const filtrados = todosUsers.filter(u =>
        u.name.toLowerCase().includes(termo) ||
        u.email.toLowerCase().includes(termo)
    );
    renderUsers(filtrados);
}

function renderUsers(lista) {
    const tbody = document.getElementById('tabela-users');
    const sessEmail = <?= json_encode($_SESSION['auth_user']) ?>;

    if (lista.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted py-4">Nenhum utilizador encontrado.</td></tr>';
        return;
    }

    tbody.innerHTML = lista.map(u => `
        <tr>
            <td>${u.id}</td>
            <td><strong>${escHTML(u.name)}</strong></td>
            <td>${escHTML(u.email)}</td>
            <td><span class="badge bg-${u.role === 'admin' ? 'danger' : 'primary'}">${u.role === 'admin' ? 'Admin' : 'User'}</span></td>
            <td>
                <a href="edit_user.php?id=${u.id}" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                ${u.email !== sessEmail
                    ? `<a href="delete_user.php?id=${u.id}" class="btn btn-sm btn-outline-danger"
                         onclick="return confirm('Apagar utilizador ${escHTML(u.name)}?')"><i class="fas fa-trash"></i></a>`
                    : `<button class="btn btn-sm btn-outline-secondary" disabled><i class="fas fa-trash"></i></button>`
                }
            </td>
        </tr>
    `).join('');
}

function escHTML(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}
</script>

<?php include 'footer.php'; ?>
