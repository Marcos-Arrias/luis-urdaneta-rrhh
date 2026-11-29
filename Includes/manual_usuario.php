<?php
if (!function_exists('renderPlaceholderImagen')) {
    function renderPlaceholderImagen($rutaRelativa, $numFigura, $titulo, $descripcionCaptura) {
        $rutaFisica = '../' . $rutaRelativa;
        $existe = file_exists($rutaFisica);
        ?>
        <figure class="my-4 p-3 rounded-4 border bg-body-tertiary text-center manual-figure">
            <?php if ($existe): ?>
                <img src="../<?= htmlspecialchars($rutaRelativa) ?>" alt="<?= htmlspecialchars($titulo) ?>" class="img-fluid rounded-3 shadow-sm border" style="max-height: 460px;">
            <?php else: ?>
                <div class="manual-img-placeholder d-flex flex-column justify-content-center align-items-center p-4 p-md-5 rounded-3">
                    <div class="icon-circle bg-primary-subtle text-primary mb-3" style="width: 64px; height: 64px;">
                        <i class="bi bi-camera-fill fs-2"></i>
                    </div>
                    <h6 class="fw-bold mb-1">Espacio Reservado para Captura de Pantalla</h6>
                    <p class="small text-muted mb-2" style="max-width: 560px;"><?= htmlspecialchars($descripcionCaptura) ?></p>
                    <span class="badge bg-secondary-subtle text-body border px-3 py-2">
                        <i class="bi bi-folder2 me-1"></i> Guardar imagen en: <?= htmlspecialchars($rutaRelativa) ?>
                    </span>
                </div>
            <?php endif; ?>
            <figcaption class="figure-caption mt-2 fw-medium">
                <strong>Figura <?= htmlspecialchars((string)$numFigura) ?>:</strong> <?= htmlspecialchars($titulo) ?>
            </figcaption>
        </figure>
        <?php
    }
}
?>

<style>
.manual-img-placeholder { border: 2px dashed var(--bs-border-color); background-color: rgba(var(--bs-primary-rgb), 0.03); min-height: 210px; }
.manual-nav-btn { text-align: left; border-radius: 0.75rem !important; font-weight: 500; font-size: 0.86rem; padding: 0.55rem 0.85rem; transition: all 0.2s ease; }
.manual-nav-btn.active { font-weight: 700; box-shadow: 0 4px 12px rgba(var(--bs-primary-rgb), 0.25); }
.manual-callout { border-left: 4px solid var(--bs-primary); background-color: rgba(var(--bs-primary-rgb), 0.06); border-radius: 0.65rem; padding: 1rem 1.15rem; margin: 1rem 0; }
.manual-callout.callout-warn { border-left-color: var(--bs-warning); background-color: rgba(var(--bs-warning-rgb), 0.1); }
.manual-callout.callout-success { border-left-color: var(--bs-success); background-color: rgba(var(--bs-success-rgb), 0.08); }
.manual-callout.callout-danger { border-left-color: var(--bs-danger); background-color: rgba(var(--bs-danger-rgb), 0.08); }
.manual-callout.callout-info { border-left-color: var(--bs-info); background-color: rgba(var(--bs-info-rgb), 0.09); }
.manual-step-badge { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 50%; font-size: 0.75rem; font-weight: 800; margin-right: 6px; }
.manual-section h5 { margin-top: 1.5rem; margin-bottom: 0.75rem; font-weight: 700; color: var(--bs-primary); border-bottom: 1px dashed var(--bs-border-color); padding-bottom: 0.35rem; }
.manual-section h6 { margin-top: 1.1rem; font-weight: 700; }
.manual-pager { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-top: 2rem; padding-top: 1.25rem; border-top: 2px solid var(--bs-border-color); }

@media print {
    #sidebar-wrapper, .navbar-top, #ajustesTab, #manualSidebarCol, .manual-no-print, #tour-card, #qol-draft-toast { display: none !important; }
    #page-content-wrapper, .container-fluid, #manualContentCol { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; }
    body.printing-manual .manual-section { display: block !important; opacity: 1 !important; visibility: visible !important; page-break-after: always; border: none !important; box-shadow: none !important; }
    body.printing-manual .manual-section:last-child { page-break-after: auto; }
}
</style>

<!-- CABECERA DEL CENTRO DE DOCUMENTACIÓN -->
<div class="card shadow-sm border-0 mb-4 border-start border-4 border-warning bg-body-tertiary manual-no-print">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center">
            <div class="icon-circle bg-warning-subtle text-warning-emphasis me-3" style="width: 60px; height: 60px;">
                <i class="bi bi-book-half fs-2"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1">Manual Maestro de Usuario y Referencia Técnica</h4>
                <p class="small text-muted mb-0">Guía integral paso a paso del Portal Institucional y Sistema de Gestión de RRHH — <strong>U.E.N. Luis Urdaneta</strong> (12 Capítulos).</p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-warning rounded-pill px-3 fw-bold shadow-sm text-dark" onclick="iniciarTutorialManual()">
                <i class="bi bi-play-circle-fill me-1"></i> Iniciar Tour Guiado
            </button>
            <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-bold" onclick="imprimirManualCompleto()">
                <i class="bi bi-printer-fill me-1"></i> Imprimir Manual Completo (PDF)
            </button>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-bold" onclick="localStorage.removeItem('tutorial_realizado'); alert('La bienvenida inicial volverá a mostrarse al recargar o iniciar sesión.');">
                <i class="bi bi-arrow-repeat me-1"></i> Reiniciar Bienvenida
            </button>
        </div>
    </div>
</div>

