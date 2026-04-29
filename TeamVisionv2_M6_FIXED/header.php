<?php
/**
 * header.php - Cabeçalho global da aplicação
 * Navbar moderna com Bootstrap 5, ícones e link ativo.
 * TeamVision - Módulo 6
 */
require_once __DIR__ . '/auth.php';

$pagina_atual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Team Vision - Plataforma de gestão de equipa de futebol">
    <title>Team Vision</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --tv-blue: #1a56db;
            --tv-dark: #0f1729;
            --tv-accent: #3b82f6;
        }

        body { background: #f0f4f8; }
        main { min-height: calc(100vh - 160px); padding-bottom: 40px; }

        /* ── NAVBAR ─────────────────────────────────────────── */
        .tv-navbar {
            background: var(--tv-dark);
            border-bottom: 3px solid var(--tv-blue);
            padding: 0;
            box-shadow: 0 2px 20px rgba(0,0,0,.4);
        }
        .tv-navbar .navbar-brand {
            font-weight: 900;
            font-size: 1.25rem;
            letter-spacing: .5px;
            color: #fff !important;
            padding: 14px 0;
            gap: 8px;
        }
        .tv-navbar .navbar-brand .brand-icon {
            width: 34px; height: 34px;
            background: var(--tv-blue);
            border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 16px;
        }

        /* Links */
        .tv-navbar .nav-link {
            color: rgba(255,255,255,.7) !important;
            font-size: .85rem;
            font-weight: 500;
            padding: 18px 12px !important;
            transition: color .2s, border-bottom .2s;
            border-bottom: 3px solid transparent;
            white-space: nowrap;
        }
        .tv-navbar .nav-link:hover {
            color: #fff !important;
            border-bottom-color: rgba(255,255,255,.3);
        }
        .tv-navbar .nav-link.nav-active {
            color: #fff !important;
            border-bottom-color: var(--tv-blue);
        }
        .tv-navbar .nav-link i { font-size: .78rem; margin-right: 4px; }

        /* Badge admin no link */
        .tv-navbar .nav-link.nav-admin { color: #fbbf24 !important; }
        .tv-navbar .nav-link.nav-admin:hover,
        .tv-navbar .nav-link.nav-admin.nav-active { color: #f59e0b !important; border-bottom-color: #f59e0b; }

        /* Área do utilizador */
        .tv-user-area {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 0;
        }
        .tv-avatar {
            width: 32px; height: 32px; border-radius: 50%;
            background: var(--tv-blue);
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: .8rem; color: #fff;
            text-transform: uppercase; flex-shrink: 0;
        }
        .tv-user-name {
            font-size: .85rem; color: rgba(255,255,255,.9);
            font-weight: 600; line-height: 1;
        }
        .tv-user-role {
            font-size: .7rem;
            color: rgba(255,255,255,.5);
            line-height: 1;
        }
        .tv-btn-logout {
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.15);
            color: rgba(255,255,255,.8) !important;
            font-size: .8rem;
            padding: 5px 12px;
            border-radius: 6px;
            transition: all .2s;
        }
        .tv-btn-logout:hover {
            background: rgba(220,53,69,.8);
            border-color: transparent;
            color: #fff !important;
        }

        /* Toggler mobile */
        .tv-navbar .navbar-toggler {
            border: 1px solid rgba(255,255,255,.2);
            padding: 5px 10px;
        }
        .tv-navbar .navbar-toggler-icon {
            filter: invert(1);
        }

        /* Mobile: links sem border-bottom, com separador */
        @media (max-width: 991px) {
            .tv-navbar .nav-link {
                padding: 10px 15px !important;
                border-bottom: none !important;
                border-left: 3px solid transparent;
            }
            .tv-navbar .nav-link.nav-active {
                border-left-color: var(--tv-blue);
                background: rgba(255,255,255,.05);
            }
            .tv-user-area { border-top: 1px solid rgba(255,255,255,.1); padding-top: 12px; margin-top: 8px; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg tv-navbar">
    <div class="container">
        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <span class="brand-icon me-2"><i class="fa-solid fa-futbol"></i></span>
            Team Vision
        </a>

        <!-- Toggler mobile -->
        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse" data-bs-target="#navMenu"
                aria-controls="navMenu" aria-expanded="false" aria-label="Abrir menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navMenu">
            <!-- Links principais -->
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='index.php'?'nav-active':'' ?>" href="index.php">
                        <i class="fas fa-home"></i>Início
                    </a>
                </li>
                <?php if (is_logged_in()): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='dashboard.php'?'nav-active':'' ?>" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='estatisticas_jogadores.php'?'nav-active':'' ?>" href="estatisticas_jogadores.php">
                        <i class="fas fa-users"></i>Plantel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='documentos.php'?'nav-active':'' ?>" href="documentos.php">
                        <i class="fas fa-folder"></i>Documentos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='chat.php'?'nav-active':'' ?>" href="chat.php">
                        <i class="fas fa-comments"></i>Chat
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='noticias.php'?'nav-active':'' ?>" href="noticias.php">
                        <i class="fas fa-newspaper"></i>Notícias
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='contactos.php'?'nav-active':'' ?>" href="contactos.php">
                        <i class="fas fa-envelope"></i>Contacto
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $pagina_atual==='extras.php'?'nav-active':'' ?>" href="extras.php">
                        <i class="fas fa-star"></i>Extras
                    </a>
                </li>
                <?php if (is_admin()): ?>
                <li class="nav-item">
                    <a class="nav-link nav-admin <?= $pagina_atual==='admin_users.php'?'nav-active':'' ?>" href="admin_users.php">
                        <i class="fas fa-users-cog"></i>Admin
                    </a>
                </li>
                <?php endif; ?>
                <?php endif; ?>
            </ul>

            <!-- Utilizador -->
            <div class="tv-user-area">
                <?php if (is_logged_in()):
                    $inicial = strtoupper(mb_substr($_SESSION['name'], 0, 1));
                    $is_admin = is_admin();
                ?>
                    <div class="tv-avatar"><?= $inicial ?></div>
                    <div>
                        <div class="tv-user-name"><?= htmlspecialchars($_SESSION['name']) ?></div>
                        <div class="tv-user-role">
                            <?= $is_admin
                                ? '<span style="color:#fbbf24;">&#9670; Admin</span>'
                                : '<span style="color:#60a5fa;">&#9670; Utilizador</span>' ?>
                        </div>
                    </div>
                    <a class="tv-btn-logout ms-1" href="logout.php" title="Terminar sessão">
                        <i class="fas fa-sign-out-alt me-1"></i>Sair
                    </a>
                <?php else: ?>
                    <a class="btn btn-sm fw-bold px-3 py-2"
                       style="background:var(--tv-blue);color:#fff;border-radius:8px;" href="login.php">
                        <i class="fas fa-sign-in-alt me-1"></i>Entrar
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container mt-4">
