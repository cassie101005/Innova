<?php
/**
 * InnovaPOS - Login Page (Secure)
 */
require_once __DIR__ . '/../../includes/security.php';
$error = $mensaje['error'] ?? null;
$expiredMsg = ($_GET['expired'] ?? '') === '1' ? 'Tu sesión ha expirado. Inicia sesión de nuevo.' : null;
?>
<!DOCTYPE html>
<html lang="es" data-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Iniciar sesión en InnovaPOS - Sistema POS Inteligente">
    <meta name="theme-color" content="#0f172a">
    <title>Iniciar Sesión —
        <?= APP_NAME ?>
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/styles.css">
</head>

<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-card__logo">
                <div class="login-card__logo-icon">iP</div>
                <h1>InnovaPOS</h1>
                <p>Sistema POS Inteligente para PyMES</p>
            </div>

            <?php if ($expiredMsg): ?>
                <div class="login-error" role="alert">
                    ⏰ <?= sanitize($expiredMsg) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="login-error" role="alert">
                    ⚠️ <?= sanitize($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="?page=login" novalidate>
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="email" class="form-label">Correo Electrónico</label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="tu@correo.com…"
                        autocomplete="email" inputmode="email" spellcheck="false" required
                        value="<?= sanitize($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-input" placeholder="Tu contraseña…"
                        autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn--primary btn--lg" id="login-submit" style="width: 100%;">
                    Iniciar Sesión
                </button>

                <div style="text-align: center; margin-top: 16px;">
                    <a href="#"
                        style="color: var(--primary-500); font-size: 0.82rem; text-decoration: none; font-weight: 500;">¿Olvidé
                        mi contraseña?</a>
                </div>

                <div style="text-align: center; margin-top: 24px;">
                    <span style="color: var(--text-tertiary); font-size: 0.85rem;">¿No tienes cuenta en InnovaPOS?
                    </span>
                    <a href="?page=register"
                        style="color: var(--primary-500); font-size: 0.85rem; text-decoration: none; font-weight: 600;">Regístrate
                        gratis</a>
                </div>
            </form>

            <p style="text-align:center; margin-top:24px; font-size:0.78rem; color:#64748b;">
                Demo: admin@innova.com / password
            </p>
        </div>
    </div>
</body>

</html>