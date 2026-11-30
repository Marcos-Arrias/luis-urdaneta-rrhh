<?php
$csrfTokenGlobal = function_exists('generarTokenCSRF') ? generarTokenCSRF() : '';
$uidTour = $_SESSION['admin_id'] ?? 0;
$vScriptJs = @filemtime(dirname(__DIR__) . '/JS/script.js') ?: 1;
$tourPerms = [
    'dashboard'      => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/dashboard.php', 'LEER') : false,
    'personal1'      => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/personal.php?tipo=1', 'LEER') : false,
    'personal1_edit' => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/personal.php?tipo=1', 'CREAR') : false,
    'organigrama'    => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/organigrama.php', 'LEER') : false,
    'org_crear'      => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/organigrama.php', 'CREAR') : false,
    'org_exportar'   => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/organigrama.php', 'EXPORTAR') : false,
    'calendario'     => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/calendario.php', 'LEER') : false,
    'cal_crear'      => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/calendario.php', 'CREAR') : false,
    'asistencias'    => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/asistencias.php', 'LEER') : false,
    'asist_crear'    => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/asistencias.php', 'CREAR') : false,
    'cronograma'     => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/cronograma.php', 'LEER') : false,
    'cron_crear'     => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/cronograma.php', 'CREAR') : false,
    'documentos'     => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/documentos.php', 'LEER') : false,
    'docs_crear'     => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/documentos.php', 'CREAR') : false,
    'historial'      => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/historial.php', 'LEER') : false,
    'configuracion'  => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/configuracion.php', 'LEER') : false,
    'cfg_crear'      => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/Pages/configuracion.php', 'CREAR') : false,
    'cfg_exportar'   => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/PHP/exportar.php', 'EXPORTAR') : false,
    'cfg_importar'   => (isset($pdo) && function_exists('tienePermisoVista')) ? tienePermisoVista($pdo, $uidTour, '/PHP/importar.php', 'CREAR') : false
];
?>
</div> <!-- Cierra el container-fluid -->
        </div> <!-- Cierra el page-content-wrapper -->
    </div> <!-- Cierra el wrapper principal -->

    <!-- Token CSRF global y Carga de JS de Bootstrap Local -->
    <script>window.CSRF_TOKEN = <?= json_encode($csrfTokenGlobal) ?>;</script>
    <script src="../CSS/bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
    <script src="../JS/script.js?v=<?= $vScriptJs ?>"></script>

    <!-- ======================================================== -->
    <!-- MODAL DE BIENVENIDA / PREGUNTA DE TUTORIAL (1RA VEZ)     -->
    <!-- ======================================================== -->
    <div class="modal fade" id="modalBienvenidaTutorial" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg text-center p-4 rounded-4">
                <div class="modal-body p-0">
                    <div class="mb-3">
                        <i class="bi bi-mortarboard-fill text-primary" style="font-size: 4rem;"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Portal RRHH Urdaneta</h3>
                    <p class="text-primary fw-bold small mb-3">U.E.N Luis Urdaneta</p>
                    <p class="text-muted small mb-4">¿Es tu primera vez administrando el sistema? Realiza el <strong>Tour Maestro Interactivo</strong> que recorrerá en vivo cada página, pestaña y formulario disponible para tu rol explicándote cómo usarlos.</p>
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-primary rounded-pill fw-bold py-2 shadow-sm" onclick="iniciarRecorridoGuiado()">
                            <i class="bi bi-compass-fill me-1"></i> Iniciar Tour Maestro Completo
                        </button>
                        <button type="button" class="btn btn-icon-theme rounded-pill fw-bold py-2" onclick="omitirTutorial()">
                            Omitir e ir directo al sistema
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- TARJETA FLOTANTE DEL TOUR MAESTRO MULTI-PÁGINA           -->
    <!-- ======================================================== -->
    <div id="tour-card" class="card shadow-lg border-2 border-primary position-fixed rounded-4 d-none" style="width: 370px; max-width: 92vw; z-index: 1095; bottom: 22px; right: 22px; transition: all 0.25s ease;">
        <div class="progress rounded-top-4" style="height: 6px;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="tour-progress" style="width: 5%;"></div>
        </div>
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary text-white fw-bold px-2 py-1 rounded-pill" id="tour-step-badge">Paso 1</span>
                    <span class="badge bg-body-secondary text-body border small" id="tour-location-badge">Dashboard</span>
                </div>
                <button type="button" class="btn-close small" onclick="finalizarTutorial()" title="Finalizar Tour"></button>
            </div>
            <h6 class="fw-bold mb-1 text-primary" id="tour-title">Título</h6>
            <p class="small text-muted mb-3" id="tour-desc" style="line-height: 1.45;">Descripción...</p>
            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                <button type="button" class="btn btn-sm btn-icon-theme rounded-pill px-3 fw-bold" id="tour-prev-btn" onclick="moverPasoTutorial(-1)">
                    <i class="bi bi-arrow-left me-1"></i>Atrás
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold shadow-sm" id="tour-next-btn" onclick="moverPasoTutorial(1)">
                    Siguiente<i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- SCRIPT GLOBAL DE APARIENCIA                              -->
    <!-- ======================================================== -->
    <script>
    const ACCENT_PRESETS = {
        'default': '#0d6efd',
        'indigo':  '#6610f2',
        'emerald': '#10b981',
        'violet':  '#8b5cf6',
        'amber':   '#d97706',
        'crimson': '#e11d48',
        'teal':    '#0d9488'
    };

    function hexToRgbTuple(hex) {
        hex = (hex || '#0d6efd').replace('#', '');
        if (hex.length === 3) hex = hex.split('').map(c => c + c).join('');
        const num = parseInt(hex, 16) || 0x0d6efd;
        const r = (num >> 16) & 255, g = (num >> 8) & 255, b = num & 255;
        return { r, g, b, rgb: `${r}, ${g}, ${b}` };
    }

    function darkenHex(hex, factor = 0.84) {
        const { r, g, b } = hexToRgbTuple(hex);
        const dr = Math.max(0, Math.round(r * factor));
        const dg = Math.max(0, Math.round(g * factor));
        const db = Math.max(0, Math.round(b * factor));
        return '#' + [dr, dg, db].map(x => x.toString(16).padStart(2, '0')).join('');
    }

    function aplicarDensidadTabla(valor) {
        document.querySelectorAll('.table').forEach(tabla => {
            tabla.classList.remove('table-sm');
            tabla.style.fontSize = '';
            tabla.querySelectorAll('th, td').forEach(c => c.style.padding = '');
            if (valor === '1') { tabla.classList.add('table-sm'); tabla.style.fontSize = '0.85rem'; }
            else if (valor === '3') { tabla.querySelectorAll('th, td').forEach(c => c.style.padding = '1.2rem 0.5rem'); }
        });
    }

    // Aplicar densidad de tabla de forma síncrona antes del primer paint mientras theme-booting está activo
    aplicarDensidadTabla(localStorage.getItem('tableDensity') || '2');

    document.addEventListener("DOMContentLoaded", () => {
        // 1. Sidebar colapsable
        const wrapper = document.getElementById('wrapper');
        const menuToggle = document.getElementById('menu-toggle');
        if (wrapper && localStorage.getItem('sidebarCollapsed') === 'true') wrapper.classList.add('sidebar-collapsed');
        if (menuToggle && wrapper) {
            menuToggle.addEventListener('click', (e) => {
                e.preventDefault();
                wrapper.classList.toggle('sidebar-collapsed');
                localStorage.setItem('sidebarCollapsed', wrapper.classList.contains('sidebar-collapsed'));
            });
        }

        // 2. Modo Oscuro sincronizado + Sol/Luna
        const switchModo = document.getElementById('switchModoOscuro');
        const quickThemeBtn = document.getElementById('quickThemeToggle');

        window.sincronizarTemaUI = function(esOscuro) {
            document.documentElement.setAttribute('data-bs-theme', esOscuro ? 'dark' : 'light');
            localStorage.setItem('modoOscuro', esOscuro ? 'activado' : 'desactivado');
            if (switchModo) switchModo.checked = esOscuro;
            const lblCard = document.getElementById('lblModoOscuroEstado');
            if (lblCard) lblCard.innerText = esOscuro ? 'Modo Oscuro' : 'Modo Claro';
            const lbl = document.getElementById('quickThemeLabel');
            const bdg = document.getElementById('quickThemeBadge');
            if (lbl) lbl.innerText = esOscuro ? 'Modo Claro' : 'Modo Oscuro';
            if (bdg) bdg.innerText = esOscuro ? 'Dark' : 'Light';
        };

        sincronizarTemaUI(localStorage.getItem('modoOscuro') === 'activado');
        if (switchModo) switchModo.addEventListener('change', (e) => sincronizarTemaUI(e.target.checked));
        if (quickThemeBtn) {
            quickThemeBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                sincronizarTemaUI(document.documentElement.getAttribute('data-bs-theme') !== 'dark');
            });
        }

        // 3. Color de acento (Dropdown + Picker)
        const accentSelect = document.getElementById('selectAccentColor');
        const accentPicker = document.getElementById('customAccentPicker');
        const savedAccent = localStorage.getItem('accentColor') || 'default';
        const savedCustomAccent = localStorage.getItem('accentCustomColor') || '#0d6efd';

        if (accentSelect) accentSelect.value = savedAccent;
        if (accentPicker) accentPicker.value = savedAccent === 'custom' ? savedCustomAccent : (ACCENT_PRESETS[savedAccent] || '#0d6efd');
        aplicarColorAcento(savedAccent, savedCustomAccent);

        if (accentSelect) {
            accentSelect.addEventListener('change', (e) => {
                const val = e.target.value;
                localStorage.setItem('accentColor', val);
                if (val !== 'custom' && accentPicker) accentPicker.value = ACCENT_PRESETS[val] || '#0d6efd';
                aplicarColorAcento(val, accentPicker ? accentPicker.value : savedCustomAccent);
            });
        }
        if (accentPicker) {
            accentPicker.addEventListener('input', (e) => {
                localStorage.setItem('accentCustomColor', e.target.value);
                localStorage.setItem('accentColor', 'custom');
                if (accentSelect) accentSelect.value = 'custom';
                aplicarColorAcento('custom', e.target.value);
            });
        }

        // 4. Contenedores, texturas, botones, navbar, sidebar link
        const savedCardStyle = localStorage.getItem('cardStyle') || 'shadow';
        aplicarEstiloContenedores(savedCardStyle);
        document.querySelectorAll('input[name="cardStyle"]').forEach(radio => {
            if (radio.value === savedCardStyle) radio.checked = true;
            radio.addEventListener('change', (e) => { localStorage.setItem('cardStyle', e.target.value); aplicarEstiloContenedores(e.target.value); });
        });

        const initSelectPref = (id, key, fn, defVal) => {
            const el = document.getElementById(id);
            const val = localStorage.getItem(key) || defVal;
            if (el) {
                el.value = val;
                el.addEventListener('change', (e) => { localStorage.setItem(key, e.target.value); fn(e.target.value); });
            }
            fn(val);
        };
        initSelectPref('selectBgPattern', 'bgPattern', aplicarBgPattern, 'solid');
        initSelectPref('selectBtnStyle', 'btnStyle', aplicarBtnStyle, 'default');
        initSelectPref('selectNavbarStyle', 'navbarStyle', aplicarNavbarStyle, 'solid');
        initSelectPref('selectSidebarLinkStyle', 'sidebarLinkStyle', aplicarSidebarLinkStyle, 'pill');

        // 5. Redondeado y accesibilidad
        const savedRadius = localStorage.getItem('borderRadiusLevel') || '2';
        const rangeRadius = document.getElementById('rangeBorderRadius');
        if (rangeRadius) {
            rangeRadius.value = savedRadius;
            rangeRadius.addEventListener('input', (e) => { localStorage.setItem('borderRadiusLevel', e.target.value); aplicarRedondeado(e.target.value); });
        }
        aplicarRedondeado(savedRadius);

        const swMotion = document.getElementById('switchReduceMotion');
        const isReduce = localStorage.getItem('reduceMotion') === 'true';
        document.body.classList.toggle('reduce-motion', isReduce);
        if (swMotion) {
            swMotion.checked = isReduce;
            swMotion.addEventListener('change', (e) => { localStorage.setItem('reduceMotion', e.target.checked); document.body.classList.toggle('reduce-motion', e.target.checked); });
        }

        const swContrast = document.getElementById('switchHighContrast');
        const isContrast = localStorage.getItem('highContrast') === 'true';
        document.body.classList.toggle('high-contrast', isContrast);
        if (swContrast) {
            swContrast.checked = isContrast;
            swContrast.addEventListener('change', (e) => { localStorage.setItem('highContrast', e.target.checked); document.body.classList.toggle('high-contrast', e.target.checked); });
        }

        // 6. Sidebar color, tablas, fuente, wallpaper + dimmer
        const colorGuardado = localStorage.getItem('sidebarColor') || 'default';
        const colorCustom = localStorage.getItem('sidebarCustomColor') || '#1e3c72';
        const colorMenu = document.getElementById('selectMenuColor');
        const colorPicker = document.getElementById('customColorPicker');
        if (colorMenu) colorMenu.value = colorGuardado;
        if (colorPicker) colorPicker.value = colorCustom;
        aplicarColorSidebar(colorGuardado, colorCustom);

        const tableDensity = localStorage.getItem('tableDensity') || '2';
        const rangeTable = document.getElementById('rangeTableDensity');
        if (rangeTable) rangeTable.value = tableDensity;
        aplicarDensidadTabla(tableDensity);

        const fontSize = localStorage.getItem('fontSize') || '2';
        const rangeFont = document.getElementById('rangeFontSize');
        if (rangeFont) rangeFont.value = fontSize;
        aplicarFuenteGlobal(fontSize);

        const fontSaved = localStorage.getItem('fontFamily') || 'default';
        const fontSelect = document.getElementById('selectFontFamily');
        if (fontSelect) fontSelect.value = fontSaved;
        aplicarTipografia(fontSaved);

        const dimSaved = localStorage.getItem('wallpaperDim') || '35';
        const rangeDim = document.getElementById('rangeWallpaperDim');
        const lblDim = document.getElementById('lblWallpaperDim');
        if (rangeDim) rangeDim.value = dimSaved;
        if (lblDim) lblDim.innerText = dimSaved + '%';
        if (rangeDim) {
            rangeDim.addEventListener('input', (e) => {
                localStorage.setItem('wallpaperDim', e.target.value);
                if (lblDim) lblDim.innerText = e.target.value + '%';
                const bgActual = localStorage.getItem('customWallpaper');
                if (bgActual) aplicarFondo(bgActual);
            });
        }

        const bgSaved = localStorage.getItem('customWallpaper');
        if (bgSaved && bgSaved.trim() !== '') aplicarFondo(bgSaved);

        if (colorMenu) colorMenu.addEventListener('change', (e) => { localStorage.setItem('sidebarColor', e.target.value); aplicarColorSidebar(e.target.value, colorPicker ? colorPicker.value : null); });
        if (colorPicker) colorPicker.addEventListener('input', (e) => {
            localStorage.setItem('sidebarCustomColor', e.target.value);
            localStorage.setItem('sidebarColor', 'custom');
            if (colorMenu) colorMenu.value = 'custom';
            aplicarColorSidebar('custom', e.target.value);
        });
        if (rangeTable) rangeTable.addEventListener('input', (e) => { localStorage.setItem('tableDensity', e.target.value); aplicarDensidadTabla(e.target.value); });
        if (rangeFont) rangeFont.addEventListener('input', (e) => { localStorage.setItem('fontSize', e.target.value); aplicarFuenteGlobal(e.target.value); });
        if (fontSelect) fontSelect.addEventListener('change', (e) => { localStorage.setItem('fontFamily', e.target.value); aplicarTipografia(e.target.value); });

        const bgInput = document.getElementById('bgImageInput');
        if (bgInput) {
            bgInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        try { localStorage.setItem('customWallpaper', e.target.result); aplicarFondo(e.target.result); }
                        catch (err) { alert("Imagen muy pesada para memoria local. Use una más ligera o una URL."); }
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
        const bgUrlInput = document.getElementById('bgUrlInput');
        if (bgUrlInput) {
            bgUrlInput.addEventListener('input', (e) => {
                const val = e.target.value.trim();
                if (val) { localStorage.setItem('customWallpaper', val); aplicarFondo(val); }
            });
        }

        // Liberar theme-booting después del primer pintado estable (elimina parpadeos al cambiar de página)
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                document.documentElement.classList.remove('theme-booting');
            });
        });

        // 7. Lanzar bienvenida o continuar Tour Maestro filtrado por permisos RBAC
        if (localStorage.getItem('tour_activo') === 'true') {
            setTimeout(() => {
                if (pasosTutorial.length === 0) { finalizarTutorial(); return; }
                pasoActual = Math.min(parseInt(localStorage.getItem('tour_paso') || '0', 10), pasosTutorial.length - 1);
                document.getElementById('tour-card')?.classList.remove('d-none');
                mostrarPasoTutorial();
            }, 380);
        } else if (!localStorage.getItem('tutorial_realizado') && pasosTutorial.length > 0) {
            setTimeout(() => {
                let modalDom = document.getElementById('modalBienvenidaTutorial');
                if (modalDom && typeof bootstrap !== 'undefined') new bootstrap.Modal(modalDom).show();
            }, 800);
        }
    });

    function aplicarEstiloContenedores(estilo) {
        document.body.classList.remove('cards-shadow', 'cards-flat', 'cards-glass');
        if (estilo === 'flat') document.body.classList.add('cards-flat');
        else if (estilo === 'glass') document.body.classList.add('cards-glass');
        else document.body.classList.add('cards-shadow');
    }

    function aplicarColorAcento(clave, customHex = '#0d6efd') {
        if (clave === 'default') {
            document.body.classList.remove('custom-accent');
            document.documentElement.style.removeProperty('--accent-color');
            document.documentElement.style.removeProperty('--accent-rgb');
            document.documentElement.style.removeProperty('--accent-hover');
            return;
        }
        const hex = (clave === 'custom') ? customHex : (ACCENT_PRESETS[clave] || '#0d6efd');
        const { rgb } = hexToRgbTuple(hex);
        const hoverHex = darkenHex(hex, 0.84);
        document.body.classList.add('custom-accent');
        document.documentElement.style.setProperty('--accent-color', hex);
        document.documentElement.style.setProperty('--accent-rgb', rgb);
        document.documentElement.style.setProperty('--accent-hover', hoverHex);
    }

    function aplicarBgPattern(pat) {
        document.body.classList.remove('bg-pattern-gradient', 'bg-pattern-dots', 'bg-pattern-grid');
        if (['gradient', 'dots', 'grid'].includes(pat)) document.body.classList.add('bg-pattern-' + pat);
    }

    function aplicarBtnStyle(st) {
        document.body.classList.remove('btn-style-pill', 'btn-style-square');
        if (st === 'pill' || st === 'square') document.body.classList.add('btn-style-' + st);
    }

    function aplicarNavbarStyle(st) {
        document.body.classList.remove('navbar-style-accent', 'navbar-style-glass');
        if (st === 'accent' || st === 'glass') document.body.classList.add('navbar-style-' + st);
    }

    function aplicarSidebarLinkStyle(st) {
        document.body.classList.remove('sidebar-style-block', 'sidebar-style-minimal');
        if (st === 'block' || st === 'minimal') document.body.classList.add('sidebar-style-' + st);
    }

    function aplicarRedondeado(nivel) {
        let radio = '1rem';
        if (nivel === '1') radio = '0.3rem';
        else if (nivel === '3') radio = '1.65rem';
        document.documentElement.style.setProperty('--radio', radio);
    }

    function aplicarFondo(urlBase64) {
        if (urlBase64 && urlBase64.trim() !== '') {
            const dim = (parseInt(localStorage.getItem('wallpaperDim') || '35', 10) / 100).toFixed(2);
            document.body.style.backgroundImage = `linear-gradient(rgba(0, 0, 0, ${dim}), rgba(0, 0, 0, ${dim})), url('${urlBase64}')`;
            document.body.classList.add('has-wallpaper');
        } else {
            document.body.style.removeProperty('background-image');
            document.body.classList.remove('has-wallpaper');
        }
    }

    function aplicarTemaPreset(nombre) {
        const presets = {
            clasico:   { modo: 'desactivado', menu: 'default', acento: 'default', card: 'shadow', radio: '2', pat: 'solid',    btn: 'default', nav: 'solid',  link: 'pill' },
            noche:     { modo: 'activado',    menu: 'dark',    acento: 'indigo',  card: 'glass',  radio: '2', pat: 'gradient', btn: 'pill',    nav: 'glass',  link: 'block' },
            esmeralda: { modo: 'activado',    menu: 'success', acento: 'emerald', card: 'shadow', radio: '3', pat: 'dots',     btn: 'pill',    nav: 'accent', link: 'block' },
            papel:     { modo: 'desactivado', menu: 'dark',    acento: 'default', card: 'flat',   radio: '1', pat: 'grid',     btn: 'square',  nav: 'solid',  link: 'minimal' },
            carmesi:   { modo: 'desactivado', menu: 'danger',  acento: 'crimson', card: 'shadow', radio: '2', pat: 'gradient', btn: 'pill',    nav: 'accent', link: 'pill' }
        };
        const p = presets[nombre];
        if (!p) return;
        localStorage.setItem('modoOscuro', p.modo);
        localStorage.setItem('sidebarColor', p.menu);
        localStorage.setItem('accentColor', p.acento);
        localStorage.setItem('cardStyle', p.card);
        localStorage.setItem('borderRadiusLevel', p.radio);
        localStorage.setItem('bgPattern', p.pat);
        localStorage.setItem('btnStyle', p.btn);
        localStorage.setItem('navbarStyle', p.nav);
        localStorage.setItem('sidebarLinkStyle', p.link);
        window.location.reload();
    }

    function restablecerApariencia() {
        if (!confirm('¿Restablecer todas las opciones visuales a sus valores originales?')) return;
        ['modoOscuro', 'sidebarColor', 'sidebarCustomColor', 'tableDensity', 'fontSize', 'fontFamily', 'customWallpaper', 'wallpaperDim', 'cardStyle', 'accentColor', 'accentCustomColor', 'borderRadiusLevel', 'bgPattern', 'btnStyle', 'navbarStyle', 'sidebarLinkStyle', 'reduceMotion', 'highContrast'].forEach(k => localStorage.removeItem(k));
        window.location.reload();
    }

    window.quitarFondoCompleto = function() {
        localStorage.removeItem('customWallpaper');
        document.body.style.removeProperty('background-image');
        document.body.classList.remove('has-wallpaper');
        const bgUrlInput = document.getElementById('bgUrlInput');
        const bgInput = document.getElementById('bgImageInput');
        if (bgUrlInput) bgUrlInput.value = '';
        if (bgInput) bgInput.value = '';
        const bdg = document.getElementById('badgeWallpaperActivo');
        if (bdg) bdg.classList.add('d-none');
    };

    function aplicarColorSidebar(tema, customColor = null) {
        let el = document.getElementById('sidebar-wrapper');
        let val = '';
        if (tema === 'dark') val = 'linear-gradient(180deg, #212529 0%, #000000 100%)';
        else if (tema === 'success') val = 'linear-gradient(180deg, #198754 0%, #146c43 100%)';
        else if (tema === 'danger') val = 'linear-gradient(180deg, #dc3545 0%, #b02a37 100%)';
        else if (tema === 'custom' && customColor) val = customColor;

        if (val) document.documentElement.style.setProperty('--color-sidebar', val);
        else document.documentElement.style.removeProperty('--color-sidebar');

        if (el) el.style.background = '';
    }

    function aplicarTipografia(fuente) {
        if (fuente === 'default' || fuente === '') document.body.style.fontFamily = 'var(--fuente-sistema)';
        else document.body.style.fontFamily = fuente;
    }

    function aplicarFuenteGlobal(valor) {
        if (valor === '1') document.body.style.fontSize = '0.85rem';
        else if (valor === '3') document.body.style.fontSize = '1.1rem';
        else document.body.style.fontSize = '1rem';
    }

    // ========================================================
    // TOUR MAESTRO INTERACTIVO (FILTRADO POR PERMISOS RBAC)
    // ========================================================
    const TOUR_PERMS = <?= json_encode($tourPerms) ?>;
    let pasoActual = 0;

    const pasosTutorialCatalogo = [
        {
            reqPerm: 'dashboard',
            loc: 'Dashboard',
            pagina: 'dashboard.php',
            url: 'dashboard.php',
            titulo: 'Panel Ejecutivo RRHH',
            desc: 'Aquí ves el resumen en tiempo real: personal activo, asistencia de hoy, archivo digital, gráfico circular SVG, cumpleaños del mes, eventos y auditoría reciente.',
            selector: '.row.g-3.mb-4',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'dashboard',
            loc: 'Navbar · Búsqueda',
            pagina: 'dashboard.php',
            url: 'dashboard.php',
            titulo: 'Búsqueda Avanzada Global (Ctrl+K)',
            desc: 'Desde cualquier página puedes buscar cédulas, nombres, archivos, horarios o eventos autorizados para tu rol. Usa el selector de tabla para desplegar filtros específicos.',
            selector: '#modalBusquedaAvanzada .modal-content',
            accion: 'abrir_buscador'
        },
        {
            reqPerm: 'personal1',
            loc: 'Personal',
            pagina: 'personal.php',
            query: 'tipo=1',
            url: 'personal.php?tipo=1',
            titulo: 'Directorio de Personal y Traslados',
            desc: 'Haz clic en las columnas para ordenar o arrástralas para reordenar. Marca casillas a la izquierda para trasladar empleados entre Docente, Administrativo u Obrero de forma masiva.',
            selector: '#tablaPersonal',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'personal1_edit',
            loc: 'Personal · Modal',
            pagina: 'personal.php',
            query: 'tipo=1',
            url: 'personal.php?tipo=1',
            titulo: 'Carga Múltiple de Archivos (Panel Amarillo)',
            desc: 'En este modal puedes arrastrar varios archivos a la vez y elegir obligatoriamente qué tipo es cada uno (CED, FOT, TIT, MED, SOP, MEM). Todo lo subido se cifra en el Archivo Digital.',
            selector: '#panelSubirDocs',
            accion: 'abrir_modal_personal'
        },
        {
            reqPerm: 'personal1_edit',
            loc: 'Personal · Ficha MPPE',
            pagina: 'personal.php',
            query: 'tipo=1',
            url: 'personal.php?tipo=1',
            titulo: 'Vincular Existentes y Ficha MPPE',
            desc: 'El panel azul permite vincular los 5 archivos más recientes o buscar en el repositorio, y el botón inferior despliega los datos ministeriales, salud, tallas y nómina.',
            selector: '#panelVincularDocs',
            accion: 'expandir_personal_vincular_mppe'
        },
        {
            reqPerm: 'organigrama',
            loc: 'Organigrama',
            pagina: 'organigrama.php',
            url: 'organigrama.php',
            titulo: 'Organigrama Jerárquico Interactivo',
            desc: 'Arrastra tarjetas para reasignar jefes, usa la rueda para zoom y haz clic en cualquier empleado para ver detalles o cambiar supervisor. Si hay cambios sin guardar, el botón superior parpadeará en rojo.',
            selector: '#tree-container',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'org_crear',
            loc: 'Organigrama · Modal',
            pagina: 'organigrama.php',
            url: 'organigrama.php',
            titulo: 'Añadir Trabajadores al Árbol',
            desc: 'Desde aquí incorporas empleados activos al organigrama eligiendo quién es su supervisor directo (o dejándolo como nodo raíz).',
            selector: '#modalAddNode .modal-content',
            accion: 'abrir_modal_org_agregar'
        },
        {
            reqPerm: 'org_exportar',
            loc: 'Organigrama · Exportar',
            pagina: 'organigrama.php',
            url: 'organigrama.php',
            titulo: 'Vista Monocromática y Exportación Offline',
            desc: 'Activa Blanco y Negro, oculta fotos, cambia la distribución (Mixto, Vertical u Horizontal) y descarga en PNG, PDF o JPG sin usar internet.',
            selector: '#modalExportacion .modal-content',
            accion: 'abrir_modal_org_exportar'
        },
        {
            reqPerm: 'calendario',
            loc: 'Calendario Laboral',
            pagina: 'calendario.php',
            url: 'calendario.php',
            titulo: 'Horario Dinámico Semanal',
            desc: 'Visualiza los turnos por día y franja horaria en bloques de color. Haz clic en cualquier bloque para gestionar al personal asignado en ese horario.',
            selector: '.schedule-grid',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'cal_crear',
            loc: 'Calendario · Modal',
            pagina: 'calendario.php',
            url: 'calendario.php',
            titulo: 'Modal de Asignación de Turno',
            desc: 'Asigna trabajador, día de la semana, hora de entrada/salida, actividad y color identificador del bloque.',
            selector: '#modalTurno .modal-content',
            accion: 'abrir_modal:#modalTurno'
        },
        {
            reqPerm: 'asistencias',
            loc: 'Asistencias',
            pagina: 'asistencias.php',
            url: 'asistencias.php',
            titulo: 'Control de Asistencias y Cierre Diario',
            desc: 'Consulta y registra asistencias del día. La barra rápida marca Entrada (Presente) la 1.ª vez y Salida la 2.ª vez; al terminar la jornada en los días configurados, las inasistencias se cierran automáticamente.',
            selector: 'input[name="cedula_rapida"]',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'asist_crear',
            loc: 'Asistencias · Modal',
            pagina: 'asistencias.php',
            url: 'asistencias.php',
            titulo: 'Reporte Manual Antiduplicados',
            desc: 'Si reportas una novedad manual para alguien que ya tenía asistencia ese día, el modal te avisa y actualiza el registro existente automáticamente.',
            selector: '#modalRegistro .modal-content',
            accion: 'abrir_modal:#modalRegistro'
        },
        {
            reqPerm: 'cronograma',
            loc: 'Cronograma',
            pagina: 'cronograma.php',
            url: 'cronograma.php',
            titulo: 'Cronograma y Agenda Diaria',
            desc: 'Navega por la tira de 7 días para consultar consejos docentes, reuniones y jornadas programadas en la institución.',
            selector: '.day-card',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'cron_crear',
            loc: 'Cronograma · Modal',
            pagina: 'cronograma.php',
            url: 'cronograma.php',
            titulo: 'Crear Actividad con Roles Individuales',
            desc: 'Define título, rango horario, notas, convoca trabajadores y asigna un rol individual (o crea un Rol Rápido) para cada participante.',
            selector: '#modalRegistro .modal-content',
            accion: 'abrir_modal:#modalRegistro'
        },
        {
            reqPerm: 'documentos',
            loc: 'Archivo Digital',
            pagina: 'documentos.php',
            url: 'documentos.php',
            titulo: 'Repositorio Cifrado (AES-256-GCM + SHA-256)',
            desc: 'Almacena documentos cifrados e independientes o vinculados a múltiples personas/eventos. Verifica automáticamente su integridad (Verificado) y permite previsualizar imágenes y PDFs.',
            selector: '#tablaDocumentos',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'docs_crear',
            loc: 'Archivo · Subir',
            pagina: 'documentos.php',
            url: 'documentos.php',
            titulo: 'Subir y Vincular con Buscador de Personal',
            desc: 'Elige si el documento es Institucional o vincúlalo a un trabajador usando nuestro buscador inteligente por cédula, nombre o cargo.',
            selector: '#modalSubirDoc .modal-content',
            accion: 'abrir_modal:#modalSubirDoc'
        },
        {
            reqPerm: 'historial',
            loc: 'Auditoría',
            pagina: 'historial.php',
            url: 'historial.php',
            titulo: 'Auditoría y Trazabilidad',
            desc: 'Bitácora inmutable de las últimas 50 operaciones del sistema: creaciones, ediciones, eliminaciones, logins y exportaciones con fecha y usuario responsable.',
            selector: '.timeline',
            accion: 'cerrar_modales'
        },
        {
            reqPerm: 'configuracion',
            loc: 'Config · Apariencia',
            pagina: 'configuracion.php',
            url: 'configuracion.php',
            titulo: 'Pestaña Apariencia y Temas',
            desc: 'Despliega Temas Rápidos o Wallpaper arriba, y personaliza el tema Sol/Luna, color del menú, color de acento global, contenedores (3D/2D/Cristal), texturas y accesibilidad.',
            selector: '#apariencia',
            accion: 'abrir_tab:#apariencia'
        },
        {
            reqPerm: 'cfg_crear',
            loc: 'Config · Cargos',
            pagina: 'configuracion.php',
            url: 'configuracion.php',
            titulo: 'Pestaña Cargos y Modal Nuevo Cargo',
            desc: 'Administra el catálogo de cátedras y cargos por categoría. El modal te permite crear nuevas áreas con su descripción institucional.',
            selector: '#modalCrearCargo .modal-content',
            accion: 'abrir_tab_y_modal:#cargos|#modalCrearCargo'
        },
        {
            reqPerm: 'cfg_exportar',
            loc: 'Config · Exportar',
            pagina: 'configuracion.php',
            url: 'configuracion.php',
            titulo: 'Pestaña Exportación Multi-Formato',
            desc: 'Filtra por tipo de personal y descarga nóminas oficiales en Excel (.XLS), PDF Imprimible, Word (.DOC), Imagen (.JPG), CSV y respaldo JSON completo.',
            selector: '#exportar',
            accion: 'abrir_tab:#exportar'
        },
        {
            reqPerm: 'cfg_importar',
            loc: 'Config · Importar',
            pagina: 'configuracion.php',
            url: 'configuracion.php',
            titulo: 'Pestaña Importar y Restauración JSON',
            desc: 'Realiza cargas masivas de nómina desde CSV, digitaliza archivos en clave o restaura toda la base de datos de personal desde un archivo JSON.',
            selector: '#importar',
            accion: 'abrir_tab:#importar'
        },
        {
            reqPerm: 'configuracion',
            loc: 'Config · Atajos',
            pagina: 'configuracion.php',
            url: 'configuracion.php',
            titulo: 'Pestaña Atajos de Teclado',
            desc: 'Graba tus propias combinaciones de teclas rápidas para navegar por todo el sistema o abrir modales al instante.',
            selector: '#atajos',
            accion: 'abrir_tab:#atajos'
        },
        {
            reqPerm: 'configuracion',
            loc: 'Config · Manual',
            pagina: 'configuracion.php',
            url: 'configuracion.php',
            titulo: 'Pestaña Tutorial y Manual Completo',
            desc: 'Aquí concluye el tour. Siempre podrás consultar este manual de 12 capítulos, imprimirlo en PDF para documentación o volver a lanzar este recorrido guiado.',
            selector: '#tutorial',
            accion: 'abrir_tab:#tutorial'
        }
    ];

    const pasosTutorial = pasosTutorialCatalogo.filter(p => !p.reqPerm || !!TOUR_PERMS[p.reqPerm]);

    function estaEnPaginaPaso(paso) {
        const rutaOk = window.location.pathname.endsWith('/' + paso.pagina);
        if (!rutaOk) return false;
        if (paso.query && !window.location.search.includes(paso.query)) return false;
        return true;
    }

    function cerrarModalesTour() {
        document.querySelectorAll('.modal.show').forEach(m => {
            if (typeof bootstrap !== 'undefined') bootstrap.Modal.getInstance(m)?.hide();
        });
    }

    function abrirModalTourSeguro(selectorModal) {
        cerrarModalesTour();
        const el = document.querySelector(selectorModal);
        if (el && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(el, { focus: false }).show();
        }
    }

    function activarTabTourSeguro(selectorTab) {
        const btn = document.querySelector(`button[data-bs-target="${selectorTab}"]`);
        if (btn && typeof bootstrap !== 'undefined') {
            bootstrap.Tab.getOrCreateInstance(btn).show();
        }
    }

    function ejecutarAccionPasoTour(accion) {
        if (!accion) return;
        if (accion === 'cerrar_modales') {
            cerrarModalesTour();
        } else if (accion === 'abrir_buscador') {
            cerrarModalesTour();
            if (typeof abrirModalBusquedaAvanzada === 'function') abrirModalBusquedaAvanzada();
        } else if (accion === 'abrir_modal_personal') {
            if (typeof limpiarFormulario === 'function') limpiarFormulario();
            abrirModalTourSeguro('#modalRegistro');
        } else if (accion === 'expandir_personal_vincular_mppe') {
            const modalReg = document.getElementById('modalRegistro');
            if (modalReg && !modalReg.classList.contains('show') && typeof bootstrap !== 'undefined') {
                new bootstrap.Modal(modalReg, { focus: false }).show();
            }
            if (typeof alternarPanelDoc === 'function') alternarPanelDoc('panelVincularDocs', false);
            const colMppe = document.getElementById('datosMiscelaneos');
            if (colMppe && typeof bootstrap !== 'undefined') {
                bootstrap.Collapse.getOrCreateInstance(colMppe, { toggle: false }).show();
            }
        } else if (accion === 'abrir_modal_org_agregar') {
            cerrarModalesTour();
            if (typeof abrirModalAgregar === 'function') abrirModalAgregar();
        } else if (accion === 'abrir_modal_org_exportar') {
            cerrarModalesTour();
            if (typeof abrirModalExportacion === 'function') abrirModalExportacion();
        } else if (accion.startsWith('abrir_modal:')) {
            abrirModalTourSeguro(accion.split(':')[1]);
        } else if (accion.startsWith('abrir_tab:')) {
            cerrarModalesTour();
            activarTabTourSeguro(accion.split(':')[1]);
        } else if (accion.startsWith('abrir_tab_y_modal:')) {
            const [tabSel, modalSel] = accion.split(':')[1].split('|');
            activarTabTourSeguro(tabSel);
            setTimeout(() => abrirModalTourSeguro(modalSel), 200);
        }
    }

    function iniciarRecorridoGuiado() {
        bootstrap.Modal.getInstance(document.getElementById('modalBienvenidaTutorial'))?.hide();
        if (pasosTutorial.length === 0) return;
        pasoActual = 0;
        localStorage.setItem('tour_activo', 'true');
        localStorage.setItem('tour_paso', '0');
        if (!estaEnPaginaPaso(pasosTutorial[0])) {
            window.location.href = pasosTutorial[0].url;
            return;
        }
        document.getElementById('tour-card').classList.remove('d-none');
        mostrarPasoTutorial();
    }

    window.iniciarTutorialManual = function() {
        iniciarRecorridoGuiado();
    };

    function omitirTutorial() {
        bootstrap.Modal.getInstance(document.getElementById('modalBienvenidaTutorial'))?.hide();
        localStorage.setItem('tutorial_realizado', 'true');
        localStorage.removeItem('tour_activo');
        localStorage.removeItem('tour_paso');
    }

    function finalizarTutorial() {
        cerrarModalesTour();
        quitarResaltados();
        document.getElementById('tour-card')?.classList.add('d-none');
        localStorage.removeItem('tour_activo');
        localStorage.removeItem('tour_paso');
        localStorage.setItem('tutorial_realizado', 'true');
    }

    function moverPasoTutorial(direccion) {
        const siguiente = pasoActual + direccion;
        if (siguiente < 0) return;
        if (siguiente >= pasosTutorial.length) {
            finalizarTutorial();
            return;
        }
        pasoActual = siguiente;
        localStorage.setItem('tour_activo', 'true');
        localStorage.setItem('tour_paso', String(pasoActual));

        const paso = pasosTutorial[pasoActual];
        if (!estaEnPaginaPaso(paso)) {
            window.location.href = paso.url;
            return;
        }
        mostrarPasoTutorial();
    }

    function mostrarPasoTutorial() {
        quitarResaltados();
        if (pasoActual < 0 || pasoActual >= pasosTutorial.length) pasoActual = 0;
        const paso = pasosTutorial[pasoActual];

        ejecutarAccionPasoTour(paso.accion);

        const total = pasosTutorial.length;
        const porcentaje = Math.round(((pasoActual + 1) / total) * 100);
        document.getElementById('tour-progress').style.width = porcentaje + '%';
        document.getElementById('tour-step-badge').innerText = `Paso ${pasoActual + 1} de ${total}`;
        document.getElementById('tour-location-badge').innerText = paso.loc;
        document.getElementById('tour-title').innerText = paso.titulo;
        document.getElementById('tour-desc').innerText = paso.desc;
        document.getElementById('tour-prev-btn').disabled = (pasoActual === 0);
        document.getElementById('tour-next-btn').innerHTML = (pasoActual === total - 1)
            ? 'Finalizar <i class="bi bi-check-lg ms-1"></i>'
            : 'Siguiente<i class="bi bi-arrow-right ms-1"></i>';

        setTimeout(() => {
            if (paso.selector) {
                const el = document.querySelector(paso.selector);
                if (el) {
                    el.dataset.tourHighlight = '1';
                    el.style.outline = "4px solid #ffca28";
                    el.style.boxShadow = "0 0 22px rgba(255, 202, 40, 0.85)";
                    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        }, 280);
    }

    function quitarResaltados() {
        document.querySelectorAll('[data-tour-highlight="1"]').forEach(el => {
            el.style.outline = '';
            el.style.boxShadow = '';
            delete el.dataset.tourHighlight;
        });
    }

    // ========================================================
    // MOTOR GLOBAL DE ATAJOS DE TECLADO CONFIGURABLES
    // ========================================================
    const CATALOGO_ATAJOS = [
        { id: 'busqueda_avanzada', nombre: 'Búsqueda Avanzada', desc: 'Abre el buscador global del sistema', def: 'Ctrl+K' },
        { id: 'abrir_modal_nuevo', nombre: 'Nuevo Registro / Subida', desc: 'Abre el modal de creación de la página actual', def: 'Alt+N' },
        { id: 'toggle_tema',       nombre: 'Cambiar Tema Claro/Oscuro', desc: 'Alterna la apariencia visual al instante', def: 'Alt+T' },
        { id: 'toggle_sidebar',    nombre: 'Contraer/Expandir Menú', desc: 'Alterna el sidebar compacto en escritorio', def: 'Alt+M' },
        { id: 'ir_dashboard',      nombre: 'Ir a Dashboard', desc: 'Panel ejecutivo principal', def: 'Alt+1' },
        { id: 'ir_docentes',       nombre: 'Ir a Personal Docente', desc: 'Directorio de docentes', def: 'Alt+2' },
        { id: 'ir_admins',         nombre: 'Ir a Personal Administrativo', desc: 'Directorio administrativo', def: 'Alt+3' },
        { id: 'ir_obreros',        nombre: 'Ir a Personal Obrero', desc: 'Directorio obrero', def: 'Alt+4' },
        { id: 'ir_organigrama',    nombre: 'Ir al Organigrama', desc: 'Árbol jerárquico institucional', def: 'Alt+O' },
        { id: 'ir_calendario',     nombre: 'Ir a Calendario Laboral', desc: 'Turnos y horarios semanales', def: 'Alt+H' },
        { id: 'ir_asistencias',    nombre: 'Ir a Control de Asistencias', desc: 'Registro rápido y novedades', def: 'Alt+A' },
        { id: 'ir_cronograma',     nombre: 'Ir a Cronograma', desc: 'Agenda diaria de eventos', def: 'Alt+C' },
        { id: 'ir_documentos',     nombre: 'Ir a Archivo Digital', desc: 'Repositorio documental', def: 'Alt+D' },
        { id: 'ir_configuracion',  nombre: 'Ir a Configuración', desc: 'Ajustes, catálogos y atajos', def: 'Alt+S' }
    ];

    const ATAJOS_RESERVADOS = ['Ctrl+C', 'Ctrl+V', 'Ctrl+X', 'Ctrl+A', 'Ctrl+Z', 'Ctrl+Y', 'Ctrl+R', 'Ctrl+W', 'Ctrl+T', 'Ctrl+N', 'Ctrl+P', 'Ctrl+F', 'F5', 'F11', 'F12'];

    function obtenerAtajosActivos() {
        let guardados = {};
        try { guardados = JSON.parse(localStorage.getItem('atajosPersonalizados') || '{}'); } catch (e) {}
        const mapa = {};
        CATALOGO_ATAJOS.forEach(item => { mapa[item.id] = guardados[item.id] !== undefined ? guardados[item.id] : item.def; });
        return mapa;
    }

    function normalizarCombinacion(e) {
        if (['Control', 'Shift', 'Alt', 'Meta', 'CapsLock', 'Tab', 'Escape'].includes(e.key)) return null;
        let parts = [];
        if (e.ctrlKey || e.metaKey) parts.push('Ctrl');
        if (e.altKey) parts.push('Alt');
        if (e.shiftKey) parts.push('Shift');

        let tecla = '';
        if (e.code && e.code.startsWith('Key')) tecla = e.code.slice(3);
        else if (e.code && e.code.startsWith('Digit')) tecla = e.code.slice(5);
        else if (e.code && e.code.startsWith('Numpad')) tecla = e.code.slice(6);
        else tecla = e.key.length === 1 ? e.key.toUpperCase() : e.key;

        const esFuncion = /^F([2-9]|10)$/.test(tecla);
        if (parts.length === 0 && !esFuncion) return null;
        if (parts.length === 1 && parts[0] === 'Shift' && !esFuncion) return null;

        parts.push(tecla);
        return parts.join('+');
    }

    document.addEventListener("DOMContentLoaded", () => {
        const atajos = obtenerAtajosActivos();
        const navInput = document.getElementById('navSearchInput');
        if (navInput && atajos.busqueda_avanzada) {
            navInput.placeholder = `Buscar cédula, nombre, archivo... (${atajos.busqueda_avanzada})`;
        }
        const swAtajos = document.getElementById('switchAtajosActivos');
        if (swAtajos) {
            swAtajos.checked = localStorage.getItem('atajosHabilitados') !== 'false';
            swAtajos.addEventListener('change', (e) => localStorage.setItem('atajosHabilitados', e.target.checked ? 'true' : 'false'));
        }
    });

    let grabandoAtajoId = null;
    document.addEventListener('keydown', (e) => {
        if (grabandoAtajoId) return;
        if (localStorage.getItem('atajosHabilitados') === 'false') return;
        const combo = normalizarCombinacion(e);
        if (!combo) return;

        const atajos = obtenerAtajosActivos();
        const accionId = Object.keys(atajos).find(k => atajos[k] === combo);
        if (!accionId) return;

        e.preventDefault();
        switch (accionId) {
            case 'busqueda_avanzada': if (typeof abrirModalBusquedaAvanzada === 'function') abrirModalBusquedaAvanzada(); break;
            case 'toggle_tema':       document.getElementById('quickThemeToggle')?.click(); break;
            case 'toggle_sidebar':    document.getElementById('menu-toggle')?.click(); break;
            case 'ir_dashboard':      window.location.href = 'dashboard.php'; break;
            case 'ir_docentes':       window.location.href = 'personal.php?tipo=1'; break;
            case 'ir_admins':         window.location.href = 'personal.php?tipo=2'; break;
            case 'ir_obreros':        window.location.href = 'personal.php?tipo=3'; break;
            case 'ir_organigrama':    window.location.href = 'organigrama.php'; break;
            case 'ir_calendario':     window.location.href = 'calendario.php'; break;
            case 'ir_asistencias':    window.location.href = 'asistencias.php'; break;
            case 'ir_cronograma':     window.location.href = 'cronograma.php'; break;
            case 'ir_documentos':     window.location.href = 'documentos.php'; break;
            case 'ir_configuracion':  window.location.href = 'configuracion.php'; break;
            case 'abrir_modal_nuevo':
                const btnNuevo = document.querySelector('button[data-bs-target="#modalRegistro"], button[onclick="abrirModalNuevoPersonal()"], button[data-bs-target="#modalSubirDoc"], button[data-bs-target="#modalTurno"], button[onclick="abrirModalAgregar()"]');
                if (btnNuevo) btnNuevo.click();
                break;
        }
    });

    function renderizarTablaAtajos() {
        const tbody = document.getElementById('tablaConfigAtajos');
        if (!tbody) return;
        const atajos = obtenerAtajosActivos();
        tbody.innerHTML = '';

        CATALOGO_ATAJOS.forEach(item => {
            const combo = atajos[item.id];
            const badgeHtml = combo
                ? combo.split('+').map(k => `<kbd class="bg-body-secondary text-body border">${k}</kbd>`).join(' + ')
                : '<span class="text-muted small">Sin asignar</span>';

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="fw-bold">${item.nombre}</td>
                <td class="small text-muted">${item.desc}</td>
                <td class="text-center" id="celda_atajo_${item.id}">${badgeHtml}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold me-1" id="btn_grabar_${item.id}" onclick="iniciarGrabacionAtajo('${item.id}')">
                        <i class="bi bi-record-circle me-1"></i>Cambiar
                    </button>
                    <button type="button" class="btn btn-sm btn-icon-theme rounded-circle" onclick="limpiarAtajo('${item.id}')" title="Desactivar atajo">
                        <i class="bi bi-x-lg text-danger"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    function iniciarGrabacionAtajo(accionId) {
        grabandoAtajoId = accionId;
        renderizarTablaAtajos();
        const btn = document.getElementById('btn_grabar_' + accionId);
        const celda = document.getElementById('celda_atajo_' + accionId);
        if (btn) {
            btn.classList.replace('btn-outline-primary', 'btn-warning');
            btn.innerHTML = '<span class="spinner-grow spinner-grow-sm me-1"></span>Presiona teclas...';
        }
        if (celda) celda.innerHTML = '<span class="badge bg-warning text-dark">Esperando combinación (Esc para cancelar)</span>';

        const capturador = (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (e.key === 'Escape') {
                grabandoAtajoId = null;
                document.removeEventListener('keydown', capturador, true);
                renderizarTablaAtajos();
                return;
            }
            const combo = normalizarCombinacion(e);
            if (!combo) return;
            if (ATAJOS_RESERVADOS.includes(combo)) {
                alert(`La combinación "${combo}" está reservada por el navegador/sistema. Usa otra (ej: Alt + Letra o Ctrl + Shift + Letra).`);
                return;
            }
            const atajos = obtenerAtajosActivos();
            const conflicto = Object.keys(atajos).find(k => k !== accionId && atajos[k] === combo);
            if (conflicto) {
                const itemConf = CATALOGO_ATAJOS.find(x => x.id === conflicto);
                if (!confirm(`"${combo}" ya está asignado a "${itemConf?.nombre}". ¿Deseas reasignarlo aquí?`)) return;
                atajos[conflicto] = '';
            }
            atajos[accionId] = combo;
            localStorage.setItem('atajosPersonalizados', JSON.stringify(atajos));
            grabandoAtajoId = null;
            document.removeEventListener('keydown', capturador, true);
            renderizarTablaAtajos();

            const navInput = document.getElementById('navSearchInput');
            if (accionId === 'busqueda_avanzada' && navInput) {
                navInput.placeholder = `Buscar cédula, nombre, archivo... (${combo})`;
            }
        };
        document.addEventListener('keydown', capturador, true);
    }

    function limpiarAtajo(accionId) {
        const atajos = obtenerAtajosActivos();
        atajos[accionId] = '';
        localStorage.setItem('atajosPersonalizados', JSON.stringify(atajos));
        renderizarTablaAtajos();
    }

    function restablecerAtajosDefault() {
        if (confirm('¿Restablecer todos los atajos de teclado a sus valores predeterminados?')) {
            localStorage.removeItem('atajosPersonalizados');
            localStorage.setItem('atajosHabilitados', 'true');
            const sw = document.getElementById('switchAtajosActivos');
            if (sw) sw.checked = true;
            renderizarTablaAtajos();
        }
    }
    </script>

    <!-- AVISO FLOTANTE DE BORRADOR GUARDADO -->
    <div id="qol-draft-toast" class="card shadow-lg border-0 border-start border-4 border-warning position-fixed d-none" style="bottom: 22px; right: 22px; z-index: 1085; max-width: 340px;">
        <div class="card-body p-3 d-flex align-items-center justify-content-between gap-2">
            <div class="overflow-hidden">
                <div class="small fw-bold text-warning-emphasis text-truncate" id="qolDraftTitulo">
                    <i class="bi bi-pencil-square me-1"></i> Borrador guardado
                </div>
                <small class="text-muted d-block text-truncate" id="qolDraftSub">Sin finalizar</small>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button" class="btn btn-warning btn-sm fw-bold rounded-pill px-3 text-dark" id="qolDraftBtnContinuar">
                    Continuar
                </button>
                <button type="button" class="btn btn-sm btn-icon-theme rounded-circle" id="qolDraftBtnDescartar" title="Descartar borrador" aria-label="Descartar borrador">
                    <i class="bi bi-x-lg text-danger"></i>
                </button>
            </div>
        </div>
    </div>

    <script>
    // =========================================================================
    // QoL: MEMORIA DE PESTAÑAS + BORRADORES AUTOMÁTICOS ENTRE SECCIONES
    // =========================================================================
    document.addEventListener("DOMContentLoaded", () => {

        const rutaActual = window.location.pathname + window.location.search;
        const tabStorageKey = 'qol_tab_activa::' + window.location.pathname;

        if (!window.location.hash && localStorage.getItem('tour_activo') !== 'true') {
            const tabGuardada = localStorage.getItem(tabStorageKey);
            if (tabGuardada) {
                const btnTab = document.querySelector(`[data-bs-toggle="pill"][data-bs-target="${tabGuardada}"], [data-bs-toggle="tab"][data-bs-target="${tabGuardada}"]`);
                if (btnTab && typeof bootstrap !== 'undefined') {
                    bootstrap.Tab.getOrCreateInstance(btnTab).show();
                }
            }
        }

        document.querySelectorAll('[data-bs-toggle="pill"], [data-bs-toggle="tab"]').forEach(btn => {
            btn.addEventListener('shown.bs.tab', (e) => {
                const target = e.target.getAttribute('data-bs-target');
                if (!target) return;
                if (target.startsWith('#man-sec-')) {
                    localStorage.setItem('qol_manual_capitulo', target);
                } else {
                    localStorage.setItem(tabStorageKey, target);
                }
            });
        });

        const capGuardado = localStorage.getItem('qol_manual_capitulo');
        if (capGuardado) {
            const btnCap = document.querySelector(`[data-bs-target="${capGuardado}"]`);
            if (btnCap && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance(btnCap).show();
            }
        }

        const DRAFT_KEY = 'qol_borrador_global_v1';
        const MODALES_EXCLUIDOS = ['modalBusquedaAvanzada', 'modalBienvenidaTutorial', 'modalPrevisualizar', 'modalElegirTipoPersonal', 'modalOpcionesNodo', 'modalVerDetalles', 'modalBulkMove', 'modalModoPortable', 'modalSolicitudPortable', 'modalHorarioJornada'];

        function leerBorradorGlobal() {
            try { return JSON.parse(localStorage.getItem(DRAFT_KEY) || 'null'); } catch (e) { return null; }
        }

        function guardarBorradorGlobal(obj) {
            localStorage.setItem(DRAFT_KEY, JSON.stringify(obj));
            actualizarToastBorrador();
        }

        function limpiarBorradorGlobal() {
            localStorage.removeItem(DRAFT_KEY);
            actualizarToastBorrador();
        }

        function extraerDatosFormulario(form) {
            const datos = {};
            form.querySelectorAll('input, select, textarea').forEach(el => {
                if (['file', 'password', 'submit', 'button', 'reset'].includes(el.type)) return;
                if (el.name === 'csrf_token') return;
                const key = el.name || (el.id ? '#id:' + el.id : '');
                if (!key) return;

                if (el.type === 'checkbox') {
                    if (!datos[key]) datos[key] = [];
                    if (el.checked) datos[key].push(el.value || 'on');
                } else if (el.type === 'radio') {
                    if (el.checked) datos[key] = el.value;
                } else if (el.tagName === 'SELECT' && el.multiple) {
                    datos[key] = Array.from(el.selectedOptions).map(o => o.value);
                } else {
                    datos[key] = el.value;
                }
            });
            return datos;
        }

        function aplicarDatosFormulario(form, datos) {
            if (!datos) return;

            const asignarValor = (el, val) => {
                if (el.type === 'checkbox') {
                    const arr = Array.isArray(val) ? val : [];
                    el.checked = arr.includes(el.value || 'on');
                } else if (el.type === 'radio') {
                    el.checked = (el.value === val);
                } else if (el.tagName === 'SELECT' && el.multiple) {
                    const arr = Array.isArray(val) ? val.map(String) : [];
                    Array.from(el.options).forEach(opt => opt.selected = arr.includes(String(opt.value)));
                } else {
                    el.value = val;
                }
            };

            form.querySelectorAll('input, select, textarea').forEach(el => {
                if (['file', 'password', 'submit', 'button', 'reset'].includes(el.type)) return;
                if (el.name === 'csrf_token') return;
                const key = el.name || (el.id ? '#id:' + el.id : '');
                if (!key || datos[key] === undefined) return;
                asignarValor(el, datos[key]);
                if (el.tagName === 'SELECT' && !el.name && typeof el.onchange === 'function') {
                    el.dispatchEvent(new Event('change'));
                }
            });

            setTimeout(() => {
                form.querySelectorAll('select').forEach(el => {
                    const key = el.name || (el.id ? '#id:' + el.id : '');
                    if (!key || datos[key] === undefined) return;
                    asignarValor(el, datos[key]);
                });
            }, 60);

            const colMppe = form.querySelector('#datosMiscelaneos');
            if (colMppe && typeof bootstrap !== 'undefined') {
                const tieneExtras = ['cargo_nominal', 'dependencia', 'direccion_habitacion', 'banco_nomina'].some(k => datos[k] && String(datos[k]).trim() !== '');
                if (tieneExtras) bootstrap.Collapse.getOrCreateInstance(colMppe, { toggle: false }).show();
            }
        }

        function mostrarBannerDentroModal(modalEl) {
            const body = modalEl.querySelector('.modal-body');
            if (!body) return;
            let banner = modalEl.querySelector('.qol-draft-modal-banner');
            if (!banner) {
                banner = document.createElement('div');
                banner.className = 'alert alert-warning bg-warning-subtle text-warning-emphasis border-0 py-2 px-3 small d-flex justify-content-between align-items-center mb-3 qol-draft-modal-banner';
                banner.innerHTML = `
                    <span><i class="bi bi-pencil-square me-1"></i> <strong>Borrador recuperado:</strong> Continuando donde lo dejaste.</span>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2 fw-bold qol-btn-limpiar-borrador">Descartar</button>
                `;
                body.prepend(banner);
                banner.querySelector('.qol-btn-limpiar-borrador').addEventListener('click', () => {
                    limpiarBorradorGlobal();
                    banner.remove();
                    modalEl.dataset.userEdited = '0';
                    const form = modalEl.querySelector('form') || modalEl.closest('form');
                    if (form) form.reset();
                    if (typeof window.limpiarFormulario === 'function') window.limpiarFormulario();
                });
            }
        }

        function actualizarToastBorrador() {
            const toast = document.getElementById('qol-draft-toast');
            if (!toast) return;
            if (localStorage.getItem('tour_activo') === 'true') {
                toast.classList.add('d-none');
                return;
            }
            const b = leerBorradorGlobal();
            if (!b || !b.url || !b.modalId) {
                toast.classList.add('d-none');
                return;
            }

            const modalMismo = document.getElementById(b.modalId);
            if (b.url === rutaActual && modalMismo && modalMismo.classList.contains('show')) {
                toast.classList.add('d-none');
                return;
            }

            document.getElementById('qolDraftTitulo').innerHTML = `<i class="bi bi-pencil-square me-1"></i> Borrador: ${b.titulo || 'Formulario'}`;
            document.getElementById('qolDraftSub').innerText = (b.url === rutaActual) ? 'En esta sección' : 'En otra sección · Haz clic para volver';
            toast.classList.remove('d-none');
        }

        document.getElementById('qolDraftBtnContinuar')?.addEventListener('click', () => {
            const b = leerBorradorGlobal();
            if (!b) return;
            if (b.url !== rutaActual) {
                const sep = b.url.includes('?') ? '&' : '?';
                window.location.href = b.url + sep + 'qol_restore=1';
            } else {
                const modalEl = document.getElementById(b.modalId);
                if (modalEl && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    const form = modalEl.querySelector('form') || modalEl.closest('form');
                    if (form) {
                        setTimeout(() => {
                            aplicarDatosFormulario(form, b.datos);
                            mostrarBannerDentroModal(modalEl);
                        }, 80);
                    }
                }
            }
        });

        document.getElementById('qolDraftBtnDescartar')?.addEventListener('click', () => {
            limpiarBorradorGlobal();
        });

        document.querySelectorAll('.modal').forEach(modalEl => {
            const modalId = modalEl.id;
            if (!modalId || MODALES_EXCLUIDOS.includes(modalId)) return;
            const form = modalEl.querySelector('form') || (modalEl.closest('form') ? modalEl.closest('form') : null);
            if (!form) return;

            const tituloModal = modalEl.querySelector('.modal-title')?.innerText?.trim() || 'Formulario';

            const guardarAhora = () => {
                if (modalEl.dataset.userEdited !== '1') return;
                guardarBorradorGlobal({
                    url: rutaActual,
                    modalId: modalId,
                    titulo: tituloModal,
                    datos: extraerDatosFormulario(form)
                });
            };

            form.addEventListener('input', (e) => {
                if (!modalEl.contains(e.target) && form !== modalEl.querySelector('form')) return;
                if (['file', 'password'].includes(e.target.type) || e.target.name === 'csrf_token') return;
                modalEl.dataset.userEdited = '1';
                guardarAhora();
            });
            form.addEventListener('change', (e) => {
                if (!modalEl.contains(e.target) && form !== modalEl.querySelector('form')) return;
                if (['file', 'password'].includes(e.target.type) || e.target.name === 'csrf_token') return;
                modalEl.dataset.userEdited = '1';
                guardarAhora();
            });

            modalEl.querySelectorAll('.btn-close, [data-bs-dismiss="modal"]').forEach(btnCerrar => {
                btnCerrar.addEventListener('click', () => {
                    const b = leerBorradorGlobal();
                    if (b && b.url === rutaActual && b.modalId === modalId) {
                        limpiarBorradorGlobal();
                    }
                    modalEl.dataset.userEdited = '0';
                    modalEl.querySelector('.qol-draft-modal-banner')?.remove();
                });
            });

            form.addEventListener('submit', () => {
                limpiarBorradorGlobal();
            });

            modalEl.addEventListener('shown.bs.modal', () => {
                actualizarToastBorrador();
                const b = leerBorradorGlobal();
                if (!b || b.url !== rutaActual || b.modalId !== modalId) return;

                const accionInput = form.querySelector('input[name="accion"]');
                const esAccionCrear = !accionInput || ['crear', 'subir_documento', 'crear_cargo', 'crear_usuario', 'crear_rol'].includes(accionInput.value);
                const bAccion = b.datos?.accion || '';

                if (esAccionCrear && (!bAccion || ['crear', 'subir_documento', 'crear_cargo', 'crear_usuario', 'crear_rol'].includes(bAccion))) {
                    setTimeout(() => {
                        aplicarDatosFormulario(form, b.datos);
                        mostrarBannerDentroModal(modalEl);
                    }, 70);
                }
            });

            modalEl.addEventListener('hidden.bs.modal', () => {
                setTimeout(actualizarToastBorrador, 100);
            });
        });

        const paramsQol = new URLSearchParams(window.location.search);
        if (paramsQol.get('qol_restore') === '1') {
            paramsQol.delete('qol_restore');
            const qsLimpio = paramsQol.toString();
            const nuevaUrl = window.location.pathname + (qsLimpio ? '?' + qsLimpio : '');
            window.history.replaceState(null, '', nuevaUrl);

            const b = leerBorradorGlobal();
            if (b && b.modalId) {
                const modalEl = document.getElementById(b.modalId);
                if (modalEl && typeof bootstrap !== 'undefined') {
                    setTimeout(() => {
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                        const form = modalEl.querySelector('form') || modalEl.closest('form');
                        if (form) {
                            setTimeout(() => {
                                aplicarDatosFormulario(form, b.datos);
                                mostrarBannerDentroModal(modalEl);
                            }, 90);
                        }
                    }, 200);
                }
            }
        }

        actualizarToastBorrador();
    });
    </script>
</body>
</html>
