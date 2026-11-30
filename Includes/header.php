<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit;
}
if (!headers_sent()) {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: SAMEORIGIN");
}
$vEstilosCss = @filemtime(dirname(__DIR__) . '/CSS/estilos.css') ?: 1;
?>
<!DOCTYPE html>
<html lang="es" class="theme-booting">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(function_exists('generarTokenCSRF') ? generarTokenCSRF() : '', ENT_QUOTES, 'UTF-8') ?>">
    <title>Portal RRHH - U.E.N Luis Urdaneta</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='%231e3c72' d='M32 4L8 14v16c0 15.2 10.2 28.8 24 32 13.8-3.2 24-16.8 24-32V14L32 4z'/%3E%3Ctext x='50%25' y='56%25' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-size='24' font-family='Arial' font-weight='bold'%3ELU%3C/text%3E%3C/svg%3E">

    <style>
        html.theme-booting *,
        html.theme-booting *::before,
        html.theme-booting *::after {
            transition: none !important;
            animation: none !important;
        }
    </style>

    <!-- Aplicar tema, colores y variables CSS de forma síncrona ANTES del primer pintado -->
    <script>
        (function() {
            var root = document.documentElement;
            if (localStorage.getItem('modoOscuro') === 'activado') {
                root.setAttribute('data-bs-theme', 'dark');
            }

            var rad = localStorage.getItem('borderRadiusLevel') || '2';
            root.style.setProperty('--radio', rad === '1' ? '0.3rem' : (rad === '3' ? '1.65rem' : '1rem'));

            var sbColor = localStorage.getItem('sidebarColor') || 'default';
            var sbCustom = localStorage.getItem('sidebarCustomColor') || '#1e3c72';
            if (sbColor === 'dark') root.style.setProperty('--color-sidebar', 'linear-gradient(180deg, #212529 0%, #000000 100%)');
            else if (sbColor === 'success') root.style.setProperty('--color-sidebar', 'linear-gradient(180deg, #198754 0%, #146c43 100%)');
            else if (sbColor === 'danger') root.style.setProperty('--color-sidebar', 'linear-gradient(180deg, #dc3545 0%, #b02a37 100%)');
            else if (sbColor === 'custom' && sbCustom) root.style.setProperty('--color-sidebar', sbCustom);

            var ACCENTS = {
                'default': '#0d6efd', 'indigo': '#6610f2', 'emerald': '#10b981',
                'violet': '#8b5cf6', 'amber': '#d97706', 'crimson': '#e11d48', 'teal': '#0d9488'
            };
            var acKey = localStorage.getItem('accentColor') || 'default';
            if (acKey !== 'default') {
                var hex = (acKey === 'custom') ? (localStorage.getItem('accentCustomColor') || '#0d6efd') : (ACCENTS[acKey] || '#0d6efd');
                var h = hex.replace('#', '');
                if (h.length === 3) h = h.split('').map(function(c) { return c + c; }).join('');
                var num = parseInt(h, 16) || 0x0d6efd;
                var r = (num >> 16) & 255, g = (num >> 8) & 255, b = num & 255;
                var dr = Math.max(0, Math.round(r * 0.84)).toString(16).padStart(2, '0');
                var dg = Math.max(0, Math.round(g * 0.84)).toString(16).padStart(2, '0');
                var db = Math.max(0, Math.round(b * 0.84)).toString(16).padStart(2, '0');
                root.style.setProperty('--accent-color', hex);
                root.style.setProperty('--accent-rgb', r + ', ' + g + ', ' + b);
                root.style.setProperty('--accent-hover', '#' + dr + dg + db);
            }
        })();
    </script>

    <!-- Bootstrap 5 + Iconos + CSS Propio (100% Offline) -->
    <link href="../CSS/bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../CSS/bootstrap-5.3.8-dist/css/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../CSS/estilos.css?v=<?= $vEstilosCss ?>" rel="stylesheet">

    <script>
        // CONTROL DE INSTANCIA ÚNICA (PESTAÑAS)
        const appChannel = new BroadcastChannel('rrhh_app_channel');
        let soyLaInstanciaOriginal = true;

        appChannel.postMessage('nueva_instancia_abierta');

        appChannel.onmessage = (evento) => {
            if (evento.data === 'nueva_instancia_abierta' && soyLaInstanciaOriginal) {
                appChannel.postMessage('instancia_previa_activa');
            } else if (evento.data === 'instancia_previa_activa') {
                soyLaInstanciaOriginal = false;
                const mostrarBloqueoPestana = () => {
                    document.body.innerHTML = `
                        <div class="d-flex justify-content-center align-items-center min-vh-100 p-3 bg-body-tertiary">
                            <div class="card border-0 shadow-lg text-center p-4 p-md-5" style="max-width: 480px;">
                                <div class="mx-auto mb-3 icon-circle bg-warning-subtle text-warning-emphasis" style="width: 72px; height: 72px;">
                                    <i class="bi bi-shield-exclamation fs-1"></i>
                                </div>
                                <h4 class="fw-bold mb-2">Sistema en Uso</h4>
                                <p class="text-muted small mb-4">
                                    El Portal RRHH ya se encuentra abierto en otra pestaña principal. Para proteger la integridad de los datos, esta instancia secundaria ha sido bloqueada.
                                </p>
                                <button onclick="cerrarPestanaSeguro()" class="btn btn-danger rounded-pill px-4 fw-bold">
                                    <i class="bi bi-x-circle me-1"></i> Cerrar esta pestaña
                                </button>
                            </div>
                        </div>
                    `;
                };
                if (document.body) mostrarBloqueoPestana();
                else document.addEventListener('DOMContentLoaded', mostrarBloqueoPestana);
                window.stop();
            }
        };

        function cerrarPestanaSeguro() {
            window.close();
            setTimeout(() => { window.location.href = "about:blank"; }, 100);
        }
    </script>
