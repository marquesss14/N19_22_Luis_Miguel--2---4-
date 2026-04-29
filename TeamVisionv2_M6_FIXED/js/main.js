/**
 * main.js - JavaScript principal da aplicação TeamVision
 * Inicializações Bootstrap e utilitários globais.
 * TeamVision - Módulo 6
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── Ativar tooltips Bootstrap em todos os elementos com data-bs-toggle="tooltip" ──
    const tooltipEls = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipEls.forEach(el => new bootstrap.Tooltip(el));

    // ── Ativar popovers Bootstrap ──
    const popoverEls = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverEls.forEach(el => new bootstrap.Popover(el));

    // ── Auto-fechar alertas após 5 segundos ──
    document.querySelectorAll('.alert:not(.alert-permanent)').forEach(alert => {
        setTimeout(() => {
            if (alert && alert.parentNode) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity    = '0';
                setTimeout(() => alert.remove(), 500);
            }
        }, 5000);
    });

    // ── Indicador de loading nos formulários tradicionais (não Fetch) ──
    document.querySelectorAll('form[method="POST"]').forEach(form => {
        form.addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            if (btn && !btn.dataset.noLoad) {
                btn.disabled   = true;
                btn.innerHTML  = '<span class="spinner-border spinner-border-sm me-2"></span>A processar...';
            }
        });
    });

    // ── Confirmar antes de apagar (links com data-confirm) ──
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Tem a certeza?')) {
                e.preventDefault();
            }
        });
    });
});
