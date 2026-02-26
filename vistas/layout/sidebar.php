<?php
$currentPage = $page ?? 'dashboard';
$user = currentUser();
$initials = '';
$words = explode(' ', $user['nombre']);
foreach ($words as $w) {
    $initials .= mb_strtoupper(mb_substr($w, 0, 1));
}
$initials = mb_substr($initials, 0, 2);
?>

<!-- Sidebar Overlay (mobile) -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<!-- Sidebar Navigation -->
<nav class="sidebar" id="sidebar" role="navigation" aria-label="Menú principal">
    <div class="sidebar__brand">
        <div class="sidebar__brand-icon">iP</div>
        <div>
            <div class="sidebar__brand-text">InnovaPOS</div>
        </div>
        <span class="sidebar__brand-badge">IA</span>
    </div>

    <div class="sidebar__nav">
        <div class="sidebar__label">Principal</div>
        <a href="?page=dashboard"
            class="sidebar__link <?= $currentPage === 'dashboard' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">📊</span> Dashboard
        </a>
        <a href="?page=ventas" class="sidebar__link <?= $currentPage === 'ventas' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">💰</span> Punto de Venta
        </a>

        <div class="sidebar__label">Gestión</div>
        <a href="?page=productos"
            class="sidebar__link <?= $currentPage === 'productos' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">📦</span> Productos
        </a>
        <a href="?page=inventario"
            class="sidebar__link <?= $currentPage === 'inventario' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">📋</span> Inventario
        </a>
        <a href="?page=compras" class="sidebar__link <?= $currentPage === 'compras' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">🛒</span> Compras
        </a>

        <div class="sidebar__label">Contactos</div>
        <a href="?page=clientes"
            class="sidebar__link <?= $currentPage === 'clientes' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">👥</span> Clientes
        </a>
        <a href="?page=proveedores"
            class="sidebar__link <?= $currentPage === 'proveedores' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">🏭</span> Proveedores
        </a>

        <div class="sidebar__label">Inteligencia</div>
        <a href="?page=ia" class="sidebar__link <?= $currentPage === 'ia' ? 'sidebar__link--active' : '' ?>">
            <span class="sidebar__link-icon">🤖</span> Agente IA
            <span class="sidebar__link-badge">Nuevo</span>
        </a>
    </div>

    <div class="sidebar__footer">
        <div class="sidebar__user">
            <div class="sidebar__user-avatar">
                <?= $initials ?>
            </div>
            <div class="sidebar__user-info">
                <div class="sidebar__user-name">
                    <?= sanitize($user['nombre']) ?>
                </div>
                <div class="sidebar__user-role">
                    <?= sanitize($user['rol']) ?>
                </div>
            </div>
        </div>
        <a href="?page=logout" class="sidebar__link" style="margin-top:8px;">
            <span class="sidebar__link-icon">🚪</span> Cerrar Sesión
        </a>
    </div>
</nav>