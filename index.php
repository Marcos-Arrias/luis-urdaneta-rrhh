<?php
if (session_status() === PHP_SESSION_NONE) {
    $esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
$sesionActiva = isset($_SESSION['admin_id']);
$nombreUsuario = $_SESSION['admin_user'] ?? '';
$rolUsuario    = $_SESSION['rol_nombre'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Institucional - U.E.N. Luis Urdaneta</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cpath fill='%231e3c72' d='M32 4L8 14v16c0 15.2 10.2 28.8 24 32 13.8-3.2 24-16.8 24-32V14L32 4z'/%3E%3Ctext x='50%25' y='56%25' dominant-baseline='middle' text-anchor='middle' fill='%23ffffff' font-size='24' font-family='Arial' font-weight='bold'%3ELU%3C/text%3E%3C/svg%3E">

    <script>
        if (localStorage.getItem('modoOscuro') === 'activado') {
            document.documentElement.setAttribute('data-bs-theme', 'dark');
        }
    </script>

    <!-- Bootstrap 5 Local + Iconos + CSS Propio (100% Offline) -->
    <link href="CSS/bootstrap-5.3.8-dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="CSS/bootstrap-5.3.8-dist/css/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link href="CSS/estilos.css?v=<?= time() ?>" rel="stylesheet">

    <style>
        html {
            scroll-behavior: smooth;
        }
        .portal-navbar {
            background-color: rgba(var(--bs-body-bg-rgb), 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--bs-border-color);
        }
        .portal-hero {
            background: linear-gradient(135deg, #0f2027 0%, #1e3c72 52%, #2a5298 100%);
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .portal-hero::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px);
            background-size: 24px 24px;
            pointer-events: none;
        }
        .portal-hero > .container {
            position: relative;
            z-index: 2;
        }
        .hero-badge-card {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 1.5rem;
        }
        .pillar-icon {
            width: 52px;
            height: 52px;
            border-radius: 1rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .section-anchor {
            scroll-margin-top: 76px;
        }
        .hover-lift {
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }
        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.1) !important;
        }
    </style>
</head>
<body class="bg-body">

    <!-- NAVBAR INSTITUCIONAL -->
    <nav class="navbar navbar-expand-lg sticky-top portal-navbar py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="#inicio">
                <svg width="36" height="36" viewBox="0 0 64 64" fill="none">
                    <path d="M32 4L8 14v16c0 15.2 10.2 28.8 24 32 13.8-3.2 24-16.8 24-32V14L32 4z" fill="#1e3c72" stroke="#2a5298" stroke-width="3"/>
                    <text x="50%" y="56%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-size="22" font-family="Arial, sans-serif" font-weight="bold">LU</text>
                </svg>
                <span class="lh-1">
                    <span class="d-block fs-6 fw-bold">U.E.N. Luis Urdaneta</span>
                    <small class="text-muted fw-normal" style="font-size: 0.72rem;">Portal Institucional &amp; RRHH</small>
                </span>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#portalNavbarMenu" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="portalNavbarMenu">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1 small fw-semibold">
                    <li class="nav-item"><a class="nav-link px-3" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#quienes-somos">¿Quiénes Somos?</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#que-es-luis-urdaneta">Luis Urdaneta</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#mision-vision">Misión y Visión</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#sistema-rrhh">Plataforma RRHH</a></li>
                    <li class="nav-item"><a class="nav-link px-3" href="#contacto">Contacto</a></li>
                </ul>

                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <button type="button" class="btn btn-icon-theme rounded-circle" id="portalThemeToggle" title="Cambiar tema Claro / Oscuro" aria-label="Cambiar tema">
                        <i class="bi bi-moon-stars-fill" id="portalThemeIcon"></i>
                    </button>

                    <?php if ($sesionActiva): ?>
                        <a href="Pages/dashboard.php" class="btn btn-success rounded-pill px-4 fw-bold shadow-sm btn-sm py-2">
                            <i class="bi bi-speedometer2 me-1"></i> Ir al Panel (<?= htmlspecialchars($nombreUsuario) ?>)
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm btn-sm py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar Sesión
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- HERO PRINCIPAL -->
    <header id="inicio" class="portal-hero py-5 py-lg-6 section-anchor">
        <div class="container py-4 py-lg-5">
            <div class="row align-items-center g-5">
                <div class="col-lg-7 text-center text-lg-start">
                    <span class="badge rounded-pill bg-white bg-opacity-10 border border-white border-opacity-25 text-white px-3 py-2 mb-3">
                        <i class="bi bi-building-check me-1"></i> MPPE · Zona Educativa Zulia · Plantel DEP-00892
                    </span>
                    <h1 class="display-5 fw-black mb-3 lh-sm">
                        Unidad Educativa Nacional<br>
                        <span class="text-info">"Luis Urdaneta"</span>
                    </h1>
                    <p class="lead opacity-90 mb-4" style="max-width: 620px;">
                        Institución pública comprometida con la formación integral, los valores ciudadanos y la gestión moderna, transparente y segura de nuestro talento humano docente, administrativo y obrero.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center justify-content-lg-start gap-3">
                        <?php if ($sesionActiva): ?>
                            <a href="Pages/dashboard.php" class="btn btn-light text-primary btn-lg rounded-pill px-4 fw-bold shadow">
                                <i class="bi bi-speedometer2 me-2"></i> Entrar al Sistema (<?= htmlspecialchars($rolUsuario) ?>)
                            </a>
                            <a href="PHP/logout.php" class="btn btn-outline-light btn-lg rounded-pill px-4 fw-semibold">
                                <i class="bi bi-box-arrow-right me-1"></i> Cerrar Sesión
                            </a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-light text-primary btn-lg rounded-pill px-4 fw-bold shadow">
                                <i class="bi bi-shield-lock-fill me-2"></i> Acceder al Portal RRHH
                            </a>
                            <a href="#quienes-somos" class="btn btn-outline-light btn-lg rounded-pill px-4 fw-semibold">
                                <i class="bi bi-info-circle me-2"></i> Conocer la Institución
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="hero-badge-card p-4 p-md-5 text-center shadow-lg">
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle border border-3 border-white border-opacity-50" style="width: 92px; height: 92px; background: rgba(255,255,255,0.12);">
                            <svg width="52" height="52" viewBox="0 0 64 64" fill="none">
                                <path d="M32 6L10 15V30C10 43.8 19.4 56.2 32 59C44.6 56.2 54 43.8 54 30V15L32 6Z" stroke="#ffffff" stroke-width="4" fill="rgba(255,255,255,0.12)"/>
                                <text x="50%" y="55%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-size="20" font-family="Arial, sans-serif" font-weight="bold">LU</text>
                            </svg>
                        </div>
                        <h4 class="fw-bold mb-1">Portal Administrativo</h4>
                        <p class="small opacity-75 mb-4">Gestión de Personal, Asistencias, Organigrama y Expedientes Digitales</p>
                        <div class="row g-2 text-start small">
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white bg-opacity-10">
                                    <i class="bi bi-book-fill text-info me-1"></i> <strong>Docentes</strong>
                                    <div class="opacity-75" style="font-size: 0.72rem;">Cátedras y horarios</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white bg-opacity-10">
                                    <i class="bi bi-pc-display text-warning me-1"></i> <strong>Administrativos</strong>
                                    <div class="opacity-75" style="font-size: 0.72rem;">Control de expedientes</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white bg-opacity-10">
                                    <i class="bi bi-tools text-success me-1"></i> <strong>Obreros</strong>
                                    <div class="opacity-75" style="font-size: 0.72rem;">Mantenimiento integral</div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-2 rounded-3 bg-white bg-opacity-10">
                                    <i class="bi bi-shield-check text-white me-1"></i> <strong>RBAC 3FN</strong>
                                    <div class="opacity-75" style="font-size: 0.72rem;">Control jerárquico</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- SECCIÓN 1: ¿QUIÉNES SOMOS? -->
    <section id="quienes-somos" class="py-5 section-anchor">
        <div class="container py-3">
            <div class="text-center mb-5">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 mb-2">
                    <i class="bi bi-people-fill me-1"></i> Identidad Institucional
                </span>
                <h2 class="fw-bold mb-2">¿Quiénes Somos?</h2>
                <p class="text-muted mx-auto" style="max-width: 680px;">
                    Somos una comunidad educativa pública del estado Zulia adscrita al Ministerio del Poder Popular para la Educación (MPPE), dedicada a formar ciudadanos íntegros mediante el esfuerzo conjunto de todo nuestro personal.
                </p>
            </div>

            <div class="row g-4 align-items-stretch">
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="pillar-icon bg-primary-subtle text-primary">
                                    <i class="bi bi-mortarboard-fill fs-3"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Compromiso Educativo y Comunitario</h5>
                                    <small class="text-muted">Zona Educativa Zulia · Dependencia DEP-00892</small>
                                </div>
                            </div>
                            <p class="text-muted mb-3">
                                La <strong>U.E.N. Luis Urdaneta</strong> constituye un espacio de encuentro pedagógico, cultural y social donde docentes, personal administrativo, personal obrero, estudiantes y familias trabajan de manera articulada para garantizar una educación pública gratuita y de calidad.
                            </p>
                            <p class="text-muted mb-0">
                                A través de la organización eficiente de nuestros departamentos internos, velamos por el bienestar laboral del equipo institucional, el control oportuno de expedientes MPPE y la continuidad académica en cada período escolar.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="row g-3 h-100">
                        <div class="col-12">
                            <div class="card border-0 shadow-sm border-start border-4 border-primary hover-lift">
                                <div class="card-body d-flex align-items-center gap-3 p-3">
                                    <div class="pillar-icon bg-primary-subtle text-primary"><i class="bi bi-book fs-4"></i></div>
                                    <div>
                                        <h6 class="fw-bold mb-1">Cuerpo Docente</h6>
                                        <p class="small text-muted mb-0">Profesionales de la enseñanza encargados de las distintas cátedras, orientación pedagógica y acompañamiento estudiantil.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="card border-0 shadow-sm border-start border-4 border-success hover-lift">
                                <div class="card-body d-flex align-items-center gap-3 p-3">
                                    <div class="pillar-icon bg-success-subtle text-success"><i class="bi bi-pc-display fs-4"></i></div>
                                    <div>
                                        <h6 class="fw-bold mb-1">Personal Administrativo y Directivo</h6>
                                        <p class="small text-muted mb-0">Equipo responsable de la dirección, secretaría, control de estudios, registro de asistencias y resguardo documental.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="card border-0 shadow-sm border-start border-4 border-warning hover-lift">
                                <div class="card-body d-flex align-items-center gap-3 p-3">
                                    <div class="pillar-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-tools fs-4"></i></div>
                                    <div>
                                        <h6 class="fw-bold mb-1">Personal Obrero y de Apoyo</h6>
                                        <p class="small text-muted mb-0">Trabajadores dedicados al mantenimiento general, resguardo y operatividad cotidiana de la planta física escolar.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN 2: ¿QUÉ ES LUIS URDANETA? -->
    <section id="que-es-luis-urdaneta" class="py-5 bg-body-tertiary section-anchor border-top border-bottom">
        <div class="container py-3">
            <div class="row align-items-center g-4">
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm bg-primary text-white p-4 p-md-5 h-100">
                        <span class="badge bg-white text-primary align-self-start rounded-pill px-3 py-2 mb-3 fw-bold">
                            <i class="bi bi-award-fill me-1"></i> Epónimo e Identidad
                        </span>
                        <h3 class="fw-bold mb-3">¿Qué es "Luis Urdaneta"?</h3>
                        <p class="opacity-90 mb-3">
                            El nombre de nuestra institución rinde homenaje al prócer zuliano <strong>Luis Urdaneta</strong>, figura histórica de la gesta independentista americana cuyo ejemplo de valentía, disciplina y entrega cívica inspira nuestra labor educativa en el estado Zulia.
                        </p>
                        <p class="opacity-75 small mb-0">
                            Como Unidad Educativa Nacional, "Luis Urdaneta" representa hoy mucho más que una infraestructura escolar: es un centro de formación ciudadana, convivencia comunitaria y servicio público educativo.
                        </p>
                    </div>
                </div>

                <div class="col-lg-7">
                    <h4 class="fw-bold mb-3">Significado del Plantel en Nuestra Comunidad</h4>
                    <p class="text-muted mb-4">
                        Cuando hablamos de la <strong>U.E.N. Luis Urdaneta</strong> nos referimos a un plantel oficial de enseñanza comprometido con el desarrollo humano de niños, jóvenes y familias zulianas, integrando la tradición pedagógica con herramientas tecnológicas locales para optimizar su administración interna.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-compass-fill me-2"></i>Legado Histórico</h6>
                                    <p class="small text-muted mb-0">Promovemos la identidad regional zuliana, el respeto a los símbolos patrios y los principios éticos heredados de nuestra historia republicana.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="fw-bold text-success mb-2"><i class="bi bi-diagram-3-fill me-2"></i>Organización Escolar</h6>
                                    <p class="small text-muted mb-0">Contamos con estructura jerárquica definida, turnos de atención diferenciados, cronograma de actividades y control de jornadas laborales.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="fw-bold text-info mb-2"><i class="bi bi-folder-check me-2"></i>Digitalización Segura</h6>
                                    <p class="small text-muted mb-0">Resguardamos expedientes, soportes médicos y actas institucionales con verificación criptográfica SHA-256 sin depender de internet.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <h6 class="fw-bold text-warning-emphasis mb-2"><i class="bi bi-heart-pulse-fill me-2"></i>Atención al Personal</h6>
                                    <p class="small text-muted mb-0">Mantenemos registros actualizados de salud, dotación, ficha ministerial MPPE y seguimiento laboral para proteger al trabajador.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN 3: MISIÓN, VISIÓN Y VALORES -->
    <section id="mision-vision" class="py-5 section-anchor">
        <div class="container py-3">
            <div class="text-center mb-5">
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 mb-2">
                    <i class="bi bi-stars me-1"></i> Horizonte Institucional
                </span>
                <h2 class="fw-bold mb-2">Misión, Visión y Valores</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 border-top border-4 border-primary hover-lift">
                        <div class="card-body p-4">
                            <div class="pillar-icon bg-primary-subtle text-primary mb-3"><i class="bi bi-bullseye fs-3"></i></div>
                            <h5 class="fw-bold mb-2">Misión</h5>
                            <p class="small text-muted mb-0">
                                Garantizar una educación integral, humanista e inclusiva para nuestros estudiantes, apoyada en una gestión de recursos humanos organizada, ética y oportuna que respalde al personal docente, administrativo y obrero del plantel.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 border-top border-4 border-success hover-lift">
                        <div class="card-body p-4">
                            <div class="pillar-icon bg-success-subtle text-success mb-3"><i class="bi bi-eye-fill fs-3"></i></div>
                            <h5 class="fw-bold mb-2">Visión</h5>
                            <p class="small text-muted mb-0">
                                Consolidarnos como una institución educativa modelo en el estado Zulia por su calidad pedagógica, vinculación comunitaria y modernización administrativa mediante soluciones tecnológicas seguras, auditables y autónomas.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm h-100 border-top border-4 border-warning hover-lift">
                        <div class="card-body p-4">
                            <div class="pillar-icon bg-warning-subtle text-warning-emphasis mb-3"><i class="bi bi-patch-check-fill fs-3"></i></div>
                            <h5 class="fw-bold mb-2">Valores</h5>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <span class="badge bg-body-secondary text-body border px-3 py-2">Responsabilidad</span>
                                <span class="badge bg-body-secondary text-body border px-3 py-2">Ética Pública</span>
                                <span class="badge bg-body-secondary text-body border px-3 py-2">Respeto</span>
                                <span class="badge bg-body-secondary text-body border px-3 py-2">Transparencia</span>
                                <span class="badge bg-body-secondary text-body border px-3 py-2">Vocación Docente</span>
                                <span class="badge bg-body-secondary text-body border px-3 py-2">Integridad</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECCIÓN 4: ARQUITECTURA Y NORMAS DEL SISTEMA RRHH -->
    <section id="sistema-rrhh" class="py-5 bg-body-tertiary section-anchor border-top border-bottom">
        <div class="container py-3">
            <div class="text-center mb-5">
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3 py-2 mb-2">
                    <i class="bi bi-shield-lock-fill me-1"></i> Estándar de Ingeniería &amp; Seguridad
                </span>
                <h2 class="fw-bold mb-2">Plataforma Digital de Gestión de RRHH</h2>
                <p class="text-muted mx-auto" style="max-width: 720px;">
                    El acceso interno al portal administrativo cumple con estándares estrictos de modelado relacional normalizado (3FN), transacciones ACID y control de acceso basado en roles (RBAC Jerárquico).
                </p>
            </div>

            <div class="row g-3">
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-body p-4">
                            <i class="bi bi-diagram-2-fill fs-2 text-primary mb-2 d-block"></i>
                            <h6 class="fw-bold">RBAC Jerárquico</h6>
                            <p class="small text-muted mb-0">Autorización en 3 niveles (<em>Módulo → Vista → Permiso</em>) diferenciando perfiles <strong>SuperAdmin</strong>, <strong>Gestor</strong> y <strong>Operador</strong>.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-body p-4">
                            <i class="bi bi-database-fill-check fs-2 text-success mb-2 d-block"></i>
                            <h6 class="fw-bold">Integridad 3FN y ACID</h6>
                            <p class="small text-muted mb-0">Normalización estricta con claves foráneas seguras, consultas preparadas anti-SQLi y transacciones atómicas con <code>COMMIT/ROLLBACK</code>.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-body p-4">
                            <i class="bi bi-bar-chart-line-fill fs-2 text-warning-emphasis mb-2 d-block"></i>
                            <h6 class="fw-bold">Dashboard Analítico</h6>
                            <p class="small text-muted mb-0">Indicadores en tiempo real respaldados por vistas SQL, gráficos interactivos, control de asistencia y agenda institucional.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm h-100 hover-lift">
                        <div class="card-body p-4">
                            <i class="bi bi-activity fs-2 text-danger mb-2 d-block"></i>
                            <h6 class="fw-bold">Auditoría y Sesiones</h6>
                            <p class="small text-muted mb-0">Trazabilidad continua en <code>auditoria_logs</code>, tokens CSRF, validación activa de sesión y protección de archivo digital SHA-256.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center mt-5">
                <?php if ($sesionActiva): ?>
                    <a href="Pages/dashboard.php" class="btn btn-success btn-lg rounded-pill px-5 fw-bold shadow">
                        <i class="bi bi-speedometer2 me-2"></i> Ir al Dashboard Ejecutivo
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-lg rounded-pill px-5 fw-bold shadow">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Ingresar al Sistema Administrativo
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- SECCIÓN 5: CONTACTO Y PIE DE PÁGINA -->
    <footer id="contacto" class="py-5 bg-body section-anchor">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary rounded-pill px-3 py-2 fw-bold">U.E.N. Luis Urdaneta</span>
                        <span class="small text-muted">Cód. Dependencia: DEP-00892</span>
                    </div>
                    <p class="small text-muted mb-1"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Estado Zulia · Zona Educativa Zulia (DEP-00241)</p>
                    <p class="small text-muted mb-0"><i class="bi bi-clock-fill text-primary me-2"></i>Horario Administrativo: Lunes a Viernes (Turnos Mañana y Tarde)</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="small text-muted mb-2">¿Formas parte del equipo administrativo autorizado?</p>
                    <a href="<?= $sesionActiva ? 'Pages/dashboard.php' : 'login.php' ?>" class="btn btn-outline-primary rounded-pill px-4 fw-bold btn-sm">
                        <i class="bi bi-shield-lock me-1"></i> <?= $sesionActiva ? 'Abrir Panel RRHH' : 'Acceso del Personal Autorizado' ?>
                    </a>
                    <div class="small text-muted mt-3">
                        &copy; <?= date('Y') ?> Unidad Educativa Nacional "Luis Urdaneta" · Departamento de Recursos Humanos
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script src="CSS/bootstrap-5.3.8-dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const themeBtn = document.getElementById('portalThemeToggle');
        const themeIcon = document.getElementById('portalThemeIcon');

        function actualizarIconoPortal() {
            const esOscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
            if (themeIcon) {
                themeIcon.className = esOscuro ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars-fill';
            }
        }
        actualizarIconoPortal();

        if (themeBtn) {
            themeBtn.addEventListener('click', () => {
                const esOscuro = document.documentElement.getAttribute('data-bs-theme') === 'dark';
                const nuevo = esOscuro ? 'light' : 'dark';
                document.documentElement.setAttribute('data-bs-theme', nuevo);
                localStorage.setItem('modoOscuro', nuevo === 'dark' ? 'activado' : 'desactivado');
                actualizarIconoPortal();
            });
        }
    </script>
</body>
</html>