<?php
/** Define la cabecera común, la navegación y los avisos de la sesión. */
$user = current_user();
$notice = consume_flash();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Joyería artesanal e industrial con historias que perduran.">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/styles.css">
    <script defer src="assets/validation.js"></script>
    <script defer src="assets/cart.js"></script>
    <script defer src="assets/catalog.js"></script>
</head>
<body>
    <header class="site-header">
        <a class="brand" href="./" aria-label="Tuunich, inicio">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span>TUUNICH<small>JOYERÍA CON HISTORIA</small></span>
        </a>
        <nav class="main-nav" aria-label="Navegación principal">
            <a href="./">Catálogo</a>
            <?php if ($user === null): ?>
                <a href="./#acceso">Iniciar sesión</a><a href="registro">Crear cuenta</a>
            <?php elseif ($user['role'] === 'customer'): ?>
                <a href="carrito">Carrito</a><a href="cuenta">Mi cuenta</a>
            <?php else: ?>
                <a href="productos">Productos</a><a href="usuarios">Usuarios</a><a href="reportes">Reportes</a>
            <?php endif; ?>
        </nav>
        <?php if ($user !== null): ?>
            <form method="post" action="salir" class="logout-form">
                <?= csrf_field() ?><button class="header-link" type="submit">Salir, <?= e($user['name']) ?></button>
            </form>
        <?php endif; ?>
    </header>
    <main class="page-main">
        <?php if ($notice !== null): ?>
            <div class="notice notice-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div>
        <?php endif; ?>