<!-- CUERPO DEL MANUAL -->
<div class="row g-4 align-items-start">
    <div class="col-lg-3 manual-no-print" id="manualSidebarCol">
        <div class="card border-0 shadow-sm sticky-top" style="top: 15px;">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-uppercase small text-muted mb-0"><i class="bi bi-list-nested me-1"></i> Índice (12)</h6>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">Completo</span>
                </div>
                <input type="text" id="manualFiltroIndice" class="form-control form-control-sm mb-3" placeholder="Buscar tema o palabra clave...">
                
                <div class="nav flex-column nav-pills gap-1" id="manualPillsTab" role="tablist">
                    <button class="nav-link manual-nav-btn active" data-bs-toggle="pill" data-bs-target="#man-sec-1" type="button"><i class="bi bi-shield-lock me-2"></i>1. Arranque, Portal y Acceso</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-2" type="button"><i class="bi bi-speedometer2 me-2"></i>2. Panel Ejecutivo e Interfaz</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-3" type="button"><i class="bi bi-search me-2"></i>3. Buscador Global y Filtros</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-4" type="button"><i class="bi bi-people me-2"></i>4. Gestión de Personal y MPPE</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-5" type="button"><i class="bi bi-diagram-3 me-2"></i>5. Organigrama Institucional</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-6" type="button"><i class="bi bi-person-check me-2"></i>6. Control de Asistencias</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-7" type="button"><i class="bi bi-calendar3 me-2"></i>7. Calendario y Cronograma</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-8" type="button"><i class="bi bi-folder2-open me-2"></i>8. Archivo Digital (SHA-256)</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-9" type="button"><i class="bi bi-clock-history me-2"></i>9. Auditoría del Sistema</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-10" type="button"><i class="bi bi-gear me-2"></i>10. Ajustes, Exportar e Importar</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-11" type="button"><i class="bi bi-person-badge me-2"></i>11. Usuarios, Roles y RBAC</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-12" type="button"><i class="bi bi-clipboard2-check me-2"></i>12. Pruebas, Normas y Soporte</button>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-9" id="manualContentCol">
        <div class="tab-content" id="manualTabContent">

            <!-- ============================================================ -->
            <!-- CAPÍTULO 1                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade show active manual-section card border-0 shadow-sm p-4" id="man-sec-1">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 1</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-shield-lock text-primary me-2"></i>Arranque Offline, Portal Institucional e Inicio de Sesión</h3>
                <p>El <strong>Portal RRHH de la Unidad Educativa Nacional "Luis Urdaneta"</strong> ha sido diseñado para operar de forma <strong>100 % autónoma y offline</strong> dentro de una red local o equipo individual bajo entorno XAMPP (Apache + MySQL/MariaDB + PHP), sin requerir conexión a internet para cargar estilos, iconos, gráficos, organigramas o generar reportes.</p>

                <h5>1.1 Formas de Iniciar el Sistema</h5>
                <ul class="lh-lg">
                    <li><strong>Mediante el Lanzador Automático (<code>Launcher.vbs</code>):</strong> Haga doble clic en <code>Launcher.vbs</code> en la carpeta raíz del proyecto. El lanzador verifica si <code>httpd.exe</code> (Apache) y <code>mysqld.exe</code> (MySQL) ya están activos; si no lo están, los inicia silenciosamente en segundo plano, aguarda 3 segundos a que abran sus puertos y abre el navegador automáticamente en el Portal Institucional.</li>
                    <li><strong>Mediante Panel de Control XAMPP:</strong> Inicie los módulos <strong>Apache</strong> y <strong>MySQL</strong> desde el panel de XAMPP y escriba en su navegador <code>http://localhost/&lt;nombre_de_tu_carpeta&gt;/</code>.</li>
                    <li><strong>Mediante <code>index.html</code>:</strong> Si abre el archivo <code>index.html</code> desde el explorador dentro de <code>htdocs</code>, redirige automáticamente a la URL HTTP local de Apache.</li>
                </ul>

                <h5>1.2 El Portal Institucional Público (<code>index.php</code>)</h5>
                <p>Al abrir el sistema antes de iniciar sesión, el usuario accede primero a la portada institucional pública. Este portal cumple una doble función: presentar la identidad de la escuela ante visitantes o personal y mantener estrictamente separados los datos públicos de los expedientes confidenciales protegidos por autenticación.</p>
                <ul class="lh-lg">
                    <li><strong>Barra superior:</strong> Acceso rápido a las secciones <em>Inicio</em>, <em>¿Quiénes Somos?</em>, <em>Luis Urdaneta</em>, <em>Misión y Visión</em>, <em>Plataforma RRHH</em> y <em>Contacto</em>, además de un interruptor Claro/Oscuro y el botón <strong>Iniciar Sesión</strong>.</li>
                    <li><strong>¿Quiénes Somos?:</strong> Presenta la estructura comunitaria del plantel (Dependencia <code>DEP-00892</code>, Zona Educativa Zulia <code>DEP-00241</code>) y sus tres cuerpos de talento humano: Docente, Administrativo y Obrero.</li>
                    <li><strong>¿Qué es "Luis Urdaneta"?:</strong> Reseña el legado histórico del epónimo zuliano y la función social del plantel como centro educativo y organizacional.</li>
                    <li><strong>Misión, Visión, Valores y Normas del Sistema:</strong> Expone el horizonte institucional y los estándares técnicos (RBAC jerárquico, 3FN, ACID y SHA-256) que rigen la plataforma interna.</li>
                    <li><strong>Sesión ya iniciada:</strong> Si ya existe una sesión activa en el navegador, el botón superior cambia automáticamente a <strong>Ir al Panel</strong> para regresar al Dashboard sin tener que volver a escribir la clave.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/00_portal_publico.png', 1, 'Portal Institucional Público (index.php) previo al Login', 'Capture la pantalla inicial del Portal Institucional mostrando la barra de navegación, el hero principal y el botón Acceder al Portal RRHH.'); ?>

                <h5>1.3 Cómo Iniciar Sesión en el Sistema Administrativo (<code>login.php</code>)</h5>
                <ol class="lh-lg">
                    <li>En el Portal Institucional, haga clic en <strong>Iniciar Sesión</strong> o en <strong>Acceder al Portal RRHH</strong> para ir a <code>login.php</code>.</li>
                    <li>Escriba su <strong>Usuario o Correo electrónico</strong> institucional y su <strong>Contraseña</strong>.</li>
                    <li>Si necesita verificar que tecleó bien su clave, haga clic en el botón del ojo (<i class="bi bi-eye"></i>) situado a la derecha de la contraseña.</li>
                    <li>Opcionalmente, cambie entre <em>Tema Claro / Oscuro</em> desde el enlace inferior; su preferencia quedará guardada en el navegador.</li>
                    <li>Presione <strong>Ingresar al Sistema</strong> (o la tecla <kbd>Enter</kbd>). Si desea volver a la página informativa, haga clic en <em>← Volver al Portal Institucional</em>.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/01_login.png', 2, 'Pantalla de Inicio de Sesión Seguro (login.php)', 'Capture la tarjeta de login con el escudo LU, campo de usuario/correo, contraseña con botón de ojo y enlace de retorno al portal.'); ?>

                <h5>1.4 Perfiles y Cuentas de Prueba Iniciales</h5>
                <p>El sistema implementa <strong>Control de Acceso Basado en Roles (RBAC)</strong> jerárquico. De fábrica se incluyen tres cuentas de demostración para pruebas y evaluación:</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>Usuario</th><th>Contraseña</th><th>Rol Asignado</th><th>Módulos y Capacidades Permitidas</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><code>admin</code></td><td><code>admin123</code></td><td><span class="badge bg-primary">SuperAdmin</span></td><td>Control total de los 3 módulos (<em>Personal, Gestión, Sistema</em>), configuración de catálogos, respaldos, auditoría y gestión de Usuarios y Roles.</td></tr>
                            <tr><td><code>gestor</code></td><td><code>gestor123</code></td><td><span class="badge bg-info text-dark">Gestor</span></td><td>Gestión operativa de <em>Personal</em> y <em>Gestión</em> (ver, crear, editar, exportar), sin acceso a eliminar registros ni al bloque <em>Sistema</em>.</td></tr>
                            <tr><td><code>operador</code></td><td><code>operador123</code></td><td><span class="badge bg-secondary">Operador</span></td><td>Acceso de recepción: consulta el <em>Dashboard</em>, registra entradas/salidas en <em>Control de Asistencias</em> y visualiza el <em>Cronograma</em> en modo lectura.</td></tr>
                        </tbody>
                    </table>
                </div>

                <h5>1.5 Protecciones Continuas de Seguridad de la Sesión</h5>
                <div class="manual-callout callout-warn">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-1"></i> Mecanismos de Blindaje Activos</h6>
                    <ul class="small mb-0 ps-3 lh-lg">
                        <li><strong>Validación Continua en Cada Clic:</strong> Al navegar por cualquier pantalla o enviar una petición AJAX, el sistema consulta la tabla <code>sesiones_usuarios</code> y la tabla <code>usuario</code>. Si su cuenta es bloqueada por un SuperAdmin, si se revoca su sesión, si cambia de navegador/dispositivo o si expira la inactividad (<strong>4 horas deslizantes</strong>), la sesión se cierra automáticamente con un mensaje explicativo en <code>login.php</code>.</li>
                        <li><strong>Control de Pestaña Única (<code>BroadcastChannel</code>):</strong> Para impedir que dos pestañas del mismo navegador sobrescriban borradores o envíen formularios duplicados, si intenta abrir el sistema en una segunda pestaña mientras la primera está abierta, la pestaña nueva mostrará un aviso de <em>Sistema en Uso</em>.</li>
                        <li><strong>Regeneración de Sesión y Cookies Seguras:</strong> Al autenticarse se regenera el identificador de sesión y se emiten cookies <code>HttpOnly</code> con política <code>SameSite=Lax</code>, además de cabeceras anti-caché (<code>no-store</code>) para que nadie pueda retroceder con el botón <em>Atrás</em> tras cerrar sesión.</li>
                        <li><strong>Protección CSRF en Formularios:</strong> Todos los formularios y peticiones AJAX de modificación incluyen un token criptográfico <code>csrf_token</code> único por sesión.</li>
                    </ul>
                </div>

                <div class="manual-pager manual-no-print">
                    <span></span>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-2')">Capítulo 2: Panel Ejecutivo <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 2                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-2">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 2</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-speedometer2 text-primary me-2"></i>Panel Ejecutivo (Dashboard) e Interfaz Principal</h3>
                <p>Una vez autenticado, el sistema le dirige al <strong>Panel Ejecutivo RRHH</strong> (<code>Pages/dashboard.php</code>). Toda la interfaz (menú lateral, tarjetas KPI, botones de acceso rápido y gráficos) se <strong>adapta dinámicamente al rol</strong> del usuario conectado.</p>

                <h5>2.1 Estructura de la Interfaz</h5>
                <ul class="lh-lg">
                    <li><strong>Menú Lateral Dinámico (Sidebar):</strong> Agrupa las vistas autorizadas bajo tres bloques: <em>Personal</em>, <em>Gestión</em> y <em>Sistema</em>. Si su rol no posee permiso <code>LEER</code> sobre un módulo o pantalla, dicho enlace ni siquiera aparece en el menú.</li>
                    <li><strong>Modo Compacto y Responsivo:</strong> En pantallas de escritorio, pulse el botón de tres líneas (<i class="bi bi-list"></i>) arriba a la izquierda (o presione <kbd>Alt</kbd>+<kbd>M</kbd>) para contraer el menú a solo iconos y ganar área de trabajo; su preferencia queda recordada. En teléfonos y tabletas el menú se convierte automáticamente en un cajón deslizable.</li>
                    <li><strong>Barra Superior (Navbar):</strong> Contiene el botón de menú, el <strong>Buscador Global</strong> con acceso directo a filtros avanzados (<kbd>Ctrl</kbd>+<kbd>K</kbd>), el icono de engranaje hacia <em>Configuración</em> (si tiene permiso) y el <strong>Menú de Usuario</strong> con sus iniciales y nombre de rol.</li>
                    <li><strong>Cambio Rápido de Tema y Cierre de Sesión:</strong> Al hacer clic en su nombre arriba a la derecha puede alternar entre <em>Modo Oscuro</em> y <em>Modo Claro</em> con un clic, ir a <em>Ajustes del Sistema</em> o ejecutar <strong>Cerrar Sesión</strong> (lo cual registra el evento en auditoría, borra el token en BD y le devuelve al Portal Institucional).</li>
                </ul>

                <h5>2.2 Tarjetas KPI, Gráficos SVG y Widgets en Tiempo Real</h5>
                <p>Las métricas del Dashboard se alimentan de <strong>Vistas SQL analíticas</strong> optimizadas (<code>vw_resumen_personal_categoria</code>, <code>vw_resumen_estados_laborales</code>, <code>vw_asistencia_hoy</code> y <code>vw_documentos_resumen</code>):</p>
                <ol class="lh-lg">
                    <li><strong>Cuadros KPI Superiores:</strong> Muestran el total de <em>Personal Activo</em> (desglosado en Docentes, Administrativos y Obreros según sus permisos), la <em>Asistencia de Hoy</em> (Presentes, Retardos y Ausencias), el total y tamaño en MB del <em>Archivo Digital</em> y los <em>Próximos Eventos</em> del cronograma.</li>
                    <li><strong>Gráfico Circular SVG de Distribución:</strong> Renderizado directamente en código vectorial sin librerías externas; muestra el porcentaje exacto por categoría y permite hacer clic sobre cada grupo para saltar a su listado.</li>
                    <li><strong>Barras de Situación Laboral:</strong> Desglosan porcentualmente la nómina entre trabajadores en estado <em>Activo</em>, <em>Permiso</em>, <em>Reposo</em>, <em>Jubilado</em> e <em>Inactivo</em>.</li>
                    <li><strong>Cumpleañeros del Mes:</strong> Lista automática del personal activo cuyo mes de nacimiento coincide con el mes actual. Si alguien cumple años en la fecha de hoy, se destaca con la insignia roja <code>🎂 ¡Hoy!</code>. Si tiene permiso de edición, al hacer clic sobre la persona abrirá directamente su formulario de ficha.</li>
                    <li><strong>Agenda Próxima y Actividad Reciente:</strong> Muestran los 4 eventos más cercanos del cronograma y las últimas 5 trazas de <code>auditoria_logs</code>.</li>
                </ol>

                <h5>2.3 Accesos Rápidos, Memoria de Pestañas y Borradores Automáticos</h5>
                <ul class="lh-lg">
                    <li><strong>Accesos Rápidos en Cabecera:</strong> Botones directos según su rol para <em>Marcar Asistencia</em>, <em>+ Nuevo Personal</em> (despliega 3 botones cuadrados para elegir Docente, Administrativo u Obrero), <em>Subir Archivo</em> o abrir el <em>Buscador Global</em>.</li>
                    <li><strong>Borradores Automáticos entre Pantallas:</strong> Si comienza a llenar un formulario en una ventana modal (por ejemplo, registrando un docente o una actividad) y cierra el modal accidentalmente haciendo clic fuera o cambia a otra sección del menú para consultar un dato, sus campos de texto/selección quedan guardados localmente. Aparecerá un aviso flotante amarillo abajo a la derecha (<strong>Borrador guardado · Continuar / Descartar</strong>) que le devuelve exactamente a donde estaba. <em>Nota: si cierra usando la <code>×</code> o guarda el formulario, el borrador se limpia automáticamente; por seguridad nunca guarda contraseñas, archivos ni tokens CSRF.</em></li>
                    <li><strong>Memoria de Pestañas:</strong> En pantallas con pestañas como Configuración o este mismo Manual, el sistema recuerda la última pestaña y capítulo que estaba leyendo al regresar.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/02_dashboard.png', 3, 'Panel Ejecutivo RRHH con KPIs, Gráfico SVG y Widgets', 'Capture la pantalla completa del Dashboard mostrando los 4 cuadros KPI, el gráfico circular, barras de situación laboral y widgets inferiores.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-1')"><i class="bi bi-arrow-left me-1"></i> Capítulo 1</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-3')">Capítulo 3: Buscador Global <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 3                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-3">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 3</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-search text-primary me-2"></i>Buscador Global (<kbd>Ctrl</kbd>+<kbd>K</kbd>) y Filtros Avanzados</h3>
                <p>El motor de búsqueda integrado en <code>PHP/ajax_busqueda.php</code> e <code>Includes/buscador_avanzado.php</code> permite localizar información en cuestión de milisegundos en cualquiera de los 5 módulos operativos, respetando estrictamente los permisos RBAC de su cuenta.</p>

                <h5>3.1 Búsqueda Rápida desde la Barra Superior</h5>
                <ol class="lh-lg">
                    <li>Haga clic en el cuadro de búsqueda situado en el centro de la barra superior o presione el atajo <kbd>Ctrl</kbd>+<kbd>K</kbd>.</li>
                    <li>Escriba al menos <strong>2 caracteres</strong>. El buscador admite:
                        <ul>
                            <li>Cédula de identidad (con o sin prefijo <code>V-</code> y con o sin puntos).</li>
                            <li>Nombres, apellidos (en cualquier orden), cargo, cargo nominal o especialidad.</li>
                            <li>Correo electrónico, teléfono, municipio, parroquia, nivel académico o incluso patologías médicas registradas.</li>
                            <li>Nombre original o código interno de un documento digital.</li>
                            <li>Observaciones de asistencias, actividades del calendario o títulos del cronograma.</li>
                        </ul>
                    </li>
                    <li>Se desplegará una lista agrupada con hasta 6 coincidencias por categoría. Haga clic sobre cualquier ítem para abrir esa ficha o fecha directamente.</li>
                </ol>

                <h5>3.2 Modal de Búsqueda Avanzada por Módulo</h5>
                <p>Si necesita mayor precisión o ver hasta 25 resultados por consulta, presione <kbd>Enter</kbd> dentro de la barra superior o haga clic en el botón de controles (<i class="bi bi-sliders"></i>):</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>Opción de Tabla</th><th>Filtros Específicos que Despliega</th><th>Acción al Hacer Clic</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>Todas las Tablas</strong></td><td>Búsqueda transversal simultánea en todos los módulos autorizados.</td><td>Salta al módulo correspondiente.</td></tr>
                            <tr><td><strong>Personal / Trabajadores</strong></td><td><em>Tipo de Personal</em> (Docente, Administrativo, Obrero) y <em>Estado Laboral</em> (Activo, Permiso, Reposo, Inactivo, Jubilado).</td><td>Abre el listado y carga el modal de edición del trabajador (si posee permiso).</td></tr>
                            <tr><td><strong>Documentos / Archivos</strong></td><td><em>Tipo de Documento</em> (CED, FOT, TIT, MED, SOP, MEM, OTR) y <em>Vinculado a</em> (Institucional, Personal, Cronograma).</td><td>Permite abrir el archivo o localizarlo en Archivo Digital.</td></tr>
                            <tr><td><strong>Control de Asistencias</strong></td><td><em>Estado</em> (Presente, Ausente, Retardo, Justificado) y rango <em>Desde / Hasta Fecha</em>.</td><td>Abre Control de Asistencias en esa fecha exacta.</td></tr>
                            <tr><td><strong>Calendario Laboral</strong></td><td><em>Día de la Semana</em> (Lunes a Domingo).</td><td>Lleva al horario semanal.</td></tr>
                            <tr><td><strong>Cronograma de Eventos</strong></td><td>Rango <em>Desde / Hasta Fecha</em>.</td><td>Abre la agenda diaria en la fecha del evento.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="manual-callout callout-info">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-check me-1"></i> Filtrado Automático de Privacidad por Rol</h6>
                    <p class="small mb-0">Si un usuario solo tiene autorización para consultar <em>Personal Docente</em>, el buscador global y el selector de trabajadores de documentos ocultarán automáticamente a los trabajadores Administrativos y Obreros, así como cualquier módulo donde no posea permiso <code>LEER</code>.</p>
                </div>

                <?php renderPlaceholderImagen('IMG/manual/03_buscador.png', 4, 'Ventana de Búsqueda Avanzada con Filtros por Módulo', 'Muestre el modal de Búsqueda Avanzada abierto con el selector en Personal o Documentos y los filtros adicionales visibles.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-2')"><i class="bi bi-arrow-left me-1"></i> Capítulo 2</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-4')">Capítulo 4: Gestión de Personal <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 4                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-4">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 4</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-people text-primary me-2"></i>Gestión de Personal y Expediente MPPE (3FN)</h3>
                <p>El directorio de trabajadores está segmentado en tres pantallas independientes dentro del bloque <strong>Personal</strong> del menú izquierdo: <strong>Personal Docente</strong> (<code>tipo=1</code>), <strong>Personal Administrativo</strong> (<code>tipo=2</code>) y <strong>Personal Obrero</strong> (<code>tipo=3</code>). Cada categoría posee sus propios permisos RBAC de lectura, creación, edición y eliminación.</p>

                <h5>4.1 Herramientas de Navegación y Tabla Inteligente</h5>
                <ul class="lh-lg">
                    <li><strong>Ordenamiento por Columna:</strong> Haga clic en cualquier encabezado (<em>Cédula, Apellidos y Nombres, Cargo, Contacto, F. Ingreso, Estado</em>) para alternar orden ascendente (↑) o descendente (↓).</li>
                    <li><strong>Reordenamiento Visual de Columnas:</strong> Arrastre horizontalmente cualquier encabezado de columna sobre otro y suéltelo para reorganizar la tabla a su gusto.</li>
                    <li><strong>Paginación Configurable:</strong> En el pie de la tabla elija cuántos trabajadores visualizar por página (<code>15</code>, <code>30</code>, <code>50</code> o <code>Todos</code>) y navegue con las flechas numéricas.</li>
                    <li><strong>Vista Previa Flotante de Fotos y Cédulas:</strong> Si el trabajador tiene una fotografía carnet (<code>FOT</code>) o una cédula escaneada (<code>CED</code>) vinculada, al pasar el cursor sobre su nombre o número de cédula se desplegará una vista previa flotante optimizada en miniatura.</li>
                    <li><strong>Acciones de Fila:</strong>
                        <ul>
                            <li><i class="bi bi-folder2-open text-primary"></i> <strong>Ver Expediente:</strong> Abre el panel lateral derecho (<em>Offcanvas</em>) de solo lectura con los datos ministeriales MPPE, edad, años de servicio calculados automáticamente, salud, tallas, banco y descarga directa de archivos adjuntos.</li>
                            <li><i class="bi bi-three-dots-vertical"></i> <strong>Editar / Eliminar:</strong> Despliega las opciones de modificación (si tiene permiso <code>EDITAR</code>) o borrado individual (si tiene permiso <code>ELIMINAR</code>).</li>
                        </ul>
                    </li>
                </ul>

                <h5>4.2 Operaciones Masivas y Cambio de Tipo de Personal</h5>
                <ol class="lh-lg">
                    <li>Marque las casillas de selección a la izquierda de uno o varios trabajadores (o la casilla superior para marcar toda la página visible).</li>
                    <li>Aparecerá automáticamente la <strong>barra flotante oscura</strong> en la parte inferior de la pantalla indicando cuántos registros están marcados.</li>
                    <li><strong>Cambiar Tipo de Personal:</strong> Permite trasladar en bloque trabajadores entre <em>Docente</em>, <em>Administrativo</em> y <em>Obrero</em>, eligiendo el nuevo cargo/área de destino. El sistema cierra el cargo anterior como <code>Finalizado</code> y registra el nuevo como <code>Vigente</code>, mostrando luego un botón directo hacia la categoría destino.</li>
                    <li><strong>Eliminar:</strong> Elimina los trabajadores seleccionados de la nómina manteniendo intactos sus archivos digitales en el Archivo Digital para resguardo histórico.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/04_personal_lista.png', 5, 'Directorio de Personal con Vista Previa y Barra de Traslado Masivo', 'Muestre el listado de personal con miniaturas, casillas seleccionadas, menú de tres puntos y la barra flotante inferior.'); ?>

                <h5>4.3 Registro y Edición de Expedientes + Carga Múltiple de Documentos</h5>
                <p>Al presionar <strong>+ Nuevo Docente / Admin / Obrero</strong> (o presionar <kbd>Alt</kbd>+<kbd>N</kbd>) o elegir <em>Editar datos</em>, se abre el formulario integral:</p>
                <ol class="lh-lg">
                    <li><strong>1. Identificación Básica:</strong> Ingrese Cédula (única), Nombres, Apellidos, Teléfono Móvil, Cargo/Materia, Fecha de Ingreso a la Institución y Estado Laboral.
                        <br><small class="text-muted"><em>Tip: Si falta un cargo o materia en la lista y posee permiso en Configuración, pulse el botón verde <strong>+</strong> al lado del selector para crear el cargo al instante mediante AJAX sin cerrar ni perder su formulario.</em></small>
                    </li>
                    <li><strong>2. Panel Amarillo — Subir Documentos Nuevos:</strong> Arrastre múltiples archivos a la zona punteada o pulse <em>Elegir Múltiples Archivos...</em> (formatos permitidos: <code>JPG, JPEG, PNG, WEBP, PDF, DOC, DOCX, XLS, XLSX</code>, hasta <strong>15 MB</strong> por archivo). Por cada archivo agregado aparecerá su miniatura y un selector <strong>obligatorio</strong> para clasificarlo:
                        <code>FOT</code> (Foto Carnet), <code>CED</code> (Cédula), <code>TIT</code> (Título/Certificado), <code>MED</code> (Informe Médico), <code>SOP</code> (Reposo/Justificación), <code>MEM</code> (Memorándum/Acta) u <code>OTR</code> (Otro).
                    </li>
                    <li><strong>3. Panel Azul — Usar Documentos Guardados:</strong> Puede expandirse o minimizarse hacia la derecha. Muestra por defecto los 5 documentos más recientes del Archivo Digital (y los ya vinculados), e incluye un buscador en vivo y el botón <em>Ver todos</em> para asociar archivos existentes sin volver a subirlos.</li>
                    <li><strong>4. Ficha Completa de Datos MPPE (Botón Desplegable):</strong> Al hacer clic se expanden tres tarjetas normalizadas en 3FN:
                        <ul>
                            <li><strong>Datos Ministeriales (MPPE):</strong> Fecha de ingreso MPPE, Cargo nominal, Código de cargo, Turno (Mañana, Tarde, Completo, Integral, Nocturno), Horas semanales, Dependencia y Código de dependencia.</li>
                            <li><strong>Datos Personales y Residencia:</strong> Fecha de nacimiento, Etnia, Estado civil, N° de hijos, Nivel académico, Correo electrónico, Municipio, Parroquia, Dirección de habitación y Centro de votación.</li>
                            <li><strong>Salud, Dotación y Nómina:</strong> Tipo de sangre, Patologías crónicas, Alergias médicas, Condiciones especiales y Medicamentos permanentes (separados atómicamente en listas por comas en 1FN), Tallas de camisa/pantalón/calzado, Banco nómina y N° de cuenta bancaria.</li>
                        </ul>
                    </li>
                </ol>

                <div class="manual-callout callout-success">
                    <h6 class="fw-bold mb-1"><i class="bi bi-check-circle-fill me-1"></i> Atomicidad Garantizada en Expedientes y Archivos</h6>
                    <p class="small mb-0">Todo el guardado (datos básicos, cargos, contactos, catálogos, salud y archivos) corre dentro de una transacción ACID. Si un archivo es rechazado por extensión no permitida o si ocurre cualquier error en BD, el sistema revierte toda la operación y limpia del disco cualquier archivo recién subido para no dejar datos inconsistentes.</p>
                </div>

                <?php renderPlaceholderImagen('IMG/manual/05_personal_formulario.png', 6, 'Modal de Expediente MPPE con Paneles de Carga Múltiple y Vinculación', 'Capture el modal de registro abierto mostrando la cola amarilla de archivos con sus selectores y el panel azul expandido.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-3')"><i class="bi bi-arrow-left me-1"></i> Capítulo 3</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-5')">Capítulo 5: Organigrama <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 5                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-5">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 5</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-diagram-3 text-primary me-2"></i>Organigrama Institucional Interactivo</h3>
                <p>El módulo de <strong>Organigrama</strong> (<code>Pages/organigrama.php</code>) permite diseñar, reestructurar y exportar la jerarquía de mando del personal activo de forma gráfica mediante <code>OrgChart.js</code>.</p>

                <h5>5.1 Navegación y Manipulación del Árbol</h5>
                <ul class="lh-lg">
                    <li><strong>Zoom y Desplazamiento:</strong> Gire la rueda del ratón para acercar o alejar, arrastre cualquier espacio vacío del lienzo para mover la vista, o utilice los botones flotantes de ajuste automático (<em>Fit</em> / <em>Zoom</em>).</li>
                    <li><strong>Buscador Interno:</strong> En la parte superior del lienzo gráfico puede buscar directamente por nombre, cargo o cédula; el diagrama resaltará y centrará al trabajador.</li>
                    <li><strong>Botones de Rama (+/-):</strong> Para mantener la vista limpia y elegante, los botones circulares para expandir o contraer subordinados solo aparecen al pasar el cursor sobre una tarjeta o al hacer clic en el lienzo.</li>
                    <li><strong>Arrastrar y Soltar (Drag &amp; Drop):</strong> Si tiene permiso <code>EDITAR</code>, puede arrastrar la tarjeta de un trabajador y soltarla sobre otro supervisor para reasignar su dependencia inmediata.</li>
                </ul>

                <h5>5.2 Menú de Opciones por Tarjeta y Guardado Seguro</h5>
                <ol class="lh-lg">
                    <li><strong>Añadir Personal:</strong> Pulse el botón verde <strong>Añadir Personal</strong>, elija un trabajador activo de la lista e indique quién es su jefe inmediato (o seleccione <em>Ninguno</em> para fijarlo como nodo raíz). Si no tiene fotografía cargada, se genera automáticamente un avatar SVG con sus iniciales y el color de su categoría.</li>
                    <li><strong>Opciones al Hacer Clic en un Empleado:</strong> Se abrirá un menú contextual con las acciones permitidas para su rol:
                        <ul>
                            <li><strong>Ver Detalles:</strong> Abre la ficha modal con acordeón (cédula, teléfono, correo, ingreso, estado civil, nivel académico, dirección, sangre y banco).</li>
                            <li><strong>Cambiar de Jefe:</strong> Permite reasignar el supervisor mediante un selector sin necesidad de arrastrar tarjetas.</li>
                            <li><strong>Editar en Personal:</strong> Solo aparece si su rol tiene permiso <code>EDITAR</code> sobre esa categoría; redirige abriendo automáticamente el modal del trabajador.</li>
                            <li><strong>Quitar del Organigrama:</strong> Retira la tarjeta del esquema gráfico (sin borrar al trabajador de la nómina).</li>
                        </ul>
                    </li>
                    <li><strong>Indicador de Cambios sin Guardar:</strong> Al hacer cualquier modificación, el botón superior <strong>Guardar Cambios</strong> cambia a rojo parpadeante (<strong>¡Guardar Cambios!</strong>) y el navegador le advertirá si intenta abandonar la página sin guardar.</li>
                    <li><strong>Control RBAC Granular al Guardar:</strong> Al enviar la estructura vía AJAX (con token CSRF), el servidor compara el árbol anterior contra el nuevo y verifica independientemente si se agregaron nodos (requiere <code>CREAR</code>), se cambiaron jefes (requiere <code>EDITAR</code>) o se quitaron nodos (requiere <code>ELIMINAR</code>).</li>
                </ol>

                <h5>5.3 Opciones Visuales y Exportación Limpia</h5>
                <p>Presione el botón <strong>Vista y Exportar</strong> para configurar y descargar el organigrama sin conexión a internet:</p>
                <ul class="lh-lg">
                    <li><strong>Opciones Visuales:</strong> Active <em>Modo Blanco y Negro</em> (ideal para impresiones económicas o documentos oficiales) y/o <em>Ocultar Fotos</em>.</li>
                    <li><strong>Distribución:</strong> Alterne en vivo entre diseño <em>Mixto (Automático)</em>, <em>Vertical (de arriba hacia abajo)</em> u <em>Horizontal (de izquierda a derecha)</em>.</li>
                    <li><strong>Descarga Limpia:</strong> Exporte en <strong>Imagen PNG</strong> (alta resolución 2x), <strong>Imprimir / PDF</strong> (formato apaisado automático) o <strong>Vector SVG</strong>. El sistema clona el diagrama ocultando los botones auxiliares de expansión para que el documento salga impecable.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/06_organigrama.png', 7, 'Organigrama Institucional y Ventana de Vista y Exportación', 'Capture el árbol jerárquico con sus tarjetas y el modal de Vista y Exportación abierto.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-4')"><i class="bi bi-arrow-left me-1"></i> Capítulo 4</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-6')">Capítulo 6: Asistencias <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 6                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-6">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 6</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-person-check text-primary me-2"></i>Control Diario de Asistencias y Cierre Automático</h3>
                <p>El módulo de <strong>Control de Asistencias</strong> (<code>Pages/asistencias.php</code>) permite registrar entradas y salidas diarias en segundos, controlar retardos y permisos, y cerrar automáticamente la jornada al final del día.</p>

                <h5>6.1 Barra Verde de Asistencia Rápida por Cédula</h5>
                <ol class="lh-lg">
                    <li>Ubique la barra verde en la parte superior de la pantalla. Mientras escribe, una lista desplegable sugiere automáticamente las cédulas y nombres del personal <strong>Activo</strong> (acepta formatos con o sin puntos y <code>V-</code>).</li>
                    <li>Presione <kbd>Enter</kbd> o haga clic en <strong>Marcar Presente</strong>:
                        <ul>
                            <li><strong>Primera marca del día:</strong> Crea el registro como <strong>Presente</strong> guardando la hora exacta de entrada (huso horario <code>America/Caracas</code>).</li>
                            <li><strong>Segunda marca del día:</strong> Si el trabajador ya tenía entrada registrada sin salida, registra la <strong>Hora de Salida</strong> y cierra su turno.</li>
                            <li><strong>Si había cierre automático previo:</strong> Si por error ya estaba marcado como <em>Ausente (Auto)</em> y marca su cédula, el sistema corrige el estado a <em>Presente</em> y registra su entrada.</li>
                            <li><strong>Tercera marca:</strong> Informa mediante alerta azul que el trabajador ya completó tanto su entrada como su salida del día.</li>
                        </ul>
                    </li>
                </ol>

                <h5>6.2 Semáforo Semanal de 7 Días y KPIs</h5>
                <ul class="lh-lg">
                    <li><strong>Barra de Navegación Temporal:</strong> Use los botones <em>Anterior / Hoy / Siguiente</em> o el selector de fecha para consultar cualquier día del calendario.</li>
                    <li><strong>Tarjetas Semáforo (7 días):</strong> Muestran los 3 días anteriores, el día actual seleccionado y los 3 días posteriores, con puntos indicadores de color debajo de cada fecha (🟢 Presentes, 🟡 Retardos, 🔵 Faltas Justificadas, 🔴 Ausentes).</li>
                    <li><strong>4 Indicadores KPI:</strong> Resumen instantáneo de la fecha consultada: <em>Personal Presente</em>, <em>Faltas Justificadas</em>, <em>Llegadas Tardías</em> y <em>Ausencias / Inasistencias</em>.</li>
                </ul>

                <h5>6.3 Reporte Manual Antiduplicados</h5>
                <p>Para registrar un <strong>Retardo</strong>, una <strong>Falta Justificada / Permiso</strong>, una <strong>Ausencia</strong> o ingresar horas manualmente, pulse <strong>Reportar Novedad Manual</strong>:</p>
                <ol class="lh-lg">
                    <li>Seleccione la <em>Fecha</em>, el <em>Tipo de Personal</em> y luego a la <em>Persona</em>.</li>
                    <li>Si la persona ya posee un registro en esa misma fecha, el modal mostrará automáticamente un <strong>aviso amarillo</strong> precargando sus datos actuales para actualizar el registro existente sin generar filas duplicadas.</li>
                    <li>Indique opcionalmente <em>Hora Entrada</em>, <em>Hora Salida</em>, el <em>Estado Reportado</em> y el motivo en <em>Observaciones</em>.</li>
                </ol>

                <h5>6.4 Cierre Automático de Jornada (Web y Base de Datos)</h5>
                <div class="manual-callout callout-warn">
                    <h6 class="fw-bold mb-1"><i class="bi bi-clock-history me-1"></i> Reglas del Cierre Automático (18:00 / 23:59)</h6>
                    <ul class="small mb-0 ps-3 lh-lg">
                        <li><strong>Cierre de salidas olvidadas:</strong> Todo trabajador que registró entrada pero olvidó marcar su salida al finalizar la jornada (<code>6:00 PM</code>) recibe automáticamente hora de salida <code>18:00:00</code> con la insignia <code>Auto</code>.</li>
                        <li><strong>Inasistencias automáticas (Lunes a Viernes):</strong> Todo trabajador con estado laboral <em>Activo</em> y fecha de ingreso igual o anterior al día evaluado que no registró asistencia queda marcado como <code>Ausente</code> con etiqueta <code>Auto</code>.</li>
                        <li><strong>Doble respaldo:</strong> Funciona tanto desde MySQL mediante el procedimiento almacenado <code>sp_cierre_diario_asistencias</code> (evento diario <code>ev_cierre_automatico_diario</code> a las <code>23:59:00</code>) como al consultar el día actual después de las 18:00 o los últimos 7 días recientes con un usuario con permiso operativo.</li>
                    </ul>
                </div>

                <?php renderPlaceholderImagen('IMG/manual/07_asistencias.png', 8, 'Control de Asistencias con Barra Rápida, Reloj en Vivo y Semáforo', 'Capture la pantalla de asistencias mostrando la barra verde de cédula, el reloj, las 7 tarjetas semáforo, los 4 KPIs y la tabla.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-5')"><i class="bi bi-arrow-left me-1"></i> Capítulo 5</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-7')">Capítulo 7: Horarios y Cronograma <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 7                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-7">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 7</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-calendar3 text-primary me-2"></i>Calendario Laboral (Turnos) y Cronograma de Actividades</h3>

                <h5>7.1 Calendario Laboral — Horario Dinámico Semanal (<code>calendario.php</code>)</h5>
                <p>Organiza la jornada laboral de <strong>Lunes a Domingo</strong> en columnas verticales con tarjetas agrupadas por franja horaria exacta (ordenadas cronológicamente en formato de 24 horas y mostradas en AM/PM):</p>
                <ol class="lh-lg">
                    <li><strong>Asignar Turno:</strong> Pulse <strong>+ Asignar Turno</strong>, elija al trabajador activo, día de la semana, hora de entrada, hora de salida (el sistema valida que la salida sea posterior a la entrada), nombre de la actividad/cátedra y color de tarjeta (<em>Azul, Verde, Rojo, Amarillo o Gris</em>).</li>
                    <li><strong>Agrupación Inteligente:</strong> Si varios trabajadores coinciden en el mismo día y rango horario, el calendario muestra una sola tarjeta con el contador de personas (<i class="bi bi-people-fill"></i>) y las primeras insignias de nombre.</li>
                    <li><strong>Gestionar Personal del Bloque:</strong> Haga clic sobre cualquier tarjeta de turno para abrir el modal de detalle con la lista completa del personal asignado en esa franja, donde podrá editar o eliminar cada asignación individual según sus permisos.</li>
                </ol>

                <h5>7.2 Cronograma — Agenda Diaria Institucional (<code>cronograma.php</code>)</h5>
                <p>Diseñado para planificar reuniones, consejos técnicos docentes, jornadas de expedientes o eventos institucionales:</p>
                <ol class="lh-lg">
                    <li><strong>Tira Semanal de Actividades:</strong> Igual que en asistencias, la tira de 7 días muestra cuántas actividades existen programadas por fecha (o la etiqueta <em>Libre</em>).</li>
                    <li><strong>Crear o Editar Actividad:</strong> Pulse <strong>+ Nueva Actividad</strong>, indique el título, rango horario (validando que la hora final no sea menor a la inicial), fecha y notas descriptivas.</li>
                    <li><strong>Convocar Participantes:</strong> En el listado <em>Vincular Personal</em> mantenga presionada la tecla <kbd>Ctrl</kbd> para seleccionar varios trabajadores activos a la vez; aparecerán como insignias debajo de la tarjeta del evento.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/08_horarios_cronograma.png', 9, 'Calendario Laboral Semanal y Agenda Diaria del Cronograma', 'Muestre la rejilla semanal de horarios con tarjetas de colores o la línea temporal diaria de cronograma.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-6')"><i class="bi bi-arrow-left me-1"></i> Capítulo 6</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-8')">Capítulo 8: Archivo Digital <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 8                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-8">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 8</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-folder2-open text-primary me-2"></i>Archivo Digital y Verificación Criptográfica SHA-256</h3>
                <p>El módulo <strong>Archivo Digital</strong> (<code>Pages/documentos.php</code>) centraliza todos los soportes digitales del plantel y del personal en la carpeta protegida <code>documentos/</code>.</p>

                <h5>8.1 Subida Segura e Higiene de Archivos</h5>
                <ul class="lh-lg">
                    <li><strong>Extensiones e Inspección Real:</strong> El servidor valida mediante extensión y firma binaria real (<code>finfo_file</code>) que únicamente entren archivos válidos (<code>JPG, JPEG, PNG, WEBP, PDF, DOC, DOCX, XLS, XLSX</code>, hasta <strong>15 MB</strong>), rechazando cualquier archivo renombrado o con código ejecutable, y protegiendo la carpeta con reglas <code>.htaccess</code>.</li>
                    <li><strong>Miniaturas Automáticas (GD + EXIF):</strong> Las fotografías se comprimen en miniaturas de 150 px dentro de <code>documentos/thumbs/</code> corrigiendo automáticamente la rotación EXIF de cámaras móviles para que la tabla cargue rápidamente.</li>
                    <li><strong>Verificación de Integridad (SHA-256):</strong> Al subir un archivo se calcula y guarda su huella digital SHA-256. Al listar los archivos, el sistema recalcula la huella del archivo en disco: si coincide muestra <span class="badge bg-success-subtle text-success border">Verificado</span>; si el archivo falta o fue alterado externamente muestra <span class="badge bg-danger-subtle text-danger border">No encontrado</span>.</li>
                </ul>

                <h5>8.2 Flujo para Subir, Previsualizar y Asociar Documentos</h5>
                <ol class="lh-lg">
                    <li><strong>Subir Documento:</strong> Pulse <strong>Subir Documento</strong>, seleccione el archivo, escoja el <em>Tipo de Documento</em> y defina a quién pertenece:
                        <ul>
                            <li><em>Documento General de la Institución</em> (ej.: actas, circulares ministeriales).</li>
                            <li><em>A un Trabajador</em> (utilizando el selector buscador por categoría, cédula o nombre).</li>
                            <li><em>A una Actividad o Evento</em> del cronograma.</li>
                        </ul>
                    </li>
                    <li><strong>Previsualizar y Descargar:</strong> Use el botón del ojo (<i class="bi bi-eye-fill text-info"></i>) para visualizar imágenes y documentos PDF directamente dentro de una ventana modal sin descargar nada extra, o el botón (<i class="bi bi-download text-primary"></i>) para bajarlo con su nombre original.</li>
                    <li><strong>Asociar un Mismo Archivo a Varios Registros:</strong> Pulse el icono de enlace (<i class="bi bi-link-45deg text-success"></i>) para vincular ese mismo documento (por ejemplo, un acta de reunión donde participaron 5 docentes) a múltiples trabajadores o eventos sin duplicar espacio en disco.</li>
                    <li><strong>Filtros y Paginación:</strong> Filtre simultáneamente por texto, tipo de documento o entidad vinculada, y ajuste el paginador inferior (<code>10</code>, <code>25</code>, <code>50</code> o <code>Todos</code>).</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/09_archivo_digital.png', 10, 'Archivo Digital con Verificación SHA-256, Miniaturas y Vínculos', 'Capture la tabla de Archivo Digital mostrando los 3 KPIs superiores, filtros, badges de vínculo, estado Verificado y botones de acción.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-7')"><i class="bi bi-arrow-left me-1"></i> Capítulo 7</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-9')">Capítulo 9: Auditoría <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 9                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-9">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 9</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Auditoría y Trazabilidad del Sistema</h3>
                <p>El módulo de <strong>Auditoría</strong> (<code>Pages/historial.php</code>, bloque <em>Sistema</em>) presenta en forma de línea de tiempo cronológica las últimas <strong>50 operaciones registradas</strong> en la tabla <code>auditoria_logs</code>.</p>

                <h5>9.1 Qué Queda Registrado Automáticamente</h5>
                <p>Cada evento de auditoría se asienta dentro de la <strong>misma transacción ACID</strong> de la operación de negocio, garantizando que no existan acciones sin traza ni trazas de operaciones fallidas:</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>Tipo de Acción</th><th>Color en Línea de Tiempo</th><th>Ejemplos de Eventos Registrados</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><code>CREAR</code></td><td><span class="badge bg-success">Verde</span></td><td>Alta de trabajador, asignación de turno, creación de cargo, subida de documento, creación de usuario o rol, importación CSV.</td></tr>
                            <tr><td><code>ACTUALIZAR</code></td><td><span class="badge bg-warning text-dark">Amarillo</span></td><td>Edición de expediente, traslado masivo, guardado del organigrama, asociación de documentos, restauración JSON, cambios en roles.</td></tr>
                            <tr><td><code>ELIMINAR</code></td><td><span class="badge bg-danger">Rojo</span></td><td>Eliminación individual o masiva de personal, borrado de documentos, cargos, turnos, eventos o cuentas.</td></tr>
                            <tr><td><code>LOGIN</code></td><td><span class="badge bg-info text-dark">Azul</span></td><td>Inicios de sesión exitosos, intentos fallidos (credenciales o cuenta bloqueada) y cierres de sesión manuales.</td></tr>
                            <tr><td><code>EXPORTAR</code> / <code>ACCESO_CRITICO</code></td><td><span class="badge bg-primary">Azul</span> / <span class="badge bg-dark">Oscuro</span></td><td>Emisión de reportes en Excel, PDF, Word, JPG, CSV o respaldo JSON y verificaciones críticas de clave.</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0">Cada tarjeta detalla la tabla afectada, fecha y hora exacta, descripción legible de la operación y el usuario ejecutor (si la cuenta es eliminada posteriormente, la traza se conserva históricamente gracias a <code>ON DELETE SET NULL</code>).</p>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-8')"><i class="bi bi-arrow-left me-1"></i> Capítulo 8</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-10')">Capítulo 10: Ajustes y Reportes <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 10                                                  -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-10">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 10</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-gear text-primary me-2"></i>Ajustes, Catálogos, Exportación, Importación y Atajos</h3>
                <p>El centro de <strong>Configuración</strong> (<code>Pages/configuracion.php</code>) concentra seis pestañas funcionales:</p>

                <h5>10.1 Pestaña Apariencia (Personalización Total sin Recargar)</h5>
                <ul class="lh-lg">
                    <li><strong>Temas Rápidos (1 Clic):</strong> Perfiles completos listos: <em>Institucional Clásico, Noche Ejecutiva, Bosque Esmeralda, Minimalista 2D</em> y <em>Carmesí Académico</em>.</li>
                    <li><strong>Fondo de Pantalla Local:</strong> Cargue una imagen desde su equipo con soporte de efecto cristal automático sobre tarjetas y un regulador de oscurecimiento del <code>0%</code> al <code>80%</code>.</li>
                    <li><strong>Controles Individuales:</strong> Interruptor animado Sol/Luna (Claro/Oscuro), Color del Menú (+ selector libre), Color de Acento global (+ selector libre), Estilo de Contenedores (<em>Relieve 3D, Plano 2D, Cristal</em>), Fondo Ambiental (<em>Sólido, Degradado, Malla de Puntos, Cuadrícula</em>), Forma de Botones, Barra Superior, Indicador de enlace activo del Sidebar, 5 Tipografías, Redondeado de Bordes, Densidad de Tablas, Tamaño de Fuente y opciones de Accesibilidad (<em>Reducir animaciones</em> y <em>Bordes de alto contraste</em>), además del botón <strong>Restablecer Apariencia</strong>.</li>
                </ul>

                <h5>10.2 Pestaña Cargos y Materias</h5>
                <p class="small">Permite buscar en vivo, filtrar por categoría (<em>Todos, Docentes, Admins, Obreros</em>), crear nuevas cátedras/cargos validando que no existan duplicados en la misma categoría, y eliminar cargos que no estén en uso (si tiene personal asignado vigente, la integridad referencial bloquea la eliminación).</p>

                <h5>10.3 Pestaña Exportar (6 Formatos Offline)</h5>
                <p>Solo muestra las categorías de personal sobre las que su rol tiene permiso <code>LEER</code> (y requiere permiso <code>EXPORTAR</code>):</p>
                <ul class="small lh-lg">
                    <li><strong>Excel (<code>.XLS</code>) y <code>.CSV</code>:</strong> Listados tabulares protegidos contra <em>CSV/Formula Injection</em> (neutraliza celdas que inicien con <code>=</code>, <code>+</code>, <code>-</code> o <code>@</code>).</li>
                    <li><strong>PDF Imprimible y Word (<code>.DOC</code>):</strong> Formatos con membrete oficial del MPPE y U.E.N. Luis Urdaneta listos para imprimir o editar actas.</li>
                    <li><strong>Imagen (<code>.JPG</code>):</strong> Generada en el navegador con <code>html2canvas.min.js</code> para compartir rápidamente.</li>
                    <li><strong>Copia de Seguridad (<code>.JSON</code>):</strong> Exportación relacional completa de expedientes (cargos, contactos, bancos, dependencias, ubicación geográfica, salud y tallas) lista para restaurarse en otro equipo.</li>
                </ul>

                <h5>10.4 Pestaña Importar y Respaldos</h5>
                <ul class="small lh-lg">
                    <li><strong>Importar CSV de Personal:</strong> Carga masiva en transacción ACID con orden <code>Cédula, Nombres, Apellidos, ID_Cargo, Fecha_Ingreso</code>. Si la cédula ya existe, actualiza nombres, cierra el cargo vigente anterior y asigna el nuevo.</li>
                    <li><strong>Subir Documento a un Trabajador:</strong> Carga directa hacia el expediente de cualquier trabajador activo con la misma validación estricta MIME/extensión del Archivo Digital.</li>
                    <li><strong>Restaurar Copia de Seguridad (<code>.JSON</code>):</strong> Reconstruye trabajadores y todas sus tablas normalizadas 3FN (resolviendo bancos, dependencias, cargos nominales, parroquias y patologías automáticamente).</li>
                </ul>

                <h5>10.5 Pestaña Atajos de Teclado Configurables</h5>
                <p class="small">Puede activar o desactivar todos los atajos o hacer clic en <strong>Cambiar</strong> sobre cualquier fila para grabar su propia combinación (con protección automática ante teclas reservadas del navegador como <code>Ctrl+C</code>, <code>Ctrl+W</code> o <code>F5</code>, y detección de conflictos):</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-3 small">
                        <thead class="table-light">
                            <tr><th>Atajo Base</th><th>Acción</th><th>Atajo Base</th><th>Acción</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><kbd>Ctrl</kbd>+<kbd>K</kbd></td><td>Abrir Buscador Global</td><td><kbd>Alt</kbd>+<kbd>1</kbd> .. <kbd>4</kbd></td><td>Dashboard / Docentes / Admins / Obreros</td></tr>
                            <tr><td><kbd>Alt</kbd>+<kbd>N</kbd></td><td>Abrir ventana "Nuevo" de la página actual</td><td><kbd>Alt</kbd>+<kbd>O</kbd></td><td>Ir a Organigrama</td></tr>
                            <tr><td><kbd>Alt</kbd>+<kbd>T</kbd></td><td>Alternar Tema Claro / Oscuro</td><td><kbd>Alt</kbd>+<kbd>H</kbd></td><td>Ir a Calendario Laboral</td></tr>
                            <tr><td><kbd>Alt</kbd>+<kbd>M</kbd></td><td>Contraer / Expandir Menú Lateral</td><td><kbd>Alt</kbd>+<kbd>A</kbd> / <kbd>C</kbd> / <kbd>D</kbd> / <kbd>S</kbd></td><td>Asistencias / Cronograma / Archivos / Ajustes</td></tr>
                        </tbody>
                    </table>
                </div>

                <?php renderPlaceholderImagen('IMG/manual/10_configuracion.png', 11, 'Centro de Ajustes: Apariencia, Cargos, Exportación y Atajos', 'Capture las pestañas de Apariencia, Exportación o la tabla de Atajos de Teclado dentro de Configuración.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-9')"><i class="bi bi-arrow-left me-1"></i> Capítulo 9</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-11')">Capítulo 11: Usuarios y Roles <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 11 (NUEVO)                                          -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-11">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 11</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-person-badge text-primary me-2"></i>Gestión de Usuarios, Roles y Matriz RBAC Jerárquica</h3>
                <p>El módulo <strong>Usuarios y Roles</strong> (<code>Pages/usuarios_roles.php</code>) es de acceso <strong>exclusivo del SuperAdmin</strong> (doble validación: permiso RBAC sobre la vista y verificación estricta <code>rol_id === 1</code>). Implementa la administración visual completa del subsistema RBAC de 3 niveles exigido por el estándar de ingeniería.</p>

                <h5>11.1 Pestaña Cuentas de Usuario</h5>
                <ol class="lh-lg">
                    <li><strong>Crear Usuario:</strong> Pulse <strong>+ Nuevo Usuario</strong>, defina un nombre de acceso (mínimo 3 caracteres), correo institucional válido, contraseña (mínimo 6 caracteres, almacenada con hash seguro <code>PASSWORD_BCRYPT</code>), el <strong>Rol Asignado</strong> y el estado <em>Cuenta Activa</em>.</li>
                    <li><strong>Editar Usuario:</strong> Permite modificar datos, cambiar el rol asignado, actualizar la contraseña (dejando el campo vacío si desea conservar la clave actual) o bloquear la cuenta desactivando el interruptor <em>Cuenta Activa</em>.</li>
                    <li><strong>Revocación Inmediata de Sesiones:</strong> Si el SuperAdmin bloquea una cuenta, le cambia la contraseña o le modifica el rol, el sistema elimina al instante todos sus registros en <code>sesiones_usuarios</code> para expulsar esa sesión en su siguiente clic.</li>
                    <li><strong>Protecciones contra Auto-Bloqueo:</strong> No es posible desactivar o eliminar la cuenta principal <code>#1</code> (<code>admin</code>) ni la propia sesión activa del administrador que está operando la pantalla.</li>
                </ol>

                <h5>11.2 Pestaña Roles y Permisos (Matriz <code>Módulo → Vista → Permiso</code>)</h5>
                <p>Puede crear roles personalizados (ej.: <em>Coordinador Docente</em>, <em>Secretaria de Archivo</em>) o ajustar los existentes desde el botón <strong>Configurar Permisos</strong>:</p>
                <ul class="lh-lg">
                    <li><strong>Nivel 1 — Bloque / Módulo (<code>r_modulo_rol</code>):</strong> Interruptor general por bloque (<em>Personal, Gestión, Sistema</em>). Al apagar un bloque completo, se desmarcan automáticamente todas las vistas contenidas en él.</li>
                    <li><strong>Nivel 2 y 3 — Pantalla y Acciones (<code>vistas_permiso</code>):</strong> Matriz inteligente donde cada pantalla muestra únicamente las casillas de acciones que tienen sentido en ella (<code>LEER, CREAR, EDITAR, ELIMINAR, EXPORTAR</code>):
                        <ul>
                            <li>Al marcar <code>CREAR</code>, <code>EDITAR</code>, <code>ELIMINAR</code> o <code>EXPORTAR</code> en una vista, el sistema marca automáticamente el permiso padre <code>LEER</code> y habilita su módulo.</li>
                            <li>Al desmarcar <code>LEER</code> en una vista, se desmarcan automáticamente todas las acciones de escritura de esa fila.</li>
                            <li>La vista <code>Usuarios y Roles</code> no se muestra asignable para evitar delegar accidentalmente el control administrativo total a otros roles.</li>
                        </ul>
                    </li>
                    <li><strong>Botones de Selección Rápida:</strong> Use <em>Marcar Todo</em>, <em>Solo Lectura</em>, <em>Limpiar</em> o los botones por bloque (<em>Todo el bloque / Solo ver</em>) para agilizar la configuración.</li>
                    <li><strong>Protección por Integridad Referencial:</strong> Si intenta eliminar un rol que aún tiene usuarios asignados en <code>r_usuario_rol</code>, la base de datos bloquea la operación mediante <code>ON DELETE RESTRICT</code> y el sistema muestra una alerta explicativa.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/11_usuarios_roles.png', 12, 'Módulo Usuarios y Roles con Matriz Jerárquica RBAC', 'Capture la pantalla de Usuarios y Roles o el modal de Configurar Permisos mostrando los bloques y casillas por pantalla.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-10')"><i class="bi bi-arrow-left me-1"></i> Capítulo 10</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-12')">Capítulo 12: Pruebas y Soporte <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 12 (NUEVO - MATRIZ UNERMB Y SOPORTE)                -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-12">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 12</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-clipboard2-check text-primary me-2"></i>Matriz de Pruebas RBAC, Normas Técnicas y Solución de Problemas</h3>
                <p>Este capítulo resume los procedimientos de verificación técnica exigidos por el instructivo de Ingeniería de Software &amp; Bases de Datos (PNF en Informática — UNERMB) junto con la guía de diagnóstico ante mensajes frecuentes del sistema.</p>

                <h5>12.1 Matriz Oficial de Pruebas de Validación (<code>TEST-01</code> a <code>TEST-06</code>)</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>ID</th><th>Componente</th><th>Cómo Probarlo en Vivo en el Sistema</th><th>Resultado Esperado</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>TEST-01</strong></td>
                                <td>Integridad Referencial</td>
                                <td>En <em>Usuarios y Roles → Roles y Permisos</em>, intente eliminar el rol <code>Gestor</code> u <code>Operador</code> mientras tenga un usuario asignado.</td>
                                <td>La restricción <code>ON DELETE RESTRICT</code> bloquea el borrado y el sistema muestra alerta roja sin perder datos.</td>
                            </tr>
                            <tr>
                                <td><strong>TEST-02</strong></td>
                                <td>Atomicidad ACID</td>
                                <td>Simule un fallo a mitad de guardado (ej.: adjuntando en Personal un segundo archivo renombrado a <code>.php</code> o con cédula duplicada).</td>
                                <td>El bloque <code>ROLLBACK</code> revierte la inserción y borra del disco cualquier archivo temporal movido previamente.</td>
                            </tr>
                            <tr>
                                <td><strong>TEST-03</strong></td>
                                <td>Acceso a Módulo</td>
                                <td>Inicie sesión con <code>operador / operador123</code> e intente entrar manualmente por la barra de direcciones a <code>Pages/configuracion.php</code> o <code>Pages/usuarios_roles.php</code>.</td>
                                <td>El menú lateral oculta el bloque <em>Sistema</em> y la URL directa responde con pantalla de bloqueo <strong>HTTP 403 Acceso Denegado</strong>.</td>
                            </tr>
                            <tr>
                                <td><strong>TEST-04</strong></td>
                                <td>Acción en Vista</td>
                                <td>Inicie sesión con <code>gestor / gestor123</code> en <em>Personal</em> o <em>Asistencias</em> (no tiene permiso <code>ELIMINAR</code>).</td>
                                <td>Los botones de papelera/eliminar no aparecen en la UI y cualquier petición POST forzada de borrado recibe rechazo <strong>HTTP 403</strong>.</td>
                            </tr>
                            <tr>
                                <td><strong>TEST-05</strong></td>
                                <td>Inyección SQL</td>
                                <td>Escriba <code>' OR '1'='1</code> en el campo Usuario del login o en el Buscador Global.</td>
                                <td>Las consultas preparadas PDO tratan la cadena como texto literal inofensivo y rechazan el acceso registrando el intento en auditoría.</td>
                            </tr>
                            <tr>
                                <td><strong>TEST-06</strong></td>
                                <td>Auditoría Activa</td>
                                <td>Edite un trabajador o registre una asistencia y luego abra <em>Sistema → Auditoría</em> (<code>historial.php</code>).</td>
                                <td>Aparece inmediatamente la traza cronológica en <code>auditoria_logs</code> con usuario, acción, módulo, fecha y detalle.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h5>12.2 Guía Rápida de Solución de Problemas Frecuentes</h5>
                <div class="accordion shadow-sm" id="accordionManualFAQ">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">Me aparece "Sistema en Uso" en una pestaña del navegador</button></h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">El sistema ya se encuentra abierto en otra pestaña principal del mismo navegador. Cierre la pestaña secundaria con el botón rojo y continúe trabajando en la pestaña original.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">Al iniciar sesión me indica "Sesión expirada o revocada"</button></h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Ocurre si superó las 4 horas continuas sin actividad, si abrió la misma sesión desde otro navegador distinto, si un SuperAdmin bloqueó temporalmente la cuenta o modificó el rol/clave, o si se limpiaron los registros de <code>sesiones_usuarios</code>. Basta con iniciar sesión nuevamente en <code>login.php</code>.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">Un archivo fue rechazado al subirlo</button></h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Verifique que el archivo no supere los <strong>15 MB</strong>, que tenga una extensión permitida (<code>JPG, JPEG, PNG, WEBP, PDF, DOC, DOCX, XLS, XLSX</code>) y que no sea un archivo de otro formato al que simplemente se le cambió el nombre (el servidor inspecciona la cabecera binaria real).</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">No puedo eliminar un cargo o un rol</button></h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Por integridad referencial, no es posible borrar un cargo mientras haya trabajadores asignados a él ni borrar un rol mientras haya cuentas de usuario vinculadas. Reasigne primero a esos trabajadores o usuarios a otro cargo/rol e inténtelo nuevamente.</div>
                        </div>
                    </div>
                </div>

                <h5>12.3 Rutina Recomendada de Respaldo y Mantenimiento</h5>
                <div class="manual-callout callout-success">
                    <ul class="small mb-0 ps-3 lh-lg">
                        <li><strong>Respaldo semanal de nómina:</strong> En <em>Configuración → Exportar</em>, descargue la <strong>Copia de Seguridad (.JSON)</strong> de Todo el Personal.</li>
                        <li><strong>Respaldo completo de archivos y BD:</strong> Copie periódicamente la carpeta física <code>documentos/</code> junto con una exportación de la base de datos <code>crud</code> desde phpMyAdmin hacia un almacenamiento externo institucional.</li>
                    </ul>
                </div>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-11')"><i class="bi bi-arrow-left me-1"></i> Capítulo 11</button>
                    <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-1')"><i class="bi bi-arrow-up-circle me-1"></i> Volver al Capítulo 1</button>
                </div>
            </div>

        </div>
    </div>
</div>

<script>
document.getElementById('manualFiltroIndice')?.addEventListener('input', function(e) {
    const q = e.target.value.toLowerCase().trim();
    document.querySelectorAll('#manualPillsTab .manual-nav-btn').forEach(btn => {
        const targetId = btn.getAttribute('data-bs-target');
        const secTexto = document.querySelector(targetId)?.innerText.toLowerCase() || '';
        const coincide = btn.innerText.toLowerCase().includes(q) || secTexto.includes(q);
        btn.classList.toggle('d-none', q !== '' && !coincide);
    });
});

function irCapituloManual(selectorTab) {
    const btn = document.querySelector(`#manualPillsTab button[data-bs-target="${selectorTab}"]`);
    if (btn && typeof bootstrap !== 'undefined') {
        bootstrap.Tab.getOrCreateInstance(btn).show();
        document.getElementById('manualContentCol')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function imprimirManualCompleto() {
    document.body.classList.add('printing-manual');
    setTimeout(() => {
        window.print();
        setTimeout(() => document.body.classList.remove('printing-manual'), 500);
    }, 200);
}
</script>