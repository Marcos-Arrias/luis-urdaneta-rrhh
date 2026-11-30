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
                        <i class="bi bi-folder2 me-1"></i> Imagen sugerida: <?= htmlspecialchars($rutaRelativa) ?>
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
.manual-img-placeholder { border: 2px dashed var(--bs-border-color); background-color: rgba(var(--bs-primary-rgb), 0.03); min-height: 200px; }
.manual-nav-btn { text-align: left; border-radius: 0.75rem !important; font-weight: 500; font-size: 0.86rem; padding: 0.55rem 0.85rem; transition: all 0.2s ease; }
.manual-nav-btn.active { font-weight: 700; box-shadow: 0 4px 12px rgba(var(--bs-primary-rgb), 0.25); }
.manual-callout { border-left: 4px solid var(--bs-primary); background-color: rgba(var(--bs-primary-rgb), 0.06); border-radius: 0.65rem; padding: 1rem 1.15rem; margin: 1rem 0; }
.manual-callout.callout-warn { border-left-color: var(--bs-warning); background-color: rgba(var(--bs-warning-rgb), 0.1); }
.manual-callout.callout-success { border-left-color: var(--bs-success); background-color: rgba(var(--bs-success-rgb), 0.08); }
.manual-callout.callout-danger { border-left-color: var(--bs-danger); background-color: rgba(var(--bs-danger-rgb), 0.08); }
.manual-callout.callout-info { border-left-color: var(--bs-info); background-color: rgba(var(--bs-info-rgb), 0.09); }
.manual-section h5 { margin-top: 1.6rem; margin-bottom: 0.75rem; font-weight: 700; color: var(--bs-primary); border-bottom: 1px dashed var(--bs-border-color); padding-bottom: 0.35rem; }
.manual-section h6 { margin-top: 1.1rem; font-weight: 700; }
.manual-pager { display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; margin-top: 2rem; padding-top: 1.25rem; border-top: 2px solid var(--bs-border-color); }

@media print {
    #sidebar-wrapper, .navbar-top, #ajustesTab, #manualSidebarCol, .manual-no-print, #tour-card, #qol-draft-toast { display: none !important; }
    #page-content-wrapper, .container-fluid, #manualContentCol { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; overflow: visible !important; }
    body.printing-manual .manual-section { display: block !important; opacity: 1 !important; visibility: visible !important; page-break-after: always; border: none !important; box-shadow: none !important; }
    body.printing-manual .manual-section:last-child { page-break-after: auto; }
}
</style>