</head>
<body>
<script>
    (function() {
        var b = document.body;
        var cardStyle = localStorage.getItem('cardStyle') || 'shadow';
        b.classList.add(cardStyle === 'flat' ? 'cards-flat' : (cardStyle === 'glass' ? 'cards-glass' : 'cards-shadow'));

        var pat = localStorage.getItem('bgPattern') || 'solid';
        if (pat === 'gradient' || pat === 'dots' || pat === 'grid') b.classList.add('bg-pattern-' + pat);

        var btnSt = localStorage.getItem('btnStyle') || 'default';
        if (btnSt === 'pill' || btnSt === 'square') b.classList.add('btn-style-' + btnSt);

        var navSt = localStorage.getItem('navbarStyle') || 'solid';
        if (navSt === 'accent' || navSt === 'glass') b.classList.add('navbar-style-' + navSt);

        var linkSt = localStorage.getItem('sidebarLinkStyle') || 'pill';
        if (linkSt === 'block' || linkSt === 'minimal') b.classList.add('sidebar-style-' + linkSt);

        if (localStorage.getItem('reduceMotion') === 'true') b.classList.add('reduce-motion');
        if (localStorage.getItem('highContrast') === 'true') b.classList.add('high-contrast');
        if ((localStorage.getItem('accentColor') || 'default') !== 'default') b.classList.add('custom-accent');

        var ff = localStorage.getItem('fontFamily') || 'default';
        if (ff && ff !== 'default') b.style.fontFamily = ff;

        var fs = localStorage.getItem('fontSize') || '2';
        if (fs === '1') b.style.fontSize = '0.85rem';
        else if (fs === '3') b.style.fontSize = '1.1rem';

        var wp = localStorage.getItem('customWallpaper');
        if (wp && wp.trim() !== '') {
            var dim = (parseInt(localStorage.getItem('wallpaperDim') || '35', 10) / 100).toFixed(2);
            b.style.backgroundImage = "linear-gradient(rgba(0, 0, 0, " + dim + "), rgba(0, 0, 0, " + dim + ")), url('" + wp + "')";
            b.classList.add('has-wallpaper');
        }
    })();
</script>
<div id="wrapper">
<script>
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        document.getElementById('wrapper').classList.add('sidebar-collapsed');
    }
</script>