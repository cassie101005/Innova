<?php
/**
 * InnovaPOS - Registro de Nueva Empresa (SaaS)
 */
require_once __DIR__ . '/../../includes/security.php';
$error = $mensaje['error'] ?? null;
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Registro InnovaPOS - Sistema POS Inteligente">
    <meta name="theme-color" content="#0f172a">
    <title>Crear Cuenta —
        <?= APP_NAME ?>
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/styles.css">
    <style>
        .register-card {
            max-width: 500px;
        }
    </style>
</head>

<body>
    <div class="login-page">
        <div class="login-card register-card">
            <div class="login-card__logo">
                <div class="login-card__logo-icon">iP</div>
                <h1>Crea tu cuenta</h1>
                <p>Empieza a gestionar tu negocio con InnovaPOS</p>
            </div>

            <?php if ($error): ?>
                <div class="login-error" role="alert">
                    ⚠️
                    <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="?page=register" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="empresa" class="form-label">Nombre de tu Empresa / Tienda</label>
                    <input type="text" id="empresa" name="empresa" class="form-input" placeholder="Ej: Mi Supermercado"
                        required value="<?= sanitize($_POST['empresa'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="nombre" class="form-label">Tu Nombre Completo</label>
                    <input type="text" id="nombre" name="nombre" class="form-input" placeholder="Juan Pérez" required
                        value="<?= sanitize($_POST['nombre'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Correo Electrónico (Será tu usuario)</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="tu@correo.com"
                        autocomplete="email" inputmode="email" spellcheck="false" required
                        value="<?= sanitize($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Contraseña Segura</label>
                    <input type="password" id="password" name="password" class="form-input"
                        placeholder="Min. 8 caracteres, números y letras" autocomplete="new-password" required>
                    <small style="color:var(--text-tertiary); display:block; margin-top:4px;">Debe contener al menos 8
                        caracteres, mayúsculas, minúsculas, números y símbolos (!@#$%).</small>
                </div>

                <button type="submit" class="btn btn--primary btn--lg" style="width: 100%; margin-top: 12px;">
                    Crear Cuenta y Comenzar
                </button>

                <div style="text-align: center; margin-top: 24px;">
                    <span style="color: var(--text-tertiary); font-size: 0.85rem;">¿Ya tienes una cuenta? </span>
                    <a href="?page=login"
                        style="color: var(--primary-500); font-size: 0.85rem; text-decoration: none; font-weight: 600;">Inicia
                        Sesión aquí</a>
                </div>
            </form>
        </div>
    </div>
</body>

</html>