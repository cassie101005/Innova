/**
 * InnovaPOS - App.js
 * Funciones globales: tema, sidebar, modales, toasts, fetch wrapper
 */

// ============================================
// Theme Toggle
// ============================================
(function initTheme() {
    const toggle = document.getElementById('theme-toggle');
    if (!toggle) return;

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('innova-theme', theme);
        toggle.textContent = theme === 'dark' ? '☀️' : '🌙';
    }

    const saved = localStorage.getItem('innova-theme') || 'light';
    applyTheme(saved);

    toggle.addEventListener('click', function () {
        const current = document.documentElement.getAttribute('data-theme');
        applyTheme(current === 'dark' ? 'light' : 'dark');
    });
})();

// ============================================
// Sidebar Toggle (mobile)
// ============================================
(function initSidebar() {
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    if (!menuToggle || !sidebar) return;

    function toggleSidebar() {
        sidebar.classList.toggle('active');
        if (overlay) overlay.classList.toggle('active');
    }

    menuToggle.addEventListener('click', toggleSidebar);
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }
})();

// ============================================
// Modal Helpers
// ============================================
function abrirModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('active');
        // Focus first input
        var firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) {
            setTimeout(function () { firstInput.focus(); }, 100);
        }
    }
}

function cerrarModal(id) {
    var modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('active');
    }
}

// Close modal on Escape key
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        var modals = document.querySelectorAll('.modal-overlay.active');
        modals.forEach(function (m) { m.classList.remove('active'); });
    }
});

// Close modal on overlay click
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay') && e.target.classList.contains('active')) {
        e.target.classList.remove('active');
    }
});

// ============================================
// Toast Notifications
// ============================================
function showToast(message, type) {
    type = type || 'info';
    var container = document.getElementById('toast-container');
    if (!container) return;

    var icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️'
    };

    var toast = document.createElement('div');
    toast.className = 'toast toast--' + type;
    toast.innerHTML = '<span class="toast__icon">' + (icons[type] || 'ℹ️') + '</span>' +
        '<span class="toast__message">' + message + '</span>';
    container.appendChild(toast);

    setTimeout(function () {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'opacity 0.3s, transform 0.3s';
        setTimeout(function () { toast.remove(); }, 300);
    }, 4000);
}

// ============================================
// Fetch Wrapper
// ============================================
function fetchAPI(url, options) {
    options = options || {};
    var defaults = {
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin'
    };

    var config = Object.assign({}, defaults, options);
    if (options.headers) {
        config.headers = Object.assign({}, defaults.headers, options.headers);
    }

    return fetch(url, config)
        .then(function (response) {
            if (!response.ok) {
                throw new Error('Error HTTP ' + response.status);
            }
            return response.json();
        })
        .catch(function (err) {
            showToast('Error de conexión: ' + err.message, 'error');
            throw err;
        });
}

// ============================================
// Utility: format currency
// ============================================
function formatCurrency(amount) {
    return '$' + parseFloat(amount).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

// Show URL params messages
(function checkMessages() {
    var params = new URLSearchParams(window.location.search);
    if (params.get('success')) {
        showToast(params.get('success'), 'success');
    }
    if (params.get('error')) {
        showToast(params.get('error'), 'error');
    }
})();
