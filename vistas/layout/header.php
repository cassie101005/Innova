<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="InnovaPOS - Sistema POS Inteligente con IA para PyMES">
    <meta name="theme-color" content="#0f172a">
    <title>
        <?= APP_NAME ?> — Sistema POS Inteligente
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/styles.css">
    <script>
        // Apply saved theme before render to avoid flash
        (function () {
            var theme = localStorage.getItem('innova-theme') || 'light';
            document.documentElement.setAttribute('data-theme', theme);
        })();
    </script>
</head>

<body>
    <a href="#main-content" class="skip-link">Saltar al contenido principal</a>
    <div class="app-wrapper">

        <!-- Top Bar -->
        <header class="top-bar" role="banner">
            <div class="top-bar__left">
                <button class="menu-toggle" id="menu-toggle" aria-label="Abrir menú de navegación"
                    type="button">☰</button>
                <h1 class="top-bar__title" id="page-title">
                    <?php
                    $titles = [
                        'dashboard' => '📊 Dashboard',
                        'productos' => '📦 Productos',
                        'ventas' => '💰 Punto de Venta',
                        'compras' => '🛒 Compras',
                        'inventario' => '📋 Inventario',
                        'clientes' => '👥 Clientes',
                        'proveedores' => '🏭 Proveedores',
                        'ia' => '🤖 Agente Inteligente',
                    ];
                    echo $titles[$page] ?? 'InnovaPOS';
                    ?>
                </h1>
            </div>
            <div class="top-bar__right">
                <button class="theme-toggle" id="theme-toggle" aria-label="Cambiar tema claro/oscuro" type="button">
                    🌙
                </button>
            </div>
        </header>