<!-- CABECERA DEL CENTRO DE AYUDA -->
<div class="card shadow-sm border-0 mb-4 border-start border-4 border-warning bg-body-tertiary manual-no-print">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center">
            <div class="icon-circle bg-warning-subtle text-warning-emphasis me-3" style="width: 60px; height: 60px;">
                <i class="bi bi-book-half fs-2"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1">Manual Completo de Uso del Sistema</h4>
                <p class="small text-muted mb-0">Guía práctica paso a paso para el personal directivo, administrativo, coordinadores y operadores de la <strong>U.E.N. "Luis Urdaneta"</strong>.</p>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-warning rounded-pill px-3 fw-bold shadow-sm text-dark" onclick="iniciarTutorialManual()">
                <i class="bi bi-play-circle-fill me-1"></i> Iniciar Recorrido Guiado
            </button>
            <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-bold" onclick="imprimirManualCompleto()">
                <i class="bi bi-printer-fill me-1"></i> Imprimir Manual Completo (PDF)
            </button>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-3 fw-bold" onclick="localStorage.removeItem('tutorial_realizado'); alert('La ventana de bienvenida volverá a aparecer la próxima vez que recargue la página o inicie sesión.');">
                <i class="bi bi-arrow-repeat me-1"></i> Reactivar Bienvenida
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
                    <h6 class="fw-bold text-uppercase small text-muted mb-0"><i class="bi bi-list-nested me-1"></i> Contenido (12)</h6>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">Guía</span>
                </div>
                <input type="text" id="manualFiltroIndice" class="form-control form-control-sm mb-3" placeholder="Buscar tema o palabra...">

                <div class="nav flex-column nav-pills gap-1" id="manualPillsTab" role="tablist">
                    <button class="nav-link manual-nav-btn active" data-bs-toggle="pill" data-bs-target="#man-sec-1" type="button"><i class="bi bi-door-open me-2"></i>1. Acceso y Portal Inicial</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-2" type="button"><i class="bi bi-speedometer2 me-2"></i>2. Panel Ejecutivo e Interfaz</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-3" type="button"><i class="bi bi-search me-2"></i>3. Buscador y Filtros</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-4" type="button"><i class="bi bi-people me-2"></i>4. Directorio de Personal</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-5" type="button"><i class="bi bi-person-vcard me-2"></i>5. Expedientes MPPE y Traslados</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-6" type="button"><i class="bi bi-diagram-3 me-2"></i>6. Organigrama Institucional</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-7" type="button"><i class="bi bi-person-check me-2"></i>7. Control de Asistencias</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-8" type="button"><i class="bi bi-calendar3 me-2"></i>8. Horarios y Cronograma</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-9" type="button"><i class="bi bi-folder2-open me-2"></i>9. Archivo Digital</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-10" type="button"><i class="bi bi-clock-history me-2"></i>10. Historial de Movimientos</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-11" type="button"><i class="bi bi-gear me-2"></i>11. Ajustes, Exportar e Importar</button>
                    <button class="nav-link manual-nav-btn" data-bs-toggle="pill" data-bs-target="#man-sec-12" type="button"><i class="bi bi-shield-lock me-2"></i>12. Usuarios, Roles y Ayuda</button>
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
                <h3 class="fw-bold mb-3"><i class="bi bi-door-open text-primary me-2"></i>Cómo Abrir el Sistema, Portal Institucional e Inicio de Sesión</h3>
                <p>El <strong>Portal RRHH de la Unidad Educativa Nacional "Luis Urdaneta"</strong> está pensado para facilitar el trabajo diario de dirección, secretaría, coordinaciones y recepción dentro de la red del plantel, sin necesidad de depender de conexión externa a internet.</p>

                <h5>1.1 Cómo abrir el sistema en su computadora</h5>
                <ul class="lh-lg">
                    <li><strong>Desde el acceso directo o iniciador del escritorio (<code>Launcher</code>):</strong> Haga doble clic sobre el iniciador del portal. El programa preparará el entorno automáticamente y abrirá el navegador web en la página de inicio del liceo.</li>
                    <li><strong>Desde el navegador web:</strong> Si el equipo servidor ya está encendido en la oficina o secretaría, abra el navegador (Chrome, Edge o Firefox) y entre al marcador o dirección local asignada para el sistema.</li>
                </ul>

                <h5>1.2 Qué encontrará en el Portal Institucional (pantalla de bienvenida pública)</h5>
                <p>Antes de iniciar sesión verá la página informativa pública del liceo. Esta portada permite consultar información institucional abierta sin exponer los datos privados de los trabajadores:</p>
                <ul class="lh-lg">
                    <li><strong>Menú superior de navegación:</strong> Permite saltar directamente a <em>Inicio</em>, <em>¿Quiénes Somos?</em>, <em>Reseña Histórica</em>, <em>Nómina en Vivo</em>, <em>Diagnóstico Técnico</em>, <em>Arquitectura</em> y <em>Proyecto UNERMB</em>.</li>
                    <li><strong>Botón de tema Claro / Oscuro (<i class="bi bi-moon-stars-fill"></i>):</strong> Ubicado arriba a la derecha, permite cambiar los colores de lectura a modo claro o modo oscuro al instante.</li>
                    <li><strong>Resumen en vivo del plantel:</strong> En la tarjeta principal y la franja inferior se muestran las cifras generales actualizadas del personal activo (docentes, administrativos y obreros), cátedras registradas, documentos digitalizados y próximos eventos.</li>
                    <li><strong>Botón de acceso:</strong> Haga clic en <strong>Iniciar Sesión</strong> (arriba a la derecha o en el botón central <em>Iniciar Sesión en el Portal RRHH</em>) para ir a la pantalla de acceso administrativo. Si usted ya había iniciado sesión antes en ese navegador, verá el botón verde <strong>Ir al Panel</strong> para regresar directo a su escritorio de trabajo.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/00_portal_publico.png', 1, 'Portada pública del Portal Institucional U.E.N. "Luis Urdaneta"', 'Captura de la página principal pública mostrando la barra de navegación, los indicadores generales y el botón Iniciar Sesión.'); ?>

                <h5>1.3 Cómo iniciar sesión paso a paso</h5>
                <ol class="lh-lg">
                    <li>Haga clic en <strong>Iniciar Sesión</strong> para abrir el formulario de ingreso.</li>
                    <li>En el primer recuadro (<strong>Usuario o Correo</strong>), escriba su nombre de usuario asignado o su correo electrónico institucional.</li>
                    <li>En el segundo recuadro (<strong>Contraseña</strong>), escriba su clave de acceso. Si desea comprobar que la escribió correctamente, pulse el botón del <strong>ojo</strong> (<i class="bi bi-eye"></i>) situado a la derecha del campo para hacer visible el texto temporalmente.</li>
                    <li>Si prefiere trabajar con pantalla oscura o clara desde el comienzo, puede hacer clic en <em>Cambiar tema Claro / Oscuro</em> en la parte inferior de la tarjeta.</li>
                    <li>Pulse el botón <strong>Ingresar al Sistema</strong> (o presione la tecla <kbd>Enter</kbd>). Si necesita regresar a la portada informativa, haga clic en <em>← Volver al Portal Institucional</em>.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/01_login.png', 2, 'Pantalla de Inicio de Sesión', 'Captura del formulario de acceso con los campos Usuario o Correo, Contraseña con botón de ojo y botones de retorno.'); ?>

                <h5>1.4 Perfiles de usuario y permisos según su cargo</h5>
                <p>Cada persona ingresa con su propia cuenta y solo ve las herramientas necesarias para sus funciones. De forma general existen tres tipos de acceso base (y la dirección puede crear perfiles adicionales a medida):</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>Perfil / Rol</th><th>Qué puede hacer en el sistema</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><span class="badge bg-primary">SuperAdmin</span></td><td>Acceso completo a todas las secciones del plantel: personal, expedientes, organigrama, horarios, asistencias, cronograma, archivo digital, historial, ajustes, reportes, copias de seguridad y creación de cuentas de usuario y roles.</td></tr>
                            <tr><td><span class="badge bg-info text-dark">Gestor</span></td><td>Trabajo diario de oficina y coordinación: consulta, registra y edita trabajadores, organiza turnos, controla asistencias, programa cronogramas, sube archivos y descarga reportes, pero no puede borrar registros definitivos ni administrar cuentas de usuario.</td></tr>
                            <tr><td><span class="badge bg-secondary">Operador</span></td><td>Perfil pensado para recepción o portería: ve el resumen principal, registra entradas y salidas diarias en Control de Asistencias y consulta el Cronograma de actividades del día.</td></tr>
                        </tbody>
                    </table>
                </div>

                <h5>1.5 Avisos de seguridad durante su sesión</h5>
                <div class="manual-callout callout-warn">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-exclamation me-1"></i> ¿Por qué el sistema puede pedirle ingresar de nuevo o bloquear una pestaña?</h6>
                    <ul class="small mb-0 ps-3 lh-lg">
                        <li><strong>Aviso "Sistema en Uso":</strong> Para evitar que usted edite un expediente en dos pestañas a la vez y sobrescriba sus propios datos por accidente, solo se permite trabajar en una pestaña principal por navegador. Si abre una segunda pestaña, pulse el botón rojo <em>Cerrar esta pestaña</em> y siga en la primera.</li>
                        <li><strong>Cierre por inactividad:</strong> Si deja el sistema abierto sin usar ninguna pantalla durante 4 horas seguidas, la sesión se cierra por seguridad y deberá escribir su usuario y contraseña otra vez.</li>
                        <li><strong>Cuenta bloqueada o cambio de permisos:</strong> Si un administrador desactiva su cuenta o actualiza sus permisos mientras usted estaba conectado, el sistema cerrará la sesión automáticamente para aplicar los cambios.</li>
                    </ul>
                </div>

                <h5>1.6 Primera visita y Recorrido Guiado</h5>
                <p>La primera vez que entre al sistema aparecerá una ventana de bienvenida invitándole a realizar el <strong>Tour Maestro Completo</strong>. Si pulsa <em>Iniciar Tour Maestro Completo</em>, una tarjeta flotante le llevará paso a paso por las pantallas disponibles para su rol explicando dónde hacer clic. Si ya conoce el sistema, puede pulsar <em>Omitir e ir directo al sistema</em> (siempre podrá volver a iniciarlo desde <strong>Configuración → Tutorial</strong>).</p>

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
                <h3 class="fw-bold mb-3"><i class="bi bi-speedometer2 text-primary me-2"></i>Panel Ejecutivo (Inicio) e Interfaz de Trabajo</h3>
                <p>Al ingresar correctamente llegará al <strong>Panel Ejecutivo RRHH</strong>. Desde aquí podrá ver la situación general del plantel de un solo vistazo y saltar con un clic a las tareas más frecuentes.</p>

                <h5>2.1 Partes de la pantalla de trabajo</h5>
                <ul class="lh-lg">
                    <li><strong>Menú lateral izquierdo:</strong> Muestra únicamente las áreas a las que su rol tiene permiso de acceso, ordenadas en tres grupos: <em>Personal</em>, <em>Gestión</em> y <em>Sistema</em>. La sección donde se encuentra aparece resaltada.</li>
                    <li><strong>Botón para contraer el menú (<i class="bi bi-list"></i>):</strong> En computadoras, haga clic en este botón arriba a la izquierda (o presione <kbd>Alt</kbd>+<kbd>M</kbd>) para encoger el menú a solo íconos y tener más espacio en pantalla. En celulares o tabletas, el mismo botón abre y cierra el menú lateral deslizable.</li>
                    <li><strong>Barra superior:</strong> Incluye el cuadro de búsqueda rápida, el botón de acceso directo a filtros avanzados (<i class="bi bi-sliders"></i>), el ícono de engranaje (<i class="bi bi-gear-fill"></i>) hacia Ajustes (si tiene permiso) y el <strong>botón de su cuenta</strong> arriba a la derecha.</li>
                    <li><strong>Menú de su cuenta:</strong> Al hacer clic sobre su nombre e iniciales arriba a la derecha puede ver su rol actual, encender o apagar el <strong>Modo Oscuro</strong> al instante, ir a <em>Ajustes del Sistema</em> o presionar <strong>Cerrar Sesión</strong> al terminar su jornada.</li>
                </ul>

                <h5>2.2 Qué muestra el Panel Ejecutivo</h5>
                <ol class="lh-lg">
                    <li><strong>Botones rápidos superiores:</strong> Según sus permisos verá accesos directos para ir a <em>Marcar Asistencia</em>, registrar <em>Nuevo Personal</em> (al pulsarlo le pregunta si será Docente, Administrativo u Obrero), <em>Subir Archivo</em> o abrir la ventana de <em>Buscar</em>.</li>
                    <li><strong>Cuatro tarjetas de resumen (KPIs):</strong> Muestran la cantidad de <em>Personal Activo</em> (desglosado por área autorizada), la <em>Asistencia de Hoy</em> (presentes, retardos y ausentes), la cantidad y espacio ocupado del <em>Archivo Digital</em> y los <em>Próximos Eventos</em> agendados.</li>
                    <li><strong>Gráfico circular de Distribución del Personal Activo:</strong> Indica qué porcentaje del plantel activo corresponde a Docentes, Administrativos y Obreros. Puede hacer clic directamente sobre cualquiera de las tres etiquetas de la derecha para ir a ese listado.</li>
                    <li><strong>Barras de Situación Laboral de la Nómina:</strong> Muestran cuántas personas se encuentran en condición <em>Activo</em>, <em>Permiso</em>, <em>Reposo</em>, <em>Jubilado</em> o <em>Inactivo</em>. Arriba a la derecha incluye un enlace rápido hacia el <em>Organigrama</em>.</li>
                    <li><strong>Cumpleañeros del Mes:</strong> Lista los trabajadores activos que cumplen años durante el mes en curso. Quien cumple años hoy aparece resaltado en color rojo con la insignia <code>🎂 ¡Hoy!</code>. Si su rol permite editar personal, al hacer clic sobre el nombre abrirá su ficha directamente.</li>
                    <li><strong>Agenda Próxima y Actividad Reciente:</strong> Muestran las 4 actividades más cercanas del cronograma (haga clic en una para ir a esa fecha) y los últimos 5 movimientos registrados en el sistema.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/02_dashboard.png', 3, 'Panel Ejecutivo RRHH con tarjetas de resumen, gráficos y paneles inferiores', 'Captura completa del Panel Ejecutivo mostrando las tarjetas superiores, gráfico circular, barras laborales y widgets inferiores.'); ?>

                <h5>2.3 Ayudas automáticas para no perder su trabajo</h5>
                <div class="manual-callout callout-success">
                    <h6 class="fw-bold mb-1"><i class="bi bi-pencil-square me-1"></i> Recuperación automática de borradores</h6>
                    <p class="small mb-2">Si comienza a llenar una ventana de registro (por ejemplo, está anotando los datos de un trabajador o una actividad) y cierra la ventana por error haciendo clic afuera, o cambia a otra sección del menú para consultar un dato, <strong>el sistema guarda su borrador temporalmente</strong>.</p>
                    <ul class="small mb-0 ps-3 lh-lg">
                        <li>Verá un aviso amarillo flotante abajo a la derecha con el nombre del formulario y dos botones: <strong>Continuar</strong> (le devuelve exactamente a la pantalla y abre el formulario con lo que llevaba escrito) y <strong>×</strong> (descarta el borrador).</li>
                        <li>Si usted cierra deliberadamente la ventana usando la <code>×</code> superior o guarda el formulario, el borrador se borra automáticamente. Por seguridad, las contraseñas y archivos adjuntos nunca quedan en borrador y deben seleccionarse de nuevo al enviar.</li>
                        <li>Además, en pantallas con varias pestañas (como Configuración o este Manual), el sistema recuerda automáticamente en qué pestaña o capítulo se encontraba al regresar.</li>
                    </ul>
                </div>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-1')"><i class="bi bi-arrow-left me-1"></i> Capítulo 1</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-3')">Capítulo 3: Buscador <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 3                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-3">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 3</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-search text-primary me-2"></i>Buscador Rápido y Búsqueda Avanzada (<kbd>Ctrl</kbd>+<kbd>K</kbd>)</h3>
                <p>No importa en qué pantalla del sistema se encuentre: siempre tendrá disponible en la barra superior un buscador capaz de encontrar información en todo el sistema respetando los permisos de su cuenta.</p>

                <h5>3.1 Búsqueda rápida desde la barra superior</h5>
                <ol class="lh-lg">
                    <li>Haga clic en el cuadro superior <em>"Buscar cédula, nombre, archivo..."</em> o presione <kbd>Ctrl</kbd>+<kbd>K</kbd> en su teclado.</li>
                    <li>Escriba al menos <strong>2 letras o números</strong>. Puede buscar por:
                        <ul>
                            <li>Número de cédula (con o sin <code>V-</code> y con o sin puntos).</li>
                            <li>Nombres o apellidos (en cualquier orden).</li>
                            <li>Cargo, materia, cargo nominal, teléfono, correo, parroquia, municipio, nivel académico o condición de salud.</li>
                            <li>Nombre o código de un documento guardado en el Archivo Digital.</li>
                            <li>Título o participantes de un evento del cronograma, actividad de horario o nota de asistencia.</li>
                        </ul>
                    </li>
                    <li>Sin recargar la página aparecerá una lista desplegable agrupada por categorías. Haga clic sobre el resultado deseado para ir directo a ese expediente, archivo o fecha.</li>
                </ol>

                <h5>3.2 Búsqueda Avanzada con filtros por sección</h5>
                <p>Si desea ver más resultados o filtrar por criterios específicos, presione <kbd>Enter</kbd> dentro de la barra de búsqueda o haga clic en el botón de filtros (<i class="bi bi-sliders"></i>) a la derecha de la barra:</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>Sección elegida</th><th>Filtros adicionales que aparecen</th><th>Qué hace al hacer clic en un resultado</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>Todas las Tablas</strong></td><td>Busca al mismo tiempo en todas las secciones permitidas para su rol.</td><td>Le lleva al módulo correspondiente.</td></tr>
                            <tr><td><strong>Personal / Trabajadores</strong></td><td>Permite filtrar por <em>Tipo de Personal</em> (Docente, Administrativo, Obrero) y por <em>Estado Laboral</em> (Activo, Permiso, Reposo, Inactivo, Jubilado).</td><td>Abre el listado y despliega directamente la ficha de edición de esa persona (si su rol permite editar).</td></tr>
                            <tr><td><strong>Documentos / Archivos</strong></td><td>Permite filtrar por <em>Tipo de Documento</em> (Cédula, Foto, Título, Informe Médico, Reposo, Memorándum, Otro) y por <em>Vinculado a</em> (Institucional, Personal, Cronograma).</td><td>Permite abrir el archivo directamente (<em>Abrir</em>) o ubicarlo en la tabla del Archivo Digital.</td></tr>
                            <tr><td><strong>Control de Asistencias</strong></td><td>Permite filtrar por <em>Estado de Asistencia</em> (Presente, Ausente, Retardo, Falta Justificada) y rango <em>Desde / Hasta Fecha</em>.</td><td>Abre Control de Asistencias en esa fecha exacta.</td></tr>
                            <tr><td><strong>Calendario Laboral</strong></td><td>Permite filtrar por <em>Día de la Semana</em> (Lunes a Domingo).</td><td>Lleva al horario dinámico semanal.</td></tr>
                            <tr><td><strong>Cronograma de Eventos</strong></td><td>Permite filtrar por rango <em>Desde / Hasta Fecha</em>.</td><td>Abre la agenda diaria en la fecha de la actividad.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="manual-callout callout-info">
                    <h6 class="fw-bold mb-1"><i class="bi bi-eye-slash me-1"></i> Resultados privados según su cargo</h6>
                    <p class="small mb-0">El buscador solo muestra datos de las áreas a las que usted tiene acceso autorizado. Por ejemplo, si su usuario solo puede ver <em>Personal Docente</em>, el buscador no mostrará fichas ni documentos privados de trabajadores Administrativos u Obreros.</p>
                </div>

                <?php renderPlaceholderImagen('IMG/manual/03_buscador.png', 4, 'Ventana de Búsqueda Avanzada con filtros desplegados', 'Captura del modal de Búsqueda Avanzada mostrando el selector de sección y los filtros adicionales.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-2')"><i class="bi bi-arrow-left me-1"></i> Capítulo 2</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-4')">Capítulo 4: Directorio de Personal <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 4                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-4">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 4</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-people text-primary me-2"></i>Directorio de Personal (Docente, Administrativo y Obrero)</h3>
                <p>En el bloque <strong>Personal</strong> del menú izquierdo encontrará tres listados independientes: <strong>Personal Docente</strong>, <strong>Personal Administrativo</strong> y <strong>Personal Obrero</strong>. Los tres funcionan de la misma manera cómoda e intuitiva.</p>

                <h5>4.1 Cómo consultar, ordenar y organizar la tabla</h5>
                <ul class="lh-lg">
                    <li><strong>Ordenar columnas:</strong> Haga clic sobre cualquier título de columna (<em>Cédula</em>, <em>Apellidos y Nombres</em>, <em>Materia/Cargo</em>, <em>Contacto</em>, <em>F. Ingreso</em> o <em>Estado</em>) para ordenar la lista de la A a la Z (↑) o de la Z a la A (↓).</li>
                    <li><strong>Mover columnas de lugar:</strong> Si prefiere ver primero el Estado o el Teléfono antes que la Cédula, mantenga presionado el clic sobre el encabezado de una columna y arrástrelo horizontalmente sobre otra para intercambiarlas de posición visual.</li>
                    <li><strong>Cambiar cantidad de filas por página:</strong> En la parte inferior izquierda de la tabla puede elegir ver <strong>15</strong>, <strong>30</strong>, <strong>50</strong> o <strong>Todos</strong> los trabajadores de esa área, y avanzar con los números de página a la derecha.</li>
                    <li><strong>Vista previa rápida de fotos y cédulas:</strong>
                        <ul>
                            <li>Si el trabajador tiene una <strong>Foto Carnet</strong> cargada, verá su foto en miniatura junto al nombre. Al pasar el ratón por encima aparecerá una vista ampliada flotante sin tener que abrir nada.</li>
                            <li>Si tiene una <strong>Cédula escaneada</strong> vinculada, su número de cédula aparecerá en azul con un ícono de carnet (<i class="bi bi-person-vcard"></i>). Al pasar el ratón encima podrá previsualizar la imagen de la cédula al instante.</li>
                        </ul>
                    </li>
                </ul>

                <h5>4.2 Cómo ver el Expediente Digitalizado completo de una persona</h5>
                <ol class="lh-lg">
                    <li>Ubique al trabajador en la tabla y haga clic en el botón de carpeta azul (<i class="bi bi-folder2-open text-primary"></i>) en la columna <strong>Acciones</strong>.</li>
                    <li>Se deslizará un panel lateral derecho de lectura con toda su información ordenada:
                        <ul>
                            <li><strong>Encabezado:</strong> Nombre completo, cédula y edad calculada automáticamente.</li>
                            <li><strong>Archivos Vinculados:</strong> Insignias de colores por cada archivo adjunto (verde para foto, azul para cédula, gris para títulos, informes o actas). Haga clic en cualquiera para abrirlo o descargarlo en una pestaña nueva, o use el enlace <em>Ir a Archivos →</em>.</li>
                            <li><strong>Datos Laborales MPPE:</strong> Cargo nominal, código de cargo, dependencia, código de dependencia, turno, horas semanales, fecha de ingreso al MPPE y años de servicio calculados automáticamente.</li>
                            <li><strong>Datos Personales y Residencia:</strong> Estado civil, cantidad de hijos, etnia, nivel académico, correo, dirección, municipio/parroquia y centro de votación.</li>
                            <li><strong>Salud, Dotación y Nómina:</strong> Tipo de sangre, patologías/alergias/condiciones, medicamentos permanentes, tallas (camisa, pantalón, calzado), banco nómina y número de cuenta.</li>
                        </ul>
                    </li>
                </ol>

                <h5>4.3 Editar o eliminar un trabajador individual</h5>
                <ul class="lh-lg">
                    <li>Haga clic en el botón de tres puntos (<i class="bi bi-three-dots-vertical"></i>) junto al ícono de carpeta y elija <strong>Editar datos</strong> para modificar cualquier campo o adjuntar nuevos archivos.</li>
                    <li>Si su perfil cuenta con autorización para eliminar, también verá la opción <strong>Eliminar</strong>. Al confirmar, el registro sale del directorio pero <strong>sus documentos digitales se conservan a salvo</strong> dentro del Archivo Digital para no perder respaldos históricos.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/04_personal_lista.png', 5, 'Listado de Personal con vistas previas, barra masiva y expediente lateral', 'Captura de una pantalla de Personal mostrando miniaturas, menú de acciones y el panel lateral del Expediente Digitalizado.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-3')"><i class="bi bi-arrow-left me-1"></i> Capítulo 3</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-5')">Capítulo 5: Expedientes y Traslados <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 5                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-5">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 5</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>Registro de Expedientes MPPE, Carga Múltiple y Traslados</h3>

                <h5>5.1 Cómo registrar un nuevo trabajador (o editar su ficha)</h5>
                <p>Pulse el botón azul superior <strong>+ Nuevo Docente / Admin / Obrero</strong> (o use <kbd>Alt</kbd>+<kbd>N</kbd>). El formulario se divide en cuatro zonas claras:</p>

                <h6>Paso 1: Identificación Básica (obligatorio)</h6>
                <ol class="lh-lg">
                    <li>Escriba la <strong>Cédula</strong> (no puede repetirse con otro trabajador ya registrado), <strong>Nombres</strong>, <strong>Apellidos</strong> y <strong>Teléfono Móvil</strong>.</li>
                    <li>Seleccione la <strong>Materia Asignada / Cargo Principal / Área de Mantenimiento</strong>.
                        <br><small class="text-muted"><em>¿No aparece el cargo o materia que necesita?</em> Si tiene permiso, haga clic en el botón verde <strong>+</strong> justo al lado del selector, escriba el nombre del nuevo cargo, una descripción opcional y pulse <em>Guardar y Seleccionar</em>: se agregará sin cerrar su formulario.</small>
                    </li>
                    <li>Indique la <strong>F. Ingreso Institución</strong> y el <strong>Estado Laboral</strong> (<em>Activo, Inactivo, Permiso, Reposo o Jubilado</em>).</li>
                </ol>

                <h6>Paso 2: Panel Amarillo — Subir Documentos Nuevos</h6>
                <ol class="lh-lg">
                    <li>Arrastre uno o varios archivos desde su computadora dentro del recuadro punteado amarillo, o haga clic en <strong>Elegir Múltiples Archivos...</strong></li>
                    <li>Formatos permitidos: imágenes (<code>JPG, JPEG, PNG, WEBP</code>), <code>PDF</code>, Word (<code>DOC, DOCX</code>) y Excel (<code>XLS, XLSX</code>), de hasta <strong>15 MB</strong> por archivo.</li>
                    <li>Cada archivo aparecerá en una lista con su nombre, peso y un selector <strong>obligatorio</strong> donde debe indicar qué documento es:
                        <em>FOT (Foto Tipo Carnet)</em>, <em>CED (Cédula Escaneada)</em>, <em>TIT (Título / Certificado)</em>, <em>MED (Informe Médico)</em>, <em>SOP (Justificación / Reposo)</em>, <em>MEM (Memorándum / Acta)</em> u <em>OTR (Otro Documento)</em>.</li>
                    <li>Si se equivocó de archivo, pulse la <strong>×</strong> roja de esa fila para quitarlo de la cola antes de guardar. Puede minimizar este panel con el botón <em>Minimizar</em> si desea más espacio.</li>
                </ol>

                <h6>Paso 3: Panel Azul — Usar Documentos Guardados</h6>
                <p class="small">Si un documento ya fue subido anteriormente al Archivo Digital (por ejemplo, un acta institucional donde participan varios docentes), haga clic sobre la pestaña vertical azul <strong>Documentos Guardados</strong> para expandirla. Verá los 5 archivos más recientes y los ya vinculados; use el buscador interno o pulse <em>Ver todos</em> y marque o desmarque las casillas correspondientes.</p>

                <h6>Paso 4: Ficha Completa de Datos MPPE (opcional, desplegable)</h6>
                <p>Haga clic en el botón <strong>Ficha Completa de Datos MPPE</strong> para desplegar las tres tarjetas detalladas:</p>
                <ul class="lh-lg">
                    <li><strong>Datos Ministeriales (MPPE):</strong> F. Ingreso MPPE, Cargo Nominal, Cód. Cargo, Turno (<em>Mañana, Tarde, Completo, Integral, Nocturno</em>), Horas Semanales, Dependencia y Cód. Dependencia.</li>
                    <li><strong>Datos Personales y Residencia:</strong> F. Nacimiento, Etnia, Estado Civil, N° Hijos, Nivel Académico, Correo Electrónico, Municipio, Parroquia, Dirección de Habitación y Centro de Votación.</li>
                    <li><strong>Salud, Dotación y Nómina:</strong> Tipo de Sangre, Patologías, Medicamentos, Alergias, Condiciones Especiales (si necesita anotar varios ítems en cualquiera de estos campos, sepárelos por comas, por ejemplo: <code>Losartán 50mg, Metformina 850mg</code>), Talla Camisa, Talla Pantalón, N° Calzado, Banco Nómina y N° Cuenta Bancaria (20 dígitos).</li>
                </ul>
                <p>Al finalizar, pulse <strong>Guardar Expediente y Archivos</strong>.</p>

                <?php renderPlaceholderImagen('IMG/manual/05_personal_formulario.png', 6, 'Formulario de Expediente MPPE con paneles de documentos nuevos y guardados', 'Captura del modal completo mostrando la sección básica, la cola amarilla de archivos con sus selectores y la ficha MPPE desplegada.'); ?>

                <h5>5.2 Cómo cambiar a una o varias personas entre Docente, Administrativo u Obrero</h5>
                <p>Si un docente pasa a cumplir funciones directivas/administrativas, o necesita reubicar varias personas de un área a otra:</p>
                <ol class="lh-lg">
                    <li>Marque la casilla cuadrada a la izquierda de cada trabajador que desea trasladar (o la casilla del encabezado para seleccionar toda la página).</li>
                    <li>En la parte inferior aparecerá la <strong>barra negra flotante</strong> indicando cuántos trabajadores están seleccionados.</li>
                    <li>Pulse el botón celeste <strong>Cambiar Tipo de Personal</strong>.</li>
                    <li>Elija el <strong>1. Nuevo Tipo de Personal</strong> (Docente, Administrativo u Obrero) y luego el <strong>2. Cargo / Área en el Nuevo Tipo</strong>.</li>
                    <li>Pulse <strong>Confirmar Cambio de Tipo</strong>. El sistema trasladará los expedientes conservando su historial de cargo anterior y le mostrará un botón directo para ir al listado de la nueva categoría.</li>
                </ol>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-4')"><i class="bi bi-arrow-left me-1"></i> Capítulo 4</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-6')">Capítulo 6: Organigrama <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 6                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-6">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 6</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-diagram-3 text-primary me-2"></i>Organigrama Institucional Interactivo</h3>
                <p>En el apartado <strong>Organigrama</strong> puede construir, visualizar y descargar la estructura jerárquica del plantel. Si su rol solo tiene acceso a ciertas categorías de personal (por ejemplo, solo Docentes), verá y gestionará únicamente las tarjetas de su área autorizada.</p>

                <h5>6.1 Cómo moverse dentro del gráfico</h5>
                <ul class="lh-lg">
                    <li><strong>Acercar y alejar (Zoom):</strong> Gire la rueda del ratón sobre el lienzo o utilice los botones <strong>+</strong> y <strong>−</strong> abajo a la derecha. El botón superior de pantalla completa (<i class="bi bi-fullscreen"></i>) centra el esquema y restablece el zoom original.</li>
                    <li><strong>Desplazarse:</strong> Haga clic y arrastre sobre cualquier espacio vacío del lienzo para mover el organigrama hacia cualquier lado.</li>
                    <li><strong>Buscar un trabajador en el diagrama:</strong> Use la barra <em>"Buscar nombre, cargo o cédula..."</em> arriba a la derecha del lienzo. Las tarjetas coincidentes se iluminarán con un borde dorado; presione <kbd>Enter</kbd> para centrar automáticamente la primera coincidencia.</li>
                    <li><strong>Expandir o contraer ramas:</strong> Al pasar el ratón sobre una tarjeta puede usar los controles de rama para ocultar o desplegar temporalmente a los subordinados de esa área.</li>
                </ul>

                <h5>6.2 Cómo agregar personal y reasignar jefes</h5>
                <ol class="lh-lg">
                    <li><strong>Incorporar un trabajador:</strong> Pulse el botón verde <strong>+ Añadir Personal</strong>, seleccione a un trabajador activo de la lista 1, elija su <strong>Jefe Inmediato</strong> en la lista 2 (o déjelo como <em>Ninguno</em> si es máxima autoridad) y pulse <strong>Añadir al Árbol</strong>. Si el trabajador tiene foto carnet aparecerá su fotografía; si no, se mostrará un círculo de color con sus iniciales.</li>
                    <li><strong>Reasignar jefe arrastrando (Drag &amp; Drop):</strong> Si su rol permite editar el organigrama, haga clic sobre la tarjeta de un trabajador, arrástrela encima de su nuevo jefe y suéltela cuando el borde se marque en verde punteado.</li>
                    <li><strong>Menú al hacer clic en una tarjeta:</strong> Al dar clic sencillo sobre cualquier trabajador se abre el menú <em>Opciones del Empleado</em>:
                        <ul>
                            <li><strong>Ver Detalles:</strong> Muestra la ficha rápida del trabajador con pestañas desplegables (datos principales y datos adicionales).</li>
                            <li><strong>Cambiar de Jefe:</strong> Permite elegir un nuevo supervisor desde una lista desplegable (el sistema impide asignar como jefe a un subordinado de la misma rama).</li>
                            <li><strong>Editar en Personal:</strong> Le lleva directo al formulario completo de ese trabajador si necesita actualizar su expediente.</li>
                            <li><strong>Quitar del Organigrama:</strong> Retira la tarjeta del gráfico (sin borrar al trabajador del directorio de Personal). Si quitó a un jefe intermedio, las personas que dependían de él pasan automáticamente al supervisor superior.</li>
                        </ul>
                    </li>
                </ol>

                <div class="manual-callout callout-danger">
                    <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Muy importante: recuerde pulsar "Guardar Cambios"</h6>
                    <p class="small mb-0">Mientras realiza cambios en el diagrama, estos se ven al instante en su pantalla pero aún no se confirman hasta que presione el botón superior <strong>Guardar Cambios</strong>. Cuando haya modificaciones pendientes, ese botón se pondrá <strong>rojo y parpadeará</strong> (<em>¡Guardar Cambios!</em>) y el navegador le avisará si intenta salir de la página sin guardar.</p>
                </div>

                <h5>6.3 Cambiar apariencia del gráfico y exportarlo (PNG, PDF o JPG)</h5>
                <p>Pulse el botón <strong>Vista y Exportar</strong> para abrir la ventana de opciones:</p>
                <ul class="lh-lg">
                    <li><strong>1. Opciones Visuales:</strong> Active <em>Modo Blanco y Negro</em> si va a imprimir en impresora monocromática o presentar un informe formal, y/o active <em>Ocultar Fotos</em> para ver tarjetas más compactas.</li>
                    <li><strong>2. Distribución:</strong> Alterne entre <em>Mixto (Automático)</em>, <em>Vertical (De arriba hacia abajo)</em> u <em>Horizontal (De izquierda a derecha)</em>.</li>
                    <li><strong>3. Guardar Documento:</strong> Si tiene permiso de exportación, elija <strong>Imagen PNG</strong>, <strong>Imprimir / PDF</strong> (prepara automáticamente una vista apaisada limpia sin botones auxiliares) o <strong>Imagen JPG</strong>.</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/06_organigrama.png', 7, 'Organigrama Institucional y menú de Vista y Exportar', 'Captura del árbol jerárquico con sus tarjetas y la ventana de Vista y Exportar abierta.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-5')"><i class="bi bi-arrow-left me-1"></i> Capítulo 5</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-7')">Capítulo 7: Asistencias <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 7                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-7">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 7</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-person-check text-primary me-2"></i>Control Diario de Asistencias y Jornada Laboral</h3>
                <p>El módulo <strong>Control de Asistencias</strong> está diseñado tanto para el registro ágil en recepción al llegar y salir el personal como para el control administrativo de retardos, permisos, reposos e inasistencias.</p>

                <h5>7.1 Cómo usar la Barra Verde de Asistencia Rápida por Cédula</h5>
                <ol class="lh-lg">
                    <li>Ubique la barra verde en la parte superior. Escriba el número de cédula del trabajador (acepta dígitos solos o con <code>V-</code> y puntos); mientras escribe aparecerá una lista de sugerencias con nombre y categoría.</li>
                    <li>Presione <kbd>Enter</kbd> o haga clic en <strong>Marcar Presente</strong>:
                        <ul>
                            <li><strong>Primera vez en el día:</strong> Registra la <strong>Hora de Entrada</strong> actual y marca al trabajador como <em>Presente</em>.</li>
                            <li><strong>Segunda vez en el día:</strong> Registra su <strong>Hora de Salida</strong> y cierra su jornada del día.</li>
                            <li><strong>Corrección de ausencia automática:</strong> Si el trabajador ya había sido marcado como <em>Ausente (Auto)</em> y luego marca su cédula, el sistema corrige el estado a <em>Presente</em> con su hora de entrada.</li>
                            <li><strong>Tercera vez:</strong> Muestra un aviso informativo indicando que esa persona ya completó tanto su entrada como su salida hoy.</li>
                        </ul>
                    </li>
                </ol>

                <h5>7.2 Consultar otras fechas, semáforo semanal e indicadores</h5>
                <ul class="lh-lg">
                    <li><strong>Navegador de fechas:</strong> Use los botones <em>Anterior</em>, <em>Hoy</em>, <em>Siguiente</em> o el selector de calendario para revisar cualquier día pasado o futuro.</li>
                    <li><strong>Tarjetas semáforo de 7 días:</strong> Muestran los 3 días previos, el día seleccionado y los 3 días siguientes. Debajo de cada fecha verá puntos de colores que resumen la situación del día: 🟢 <em>Presentes</em>, 🟡 <em>Retardos</em>, 🔵 <em>Faltas Justificadas</em> y 🔴 <em>Ausencias</em>.</li>
                    <li><strong>Cuatro tarjetas de resumen (KPIs):</strong> Contabilizan en tiempo real el total del día consultado: <em>Personal Presente</em>, <em>Faltas Justificadas</em>, <em>Llegadas Tardías</em> y <em>Ausencias / Inasist.</em></li>
                </ul>

                <h5>7.3 Reportar una novedad manual (Retardo, Justificado o Ausencia)</h5>
                <ol class="lh-lg">
                    <li>Pulse el botón <strong>Reportar Novedad Manual</strong> arriba a la derecha.</li>
                    <li>Seleccione la <strong>Fecha</strong>, el <strong>Tipo de Personal</strong> y luego a la <strong>Persona</strong>.</li>
                    <li><em>Aviso inteligente antiduplicados:</em> Si esa persona ya tiene un registro en esa fecha, aparecerá una franja amarilla avisándole y cargando sus datos actuales para que simplemente los actualice sin duplicar filas.</li>
                    <li>Opcionalmente indique <em>Hora Entrada</em> y <em>Hora Salida</em>, escoja el <strong>Estado Reportado</strong> (<em>Presente, Ausente, Falta Justificada / Permiso o Llegada con Retardo</em>), escriba el motivo en <strong>Observaciones</strong> y pulse <strong>Guardar Registro</strong>.</li>
                    <li>En la tabla también puede usar el lápiz amarillo para corregir un registro existente o la papelera roja para eliminarlo (si su rol tiene permiso).</li>
                </ol>

                <h5>7.4 Configurar la Jornada Laboral y el Cierre Automático</h5>
                <p>Debajo del título principal verá el horario oficial configurado (por ejemplo, <em>07:00 AM – 06:00 PM</em>), los días activos, si la jornada está <em>Por iniciar</em>, <em>En curso</em> o <em>Finalizada</em> y un reloj en vivo.</p>
                <ol class="lh-lg">
                    <li>Pulse <strong>Editar Jornada</strong> para abrir la ventana de configuración.</li>
                    <li>Defina la <strong>Hora de Inicio</strong> y la <strong>Hora de Fin (Cierre)</strong> (la hora de fin debe ser posterior al inicio).</li>
                    <li>En los <strong>7 cuadros de días</strong> (<code>LUN</code> a <code>DOM</code>), haga clic para encender en azul los días en que labora el plantel (o use los botones rápidos: <em>Lunes a Viernes, Lunes a Sábado, Toda la semana, Limpiar</em>) y pulse <strong>Guardar Configuración de Jornada</strong>.</li>
                    <li><strong>¿Qué ocurre al terminar la jornada?</strong> En los días marcados en azul, al llegar la hora de cierre el sistema cierra automáticamente las salidas pendientes que quedaron abiertas y marca como <em>Ausente</em> (con etiqueta <code>Auto</code>) a todo trabajador activo que no haya registrado asistencia ese día.</li>
                    <li><strong>Botón "Cerrar Jornada Ahora":</strong> Si en una jornada especial (o un sábado extraordinario) necesita cerrar manualmente antes de la hora habitual, pulse este botón rojo para ejecutar el cierre inmediato del día consultado.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/07_asistencias.png', 8, 'Control de Asistencias con barra rápida, semáforo semanal y cierre de jornada', 'Captura de Control de Asistencias mostrando el reloj, la barra verde de cédula, las 7 tarjetas semáforo, los 4 KPIs y el botón Editar Jornada.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-6')"><i class="bi bi-arrow-left me-1"></i> Capítulo 6</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-8')">Capítulo 8: Horarios y Cronograma <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 8                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-8">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 8</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-calendar3 text-primary me-2"></i>Calendario Laboral (Turnos) y Cronograma Institucional</h3>

                <h5>8.1 Calendario Laboral — Horario Dinámico Semanal</h5>
                <p>El módulo <strong>Calendario Laboral</strong> organiza los turnos recurrentes de la semana en 7 columnas (<em>Lunes</em> a <em>Domingo</em>), ordenados por hora de inicio:</p>
                <ol class="lh-lg">
                    <li><strong>Asignar un turno:</strong> Pulse <strong>+ Asignar Turno</strong>, elija al trabajador activo, el día de la semana, la hora de entrada y salida (la salida debe ser posterior a la entrada), el nombre de la actividad o cátedra y un color identificador (<em>Azul, Verde, Rojo, Amarillo o Gris</em>).</li>
                    <li><strong>Tarjetas agrupadas por horario:</strong> Si varios trabajadores coinciden el mismo día y en la misma franja horaria, aparecerán agrupados en una sola tarjeta con el contador de personas (<i class="bi bi-people-fill"></i>) y las primeras insignias de nombre.</li>
                    <li><strong>Ver, editar o eliminar turnos del bloque:</strong> Haga clic sobre cualquier tarjeta de turno para abrir la ventana <em>Personal Asignado</em>. Allí verá la lista completa de empleados en ese horario y los botones para editar o quitar a cada uno.</li>
                </ol>

                <h5>8.2 Cronograma Institucional — Agenda de Actividades y Roles</h5>
                <p>El módulo <strong>Cronograma</strong> sirve para planificar consejos técnicos docentes, reuniones, jornadas de entrega de recaudos, actos o mantenimientos en fechas concretas:</p>
                <ol class="lh-lg">
                    <li><strong>Consultar fechas:</strong> Use los botones <em>Anterior / Hoy / Siguiente</em>, el selector <em>Ir a Fecha</em> o la tira de 7 días (muestra cuántos eventos hay cada día o <em>Libre</em>). En el panel derecho <strong>Próximas Actividades</strong> verá un resumen rápido de los siguientes eventos del plantel; haga clic en cualquiera para saltar a su día.</li>
                    <li><strong>Programar una actividad:</strong> Pulse <strong>+ Nueva Actividad</strong> e indique el <em>Título</em>, <em>Fecha</em>, <em>Hora Inicio</em>, <em>Hora Fin</em> y la <em>Descripción / Notas</em> (lugar, puntos a tratar o indicaciones).</li>
                    <li><strong>Convocar participantes y asignar rol individual:</strong>
                        <ul>
                            <li>En la columna izquierda (<em>1. Seleccionar Trabajadores</em>), busque por nombre, cédula, cargo o filtre por área (<em>Docente, Administrativo, Obrero</em>) y haga clic en <strong>+ Agregar</strong> junto a cada participante.</li>
                            <li>Antes o después de agregarlos, puede elegir el rol que cumplirá cada persona en esa actividad (<em>Organizador, Ponente, Asistente, Apoyo</em> o cualquier rol personalizado) desde el selector individual de la columna derecha (<em>2. Convocados al Evento</em>).</li>
                            <li><strong>Crear un Rol Rápido:</strong> Si necesita un papel específico (por ejemplo, <em>Moderador</em>, <em>Relator</em> o <em>Logística</em>), pulse <strong>+ Rol Rápido</strong>, escriba el nombre, escoja un color de insignia y pulse <em>Guardar y Usar Rol</em>. Desde esa misma ventanita también puede eliminar roles personalizados que no estén asignados a ningún evento.</li>
                        </ul>
                    </li>
                    <li><strong>Documentos de la actividad:</strong> Si una actividad tiene actas o circulares asociadas desde el Archivo Digital, sus enlaces aparecerán directamente al pie de la tarjeta del evento para abrirlos al instante.</li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/08_horarios_cronograma.png', 9, 'Calendario Laboral semanal y selector de participantes en Cronograma', 'Captura del Horario Dinámico por columnas o del modal de Cronograma mostrando la lista izquierda de trabajadores y la columna derecha con roles individuales.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-7')"><i class="bi bi-arrow-left me-1"></i> Capítulo 7</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-9')">Capítulo 9: Archivo Digital <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 9                                                   -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-9">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 9</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-folder2-open text-primary me-2"></i>Archivo Digital y Resguardo de Documentos</h3>
                <p>El módulo <strong>Archivo Digital</strong> reúne en un solo lugar los documentos institucionales generales (circulares, actas, memorándums) y los recaudos digitales vinculados a trabajadores, eventos o asistencias, resguardados contra accesos no autorizados.</p>

                <h5>9.1 Indicadores superiores y seguridad de sus archivos</h5>
                <ul class="lh-lg">
                    <li><strong>Total Documentos y Espacio Utilizado:</strong> Muestran cuántos archivos autorizados para su rol existen y cuánto espacio ocupan en MB.</li>
                    <li><strong>Seguridad de Archivos:</strong> Indica cuántos documentos están protegidos (insignia azul <strong>AES-256</strong>) e íntegros (insignia verde <strong>Verificado</strong>).</li>
                    <li><strong>Botón "Cifrar Almacenamiento":</strong> Si alguna vez aparecen archivos con etiqueta amarilla <em>Sin Cifrar</em> (por ejemplo, tras migrar archivos antiguos), el administrador puede pulsar este botón y confirmar para protegerlos todos de una sola vez. Los usuarios autorizados seguirán abriendo fotos y PDFs con normalidad dentro del sistema.</li>
                </ul>

                <h5>9.2 Cómo subir un documento</h5>
                <ol class="lh-lg">
                    <li>Pulse el botón azul <strong>+ Subir Documento</strong>.</li>
                    <li>Seleccione el archivo desde su equipo (<code>JPG, JPEG, PNG, WEBP, PDF, DOC, DOCX, XLS, XLSX</code>, máx. 15 MB).</li>
                    <li>Elija el <strong>Tipo de Documento</strong> (<em>Cédula, Foto Carnet, Título, Informe Médico, Reposo, Memorándum u Otro</em>).</li>
                    <li>Indique <strong>¿A quién pertenece este archivo?</strong>:
                        <ul>
                            <li><em>Documento General de la Institución</em> (visible en el archivo general para personal autorizado).</li>
                            <li><em>A un Trabajador</em> (use el buscador inteligente por categoría, cédula, nombre o cargo para elegir a la persona).</li>
                            <li><em>A una Actividad o Evento</em> (elija el evento de la lista del cronograma).</li>
                        </ul>
                    </li>
                    <li>Escriba una observación opcional y pulse <strong>Guardar y Cifrar Documento</strong>.</li>
                </ol>

                <h5>9.3 Buscar, previsualizar, descargar y asociar a más registros</h5>
                <ul class="lh-lg">
                    <li><strong>Filtros combinados y paginación:</strong> Filtre al instante escribiendo en el buscador, escogiendo el <em>Tipo</em> o seleccionando la <em>Pertenencia</em> (Generales, Trabajadores o Eventos). Abajo puede elegir ver <strong>10</strong>, <strong>25</strong>, <strong>50</strong> o <strong>Todos</strong> por página.</li>
                    <li><strong>Ver Documento (<i class="bi bi-eye-fill text-info"></i>):</strong> Para fotos y documentos PDF, abre una ventana amplia de lectura directa sin necesidad de descargar nada.</li>
                    <li><strong>Descargar (<i class="bi bi-download text-primary"></i>):</strong> Descarga una copia del archivo en su computadora con su nombre original.</li>
                    <li><strong>Asociar (<i class="bi bi-link-45deg text-success"></i>):</strong> Permite enlazar un documento que ya existe a otro trabajador, a un evento o marcarlo como general <strong>sin volver a subir el archivo ni ocupar doble espacio</strong>.</li>
                    <li><strong>Eliminar (<i class="bi bi-trash text-danger"></i>):</strong> Borra permanentemente el documento y sus enlaces (solo disponible para perfiles autorizados).</li>
                </ul>

                <?php renderPlaceholderImagen('IMG/manual/09_archivo_digital.png', 10, 'Archivo Digital con indicadores de protección, filtros y acciones', 'Captura de la tabla de Archivo Digital mostrando los 3 cuadros superiores, filtros, insignias de vínculo, etiquetas de verificación y botones.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-8')"><i class="bi bi-arrow-left me-1"></i> Capítulo 8</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-10')">Capítulo 10: Historial <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 10                                                  -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-10">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 10</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Historial de Movimientos (Auditoría)</h3>
                <p>El módulo <strong>Auditoría</strong> (en el bloque <em>Sistema</em> del menú lateral) ofrece a la dirección un registro cronológico claro de las <strong>últimas 50 acciones importantes</strong> ocurridas dentro del sistema, para saber quién realizó cada cambio y en qué momento exacto.</p>

                <h5>10.1 Cómo leer la línea de tiempo</h5>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr><th>Etiqueta</th><th>Color</th><th>Qué movimientos agrupa</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><strong>CREAR</strong></td><td><span class="badge bg-success">Verde</span></td><td>Registros nuevos de personal, cargos, turnos, eventos, roles rápidos, subida de archivos, cargas CSV y nuevas cuentas de usuario.</td></tr>
                            <tr><td><strong>ACTUALIZAR</strong></td><td><span class="badge bg-warning text-dark">Amarillo</span></td><td>Ediciones de expedientes, traslados entre áreas, cambios en el organigrama, asociación de documentos, cierres de jornada, restauraciones y cambios de permisos.</td></tr>
                            <tr><td><strong>ELIMINAR</strong></td><td><span class="badge bg-danger">Rojo</span></td><td>Eliminación individual o masiva de personal, documentos, cargos, turnos, actividades o cuentas de usuario.</td></tr>
                            <tr><td><strong>LOGIN</strong></td><td><span class="badge bg-info text-dark">Azul</span></td><td>Entradas exitosas al sistema, cierres de sesión manuales e intentos fallidos de acceso.</td></tr>
                            <tr><td><strong>EXPORTAR</strong></td><td><span class="badge bg-primary">Azul intenso</span></td><td>Generación y descarga de listados en Excel, PDF, Word, Imagen, CSV o copia de seguridad JSON.</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0">Cada tarjeta muestra la fecha y hora exacta arriba a la derecha, una descripción clara de lo sucedido y el nombre del usuario que ejecutó la acción abajo a la izquierda.</p>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-9')"><i class="bi bi-arrow-left me-1"></i> Capítulo 9</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-11')">Capítulo 11: Ajustes y Reportes <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 11                                                  -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-11">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 11</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-gear text-primary me-2"></i>Configuración: Apariencia, Cargos, Reportes, Importación y Atajos</h3>
                <p>En <strong>Configuración</strong> encontrará seis pestañas organizadas. Las herramientas visibles dependen de los permisos de su rol.</p>

                <h5>11.1 Pestaña Apariencia (personalice el aspecto a su gusto)</h5>
                <p>Todos los cambios visuales se guardan automáticamente en su navegador para su comodidad, sin afectar cómo ven el sistema otros compañeros en otras computadoras:</p>
                <ul class="lh-lg">
                    <li><strong>Temas Rápidos (1 Clic):</strong> Despliegue la tarjeta superior izquierda para aplicar al instante una combinación completa: <em>Institucional Clásico, Noche Ejecutiva, Bosque Esmeralda, Minimalista 2D</em> o <em>Carmesí Académico</em>.</li>
                    <li><strong>Fondo de Pantalla:</strong> Despliegue la tarjeta superior derecha, seleccione una imagen desde su computadora y ajuste la barra de <em>Oscurecimiento</em> (<code>0%</code> a <code>80%</code>) para que las tarjetas sigan leyéndose con claridad. Puede quitar la imagen en cualquier momento con <em>Quitar</em>.</li>
                    <li><strong>Ajustes individuales:</strong> Tema Visual (<em>Modo Claro / Modo Oscuro</em>), Color del Menú (+ selector de color libre), Color de Acento (+ selector libre), Estilo de Contenedores (<em>Relieve 3D, Plano 2D o Cristal</em>), Fondo Ambiental (<em>Sólido, Degradado, Malla de Puntos o Cuadrícula</em>), Forma de Botones, Barra Superior, Indicador del Menú, Fuente del Sistema (5 estilos), Redondeado de Bordes, Densidad de Tablas (<em>Compacta, Normal, Relajada</em>) y Tamaño de Fuente.</li>
                    <li><strong>Accesibilidad y Restablecer:</strong> Puede activar <em>Reducir animaciones</em> y <em>Bordes de alto contraste</em> para facilitar la lectura, o pulsar <strong>Restablecer Apariencia</strong> para volver al diseño original de fábrica.</li>
                </ul>

                <h5>11.2 Pestaña Cargos y Materias</h5>
                <p class="small">Permite administrar el catálogo de cátedras y funciones del plantel. Use el buscador y los botones de filtro (<em>Todos, Docentes, Admins, Obreros</em>), pulse <strong>+ Nuevo Cargo</strong> para agregar una especialidad o función nueva, y revise en la columna <em>Personal Asignado</em> cuántas personas lo ocupan actualmente (si un cargo tiene personal asignado vigente, el sistema impide borrarlo para evitar dejar expedientes huérfanos).</p>

                <h5>11.3 Pestaña Exportar (6 formatos listos para usar)</h5>
                <ol class="lh-lg">
                    <li>En el paso <strong>1. Filtrar Personal</strong>, elija si desea descargar todo el personal autorizado o solamente Docentes, Administrativos u Obreros.</li>
                    <li>En el paso <strong>2. Selecciona el Formato de Salida</strong>, elija según su necesidad:
                        <ul>
                            <li><strong>Excel (.XLS):</strong> Planilla completa con cédula, nombre, tipo, cargo, cargo nominal, código, teléfono, fechas de ingreso y estado.</li>
                            <li><strong>PDF Imprimible:</strong> Documento formal con membrete del MPPE y U.E.N. Luis Urdaneta listo para imprimir o guardar como PDF desde el navegador.</li>
                            <li><strong>Word (.DOC):</strong> Documento editable con la ficha resumida de cada trabajador, práctico para actas o memorándums.</li>
                            <li><strong>Imagen (JPG):</strong> Convierte el directorio resumido en una imagen descargable ideal para enviar por mensajería o cartelera.</li>
                            <li><strong>Listado Compatible (.CSV):</strong> Archivo ligero compatible con cualquier hoja de cálculo.</li>
                            <li><strong>Copia de Seguridad (.JSON):</strong> Respaldo completo con todos los datos de los expedientes (incluyendo salud, tallas, ubicación, banco y datos MPPE) para restaurar información si fuera necesario.</li>
                        </ul>
                    </li>
                </ol>

                <h5>11.4 Pestaña Importar y Respaldos</h5>
                <ul class="lh-lg">
                    <li><strong>Importar Listado desde Excel (.CSV):</strong> Para cargar múltiples trabajadores de golpe, guarde su hoja de Excel como <em>CSV (delimitado por comas)</em> respetando la primera fila de encabezado y el orden: <code>Cédula, Nombres, Apellidos, ID_Cargo, Fecha_Ingreso</code> (ejemplo: <code>31664538, Marcus, Vinicius, 1, 2024-09-15</code>). Seleccione el archivo y pulse <strong>Cargar Listado</strong>.</li>
                    <li><strong>Subir Documento a un Trabajador:</strong> Permite elegir un trabajador activo, el tipo de documento y adjuntar un archivo directo a su expediente.</li>
                    <li><strong>Restaurar Copia de Seguridad (.JSON):</strong> Suba un archivo <code>.json</code> exportado previamente desde la pestaña Exportar y pulse <strong>Iniciar Restauración</strong> para recuperar o actualizar automáticamente los expedientes completos.</li>
                </ul>

                <h5>11.5 Pestaña Atajos de Teclado</h5>
                <p class="small">Puede encender o apagar los atajos con el interruptor <em>Atajos Habilitados</em>, hacer clic en <strong>Cambiar</strong> en cualquier fila y presionar la nueva combinación deseada (por ejemplo <kbd>Alt</kbd>+<kbd>A</kbd>, <kbd>Ctrl</kbd>+<kbd>Shift</kbd>+<kbd>D</kbd> o <kbd>F2</kbd>–<kbd>F10</kbd>; presione <kbd>Esc</kbd> para cancelar), quitar un atajo con la <strong>×</strong> o volver a los originales con <strong>Restablecer</strong>. Las teclas propias del navegador (como <code>Ctrl+C</code>, <code>Ctrl+V</code>, <code>Ctrl+P</code> o <code>F5</code>) están protegidas para no interferir con su trabajo.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-3 small">
                        <thead class="table-light">
                            <tr><th>Atajo inicial</th><th>Acción</th><th>Atajo inicial</th><th>Acción</th></tr>
                        </thead>
                        <tbody>
                            <tr><td><kbd>Ctrl</kbd>+<kbd>K</kbd></td><td>Abrir Buscador Avanzado</td><td><kbd>Alt</kbd>+<kbd>1</kbd> .. <kbd>4</kbd></td><td>Dashboard / Docentes / Admins / Obreros</td></tr>
                            <tr><td><kbd>Alt</kbd>+<kbd>N</kbd></td><td>Abrir ventana "Nuevo" de la página actual</td><td><kbd>Alt</kbd>+<kbd>O</kbd></td><td>Ir a Organigrama</td></tr>
                            <tr><td><kbd>Alt</kbd>+<kbd>T</kbd></td><td>Cambiar entre Modo Claro y Oscuro</td><td><kbd>Alt</kbd>+<kbd>H</kbd></td><td>Ir a Calendario Laboral</td></tr>
                            <tr><td><kbd>Alt</kbd>+<kbd>M</kbd></td><td>Contraer o expandir menú lateral</td><td><kbd>Alt</kbd>+<kbd>A</kbd> / <kbd>C</kbd> / <kbd>D</kbd> / <kbd>S</kbd></td><td>Asistencias / Cronograma / Archivos / Ajustes</td></tr>
                        </tbody>
                    </table>
                </div>

                <?php renderPlaceholderImagen('IMG/manual/10_configuracion.png', 11, 'Ajustes del sistema: Apariencia, Cargos, Exportar, Importar y Atajos', 'Captura de la pantalla de Configuración mostrando las pestañas superiores y las tarjetas de Apariencia o Exportación.'); ?>

                <div class="manual-pager manual-no-print">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-10')"><i class="bi bi-arrow-left me-1"></i> Capítulo 10</button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" onclick="irCapituloManual('#man-sec-12')">Capítulo 12: Usuarios y Ayuda <i class="bi bi-arrow-right ms-1"></i></button>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CAPÍTULO 12                                                  -->
            <!-- ============================================================ -->
            <div class="tab-pane fade manual-section card border-0 shadow-sm p-4" id="man-sec-12">
                <span class="badge bg-primary-subtle text-primary mb-2">Capítulo 12</span>
                <h3 class="fw-bold mb-3"><i class="bi bi-shield-lock text-primary me-2"></i>Usuarios, Roles, Preguntas Frecuentes y Cuidados</h3>

                <h5>12.1 Administración de Cuentas y Roles (exclusivo del SuperAdmin)</h5>
                <p>El módulo <strong>Usuarios y Roles</strong> está reservado únicamente para la cuenta principal (<em>SuperAdmin</em>). Permite decidir quién entra al sistema y exactamente qué pantallas y botones puede usar:</p>
                <ol class="lh-lg">
                    <li><strong>Crear o editar una cuenta de usuario:</strong> En la pestaña <em>Cuentas de Usuario</em>, pulse <strong>+ Nuevo Usuario</strong> (o el lápiz amarillo para editar). Escriba el <em>Nombre de Usuario</em> (mín. 3 caracteres), el <em>Correo Electrónico Institucional</em>, la <em>Contraseña</em> (mín. 6 caracteres; al editar, déjela vacía si no desea cambiarla), seleccione su <em>Rol Asignado</em> y marque o desmarque <em>Cuenta Activa</em>.
                        <br><small class="text-muted"><em>Nota:</em> Si bloquea una cuenta o le cambia la clave/rol, su sesión abierta se cerrará automáticamente. La cuenta principal SuperAdmin es única y está protegida contra bloqueos accidentales.</small>
                    </li>
                    <li><strong>Crear o personalizar Roles y Permisos:</strong> En la pestaña <em>Roles y Permisos</em>, pulse <strong>+ Nuevo Rol</strong> o <strong>Configurar Permisos</strong> en un rol existente.
                        <ul>
                            <li>Active los bloques que podrá ver ese rol (<em>Personal, Gestión, Sistema</em>) usando los interruptores.</li>
                            <li>En la tabla de cada bloque, marque exactamente qué acciones permite en cada pantalla (<em>LEER, CREAR, EDITAR, ELIMINAR, EXPORTAR</em>). Al marcar cualquier acción de escritura se marca automáticamente <em>LEER</em>; al quitar <em>LEER</em> se desmarcan las demás acciones de esa fila.</li>
                            <li>Puede agilizar el trabajo con los botones rápidos <strong>Marcar Todo</strong>, <strong>Solo Lectura</strong>, <strong>Limpiar</strong> o los botones de cada bloque (<em>Todo el bloque / Solo ver</em>).</li>
                            <li>Si un rol tiene cuentas de usuario asignadas, primero debe cambiar esas cuentas a otro rol antes de poder eliminarlo.</li>
                        </ul>
                    </li>
                </ol>

                <?php renderPlaceholderImagen('IMG/manual/11_usuarios_roles.png', 12, 'Gestión de Cuentas de Usuario y Matriz de Roles y Permisos', 'Captura de la pantalla Usuarios y Roles mostrando el listado de cuentas o la ventana de configuración de permisos por pantalla.'); ?>

                <h5>12.2 Preguntas frecuentes y solución rápida de problemas</h5>
                <div class="accordion shadow-sm mb-4" id="accordionManualFAQ">
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">Me aparece el mensaje "Sistema en Uso"</button></h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Significa que ya tiene el portal abierto en otra pestaña de ese mismo navegador. Pulse <strong>Cerrar esta pestaña</strong> y continúe trabajando en la pestaña original para evitar conflictos en sus formularios.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">El sistema cerró mi sesión y pide ingresar de nuevo</button></h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Puede ocurrir si pasaron 4 horas continuas sin actividad, si abrió el sistema en un navegador diferente al que usaba o si el administrador actualizó o bloqueó su cuenta. Solo ingrese sus datos nuevamente en la pantalla de acceso.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">No veo un botón de eliminar, exportar o una sección del menú</button></h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">El sistema adapta las pantallas automáticamente según el rol asignado a su usuario. Si necesita permiso para una nueva función (por ejemplo, exportar listados o ver otra categoría de personal), solicítelo al SuperAdmin del plantel.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">No me deja subir un documento o dice que fue rechazado</button></h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Compruebe tres cosas: 1) Que el archivo pese menos de <strong>15 MB</strong>; 2) Que sea un formato válido (<code>JPG, JPEG, PNG, WEBP, PDF, DOC, DOCX, XLS, XLSX</code>) y no un archivo dañado o renombrado; 3) Si está en el formulario de Personal, asegúrese de haber elegido el tipo de documento (<em>FOT, CED, TIT, MED, SOP, MEM, OTR</em>) en el selector de la fila.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">No puedo eliminar un cargo o un rol</button></h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Por seguridad de la información, no es posible eliminar un cargo mientras haya trabajadores ocupándolo, ni eliminar un rol mientras existan cuentas de usuario que dependan de él. Reasigne primero a esas personas a otro cargo o rol e inténtelo de nuevo.</div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header"><button class="accordion-button collapsed py-2 fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#faq6">Cambié el organigrama pero al recargar no se guardó</button></h2>
                        <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#accordionManualFAQ">
                            <div class="accordion-body small">Recuerde que en el Organigrama debe pulsar el botón superior <strong>¡Guardar Cambios!</strong> (se pone rojo cuando hay cambios pendientes) antes de cerrar o cambiar de página.</div>
                        </div>
                    </div>
                </div>

                <h5>12.3 Buenas prácticas recomendadas para la oficina</h5>
                <div class="manual-callout callout-success">
                    <ul class="small mb-0 ps-3 lh-lg">
                        <li><strong>Cierre su sesión al terminar el turno:</strong> Si comparte la computadora de secretaría o dirección con otro compañero, use siempre <em>Su Nombre → Cerrar Sesión</em> antes de retirarse.</li>
                        <li><strong>Descargue un respaldo semanal:</strong> Al menos una vez por semana entre a <em>Configuración → Exportar</em> y guarde una <strong>Copia de Seguridad (.JSON)</strong> en un pendrive o carpeta externa de dirección.</li>
                        <li><strong>Verifique el horario de jornada:</strong> Al iniciar un nuevo período escolar o turno especial, revise en <em>Control de Asistencias → Editar Jornada</em> que la hora de cierre y los días activos coincidan con el calendario real del liceo.</li>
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