<?php
// ========================================================
// SISTEMA DE NÓMINAS Y GESTIÓN DE PERSONAL
// Archivo: index.php
// Interfaz Moderna, Simple y Elegante (SaaS Style)
// ========================================================

require_once __DIR__ . '/config/database.php';
startSessionIfNeeded();

$isLoggedIn = !empty($_SESSION['usuario_id']);
$userRole   = $_SESSION['rol'] ?? null;
$userName   = $_SESSION['nombre'] ?? '';
$userEmail  = $_SESSION['email'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Nóminas y Gestión de Personal</title>
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="css/styles.css?v=<?php echo time(); ?>" rel="stylesheet">
</head>
<body>

    <!-- Toast Notifications Container -->
    <div class="toast-container" id="toastContainer"></div>

    <!-- =====================================================
         PANTALLA DE LOGIN
         ===================================================== -->
    <div id="loginSection" class="<?php echo $isLoggedIn ? 'd-none' : ''; ?> login-layout">
        <div class="login-brand-panel">
            <div class="login-brand">
                <span class="navbar-brand-logo"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                <span>NóminaPay</span>
            </div>
            <div class="login-intro">
                <h2>Tu nómina, en un solo lugar.</h2>
                <p>Gestiona al personal, registra asistencias y consulta los recibos de cada periodo.</p>
            </div>
        </div>
        <div class="login-form-panel">
            <div class="login-form-content">
                <h1>Iniciar sesión</h1>
                <p class="text-muted mb-4">Ingresa con tu cuenta para acceder a NóminaPay.</p>
                <form id="loginForm">
                    <div class="mb-3">
                        <label for="loginEmail" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="loginEmail" placeholder="usuario@nominas.com" autocomplete="username" required>
                    </div>
                    <div class="mb-4">
                        <label for="loginPassword" class="form-label">Contraseña</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="loginPassword" autocomplete="current-password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" aria-label="Mostrar contraseña" aria-pressed="false">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <p class="text-danger small d-none" id="loginError" role="alert"></p>
                    <button type="submit" class="btn btn-primary w-100" id="btnLoginSubmit">Iniciar sesión</button>
                </form>
                <div class="login-demo">
                    <h2>Accesos de prueba</h2>
                    <p>Selecciona un perfil para entrar a la demo.</p>
                    <div class="login-demo-grid">
                        <button type="button" class="btn btn-outline-secondary demo-user-btn" data-email="admin@nominas.com"><i class="bi bi-shield-check" aria-hidden="true"></i> Administración</button>
                        <button type="button" class="btn btn-outline-secondary demo-user-btn" data-email="rh@nominas.com"><i class="bi bi-people" aria-hidden="true"></i> Recursos humanos</button>
                        <button type="button" class="btn btn-outline-secondary demo-user-btn" data-email="auditor@nominas.com"><i class="bi bi-clipboard-check" aria-hidden="true"></i> Auditoría</button>
                        <button type="button" class="btn btn-outline-secondary demo-user-btn" data-email="empleado@nominas.com"><i class="bi bi-person-badge" aria-hidden="true"></i> Empleado</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- =====================================================
         APLICACIÓN PRINCIPAL
         ===================================================== -->
    <div id="appSection" class="app-shell <?php echo $isLoggedIn ? '' : 'd-none'; ?>">
        <a class="visually-hidden-focusable app-skip-link" href="#mainContent">Ir al contenido principal</a>
        <header class="app-topbar">
            <div class="app-mobile-brand">
                <button class="btn app-icon-button" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Abrir menú">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <span>NóminaPay</span>
            </div>
            <div class="app-context" id="navCurrentSection"></div>
            <div class="app-topbar-actions">
                <button class="btn app-icon-button app-weather-button d-none" type="button" id="navWeatherPill" aria-label="Actualizar el clima local">
                    <i class="bi bi-cloud-sun" aria-hidden="true"></i>
                    <span id="navWeatherTemp"></span>
                </button>
                <!-- Menú Compacto: Herramientas y Configuración -->
                <div class="dropdown">
                    <button class="btn app-icon-button app-tools-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Herramientas">
                        <i class="bi bi-gear" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">Herramientas</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2 nav-tools-menu">
                        <li class="px-2 py-1 text-uppercase text-muted fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.05em;">Sistema</li>
                        <li>
                            <button class="dropdown-item rounded d-flex align-items-center justify-content-between py-2" data-bs-toggle="modal" data-bs-target="#modalSelectorDemo" id="btnSelectorDemo">
                                <span><i class="bi bi-person-gear text-primary me-2"></i>Cambiar rol de prueba</span>
                            </button>
                        </li>
                        <li>
                            <button class="dropdown-item rounded d-flex align-items-center justify-content-between py-2" data-bs-toggle="modal" data-bs-target="#modalProfactConfig" id="btnNavbarProfact">
                                <span><i class="bi bi-cloud-check text-info me-2"></i>PAC ProFact</span>
                                <span class="badge bg-info-subtle text-info-emphasis font-monospace" style="font-size: 0.65rem;" id="badgeNavbarPacAmbiente">SANDBOX</span>
                            </button>
                        </li>
                        <li>
                            <button class="dropdown-item rounded d-flex align-items-center justify-content-between py-2" data-bs-toggle="modal" data-bs-target="#modalMapaServicios">
                                <span><i class="bi bi-diagram-3 text-warning me-2"></i>Arquitectura</span>
                            </button>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li class="px-2 py-1 text-uppercase text-muted fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.05em;">Plan y beneficios</li>
                        <li>
                            <button class="dropdown-item rounded d-flex align-items-center justify-content-between py-2" data-bs-toggle="modal" data-bs-target="#modalSelectorDemo" id="btnNavbarPlan">
                                <span><span id="badgeNavbarPlanIcon" class="me-2"><i class="bi bi-trophy-fill text-warning"></i></span>Plan actual</span>
                                <span class="badge plan-badge-oro font-monospace" style="font-size: 0.65rem;" id="badgeNavbarPlanTexto">ORO</span>
                            </button>
                        </li>
                        <li>
                            <button class="dropdown-item rounded d-flex align-items-center justify-content-between py-2" data-bs-toggle="modal" data-bs-target="#modalBilleteraCoins" id="btnNavbarCoins">
                                <span><span class="me-2">🪙</span>NóminaCoins</span>
                                <span class="badge bg-warning-subtle text-dark font-monospace"><span id="navCoinsSaldo">250</span> NC</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Campana de Notificaciones -->
                <div class="dropdown">
                    <button class="notif-bell-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="btnNotifDropdown" aria-label="Notificaciones">
                        <i class="bi bi-bell"></i>
                        <span class="notif-badge d-none" id="notifBadgeCount">0</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-0" id="notifDropdownList">
                        <li class="p-3 border-bottom d-flex justify-content-between align-items-center bg-light">
                            <span class="fw-bold small text-dark"><i class="bi bi-bell me-1"></i> Notificaciones</span>
                            <button class="btn btn-link btn-sm text-decoration-none p-0 small" id="btnMarcarTodasLeidas">Marcar leídas</button>
                        </li>
                        <li id="notifItemsContainer">
                            <div class="text-center py-4 text-muted small">Sin notificaciones.</div>
                        </li>
                    </ul>
                </div>

                <div class="dropdown app-account">
                    <button class="btn app-account-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Mi cuenta">
                        <span class="app-avatar" id="navUserInitials" aria-hidden="true"></span>
                        <span class="app-account-details">
                            <span class="app-account-name" id="navUserName"><?php echo htmlspecialchars($userName); ?></span>
                            <span class="app-account-role" id="navUserRoleDesc"></span>
                        </span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm">
                        <a href="logout.php" class="dropdown-item" id="btnLogout"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </header>

        <aside class="offcanvas-lg offcanvas-start app-sidebar" id="appSidebar" tabindex="-1" aria-labelledby="appSidebarTitle">
            <div class="app-sidebar-brand">
                <span class="navbar-brand-logo"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                <span id="appSidebarTitle">NóminaPay</span>
                <button class="btn-close btn-close-white d-lg-none ms-auto" type="button" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Cerrar menú"></button>
            </div>
            <div class="offcanvas-body">
                <nav class="app-navigation" id="navTabsContainer" aria-label="Menú principal"></nav>
            </div>
        </aside>

        <main class="app-main" id="mainContent" tabindex="-1">

            <!-- =================================================
                 VISTAS PARA ADMINISTRACIÓN, RH Y AUDITORÍA
                 ================================================= -->
            <div id="viewAdminRH" class="d-none">

                <!-- PANE 1: PERSONAL (HR CORE) -->
                <div class="admin-tab-pane" id="paneEmpleados">
                    <div class="page-header-simple">
                        <div>
                            <h1>Personal</h1>
                            <p>Consulta el directorio y gestiona los expedientes de tu equipo.</p>
                        </div>
                        <div class="page-actions">
                            <button class="btn btn-primary btn-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalNuevoEmpleado">
                                <i class="bi bi-plus-lg"></i> <span>Nuevo empleado</span>
                            </button>
                        </div>
                    </div>

                    <!-- Métricas Clave -->
                    <div class="row g-3 mb-4 directory-stats">
                        <div class="col-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Total de empleados</div>
                                    <div class="stat-value" id="kpiTotalEmpleados">0</div>
                                </div>
                                <div class="stat-icon primary"><i class="bi bi-people"></i></div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Sueldo diario promedio</div>
                                    <div class="stat-value" id="kpiSalarioPromedio">$0.00</div>
                                </div>
                                <div class="stat-icon success"><i class="bi bi-cash-stack"></i></div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Incidencias registradas</div>
                                    <div class="stat-value" id="kpiIncidenciasPeriodo">0</div>
                                </div>
                                <div class="stat-icon warning"><i class="bi bi-clock-history"></i></div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Estado de la nómina</div>
                                    <div class="stat-value fs-5" id="kpiEstatusNomina">BORRADOR</div>
                                </div>
                                <div class="stat-icon info"><i class="bi bi-check-circle"></i></div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de Empleados -->
                    <div class="card card-modern">
                        <div class="card-header-modern directory-header">
                            <div>
                                <h5>Directorio de empleados</h5>
                                <p class="directory-count" id="employeeResultCount" aria-live="polite"></p>
                            </div>
                            <div class="directory-filters">
                                <div class="directory-search">
                                    <i class="bi bi-search" aria-hidden="true"></i>
                                    <input type="search" class="form-control" id="searchEmpleadoInput" placeholder="Buscar empleado" aria-label="Buscar por nombre, puesto, RFC o departamento">
                                </div>
                                <select class="form-select" id="filterEmployeeStatus" aria-label="Filtrar por estado">
                                    <option value="">Todos los estados</option>
                                    <option value="ACTIVO">Activos</option>
                                    <option value="INACTIVO">Inactivos</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>Colaborador</th>
                                            <th>Puesto y departamento</th>
                                            <th>RFC / CURP</th>
                                            <th>Sueldo diario</th>
                                            <th>Cuenta CLABE</th>
                                            <th>Estatus</th>
                                            <th class="text-end">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaEmpleadosBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 2: ASISTENCIAS & INCIDENCIAS -->
                <div class="admin-tab-pane d-none" id="paneIncidencias">
                    <div class="page-header-simple">
                        <div>
                            <h1>Asistencias e incidencias</h1>
                            <p>Revisa asistencias, horas extra y solicitudes del personal.</p>
                        </div>
                        <div class="page-actions">
                            <button class="btn btn-outline-secondary btn-sm" id="btnRecargarIncidencias" title="Actualizar asistencias">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" id="btnVerResumenPeriodo">
                                <i class="bi bi-bar-chart-steps"></i> Resumen del periodo
                            </button>
                            <a class="btn btn-outline-secondary btn-sm" href="api/reportes.php?tipo=incidencias">
                                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar PDF
                            </a>
                            <button class="btn btn-primary btn-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalNuevaIncidencia">
                                <i class="bi bi-plus-lg"></i> Registrar incidencia
                            </button>
                        </div>
                    </div>

                    <!-- Resumen Acumulado por Periodo (Colapsable) -->
                    <div class="card card-modern p-3 mb-3 d-none" id="cardResumenIncidenciasPeriodo">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold mb-0 text-primary small"><i class="bi bi-calculator me-1"></i> Resumen de Incidencias para Cálculo</h6>
                            <button class="btn btn-sm btn-link text-muted p-0" id="btnCerrarResumenPeriodo"><i class="bi bi-x-lg"></i></button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light small">
                                    <tr>
                                        <th>Empleado</th>
                                        <th class="text-center">Asistencias</th>
                                        <th class="text-center">Faltas</th>
                                        <th class="text-center">Retardos</th>
                                        <th class="text-center">Horas Extra</th>
                                        <th class="text-center">Vacaciones</th>
                                        <th class="text-center">Incapacidades</th>
                                        <th class="text-center fw-bold text-success">Días Efectivos</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaResumenPeriodoBody">
                                    <!-- Dinámico -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Tabla de Incidencias -->
                    <div class="card card-modern">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Empleado</th>
                                            <th>Tipo Incidencia</th>
                                            <th>Modalidad</th>
                                            <th>Detalle / Folio</th>
                                            <th>Observaciones</th>
                                            <th>Estatus</th>
                                            <th class="text-end">Aprobación</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaIncidenciasAdminBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 3: MOTOR DE CÁLCULO & PRE-NÓMINA -->
                <div class="admin-tab-pane d-none" id="paneCalculo">
                    <div class="page-header-simple">
                        <div>
                            <h1>Nómina</h1>
                            <p>Selecciona un periodo para revisar importes, calcular y timbrar recibos.</p>
                        </div>
                        <div class="page-actions">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnReporteNomina" disabled>
                                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar PDF del periodo
                            </button>
                        </div>
                    </div>

                    <div class="card card-modern mb-4">
                        <div class="card-header-modern payroll-period-header">
                            <div>
                                <label class="form-label" for="selectPeriodoNomina">Periodo de nómina</label>
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <select class="form-select" id="selectPeriodoNomina"></select>
                                    <span class="badge-status badge-borrador" id="badgeEstatusPeriodo">BORRADOR</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalNuevoPeriodo">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i> Nuevo periodo
                            </button>
                        </div>
                        <div class="card-body payroll-period-body">
                            <div class="payroll-flow-bar" aria-label="Etapas de la nómina">
                                <span class="payroll-flow-step completed"><span class="step-dot">1</span> Incidencias</span>
                                <i class="bi bi-chevron-right payroll-flow-arrow" aria-hidden="true"></i>
                                <span class="payroll-flow-step" id="miniStepCalc"><span class="step-dot">2</span> Cálculo</span>
                                <i class="bi bi-chevron-right payroll-flow-arrow" aria-hidden="true"></i>
                                <span class="payroll-flow-step" id="miniStepTimbre"><span class="step-dot">3</span> Timbrado</span>
                                <i class="bi bi-chevron-right payroll-flow-arrow" aria-hidden="true"></i>
                                <span class="payroll-flow-step" id="miniStepDisp"><span class="step-dot">4</span> Pago SPEI</span>
                            </div>
                            <div class="payroll-actions">
                                <button class="btn btn-primary btn-sm d-flex align-items-center gap-1" id="btnEjecutarCalculo">
                                    <i class="bi bi-calculator"></i> <span>Calcular y congelar</span>
                                </button>
                                <button class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1" id="btnTimbrarNomina">
                                    <i class="bi bi-shield-check"></i> <span>Timbrar recibos</span>
                                </button>
                                <button class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1" id="btnAbrirDispersion">
                                    <i class="bi bi-bank"></i> <span>Ir a dispersión</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Resumen Financiero -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="stat-card">
                                <div class="stat-label">Total Percepciones Brutas</div>
                                <div class="stat-value text-primary" id="cardTotalPercepciones">$0.00</div>
                                <small class="text-muted">Sueldos base + horas extra + bonos</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card">
                                <div class="stat-label">Retenciones &amp; Deducciones</div>
                                <div class="stat-value text-danger" id="cardTotalDeducciones">-$0.00</div>
                                <small class="text-muted">ISR retenido + IMSS obrero + Infonavit</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card">
                                <div class="stat-label">Total Neto a Dispersar</div>
                                <div class="stat-value text-success" id="cardTotalNeto">$0.00</div>
                                <small class="text-muted">Monto total por transferencias SPEI</small>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de Pre-nómina -->
                    <div class="card card-modern">
                        <div class="card-header-modern">
                            <h5><i class="bi bi-table text-primary"></i> Detalle de la nómina</h5>
                            <span class="text-muted small" id="lblDetalleCount">0 colaboradores</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>Colaborador</th>
                                            <th>Días</th>
                                            <th>Sueldo Base</th>
                                            <th>Horas Extra</th>
                                            <th>Bonos</th>
                                            <th>Total Perc.</th>
                                            <th>ISR Ret.</th>
                                            <th>IMSS</th>
                                            <th>Infonavit / Préstamo</th>
                                            <th>Neto a Pagar</th>
                                            <th>Folio Fiscal (UUID)</th>
                                            <th class="text-end">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaPreNominaBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 4: FACTURACIÓN ELECTRÓNICA & PROFACT (CFDI 4.0) -->
                <div class="admin-tab-pane d-none" id="paneFacturacion">
                    <div class="page-header-simple">
                        <div>
                            <h1>Facturación</h1>
                            <p>Emisión y timbrado oficial con el PAC ProFact (Web Service SOAP), control de folios y cancelación.</p>
                        </div>
                        <div class="page-actions">
                            <button class="btn btn-outline-info btn-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalProfactConfig">
                                <i class="bi bi-gear"></i> <span>Configurar ProFact</span>
                            </button>
                            <button class="btn btn-outline-secondary btn-sm" id="btnRecargarFacturas" title="Actualizar facturas">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                            <a class="btn btn-outline-secondary btn-sm" href="api/reportes.php?tipo=facturacion">
                                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Descargar PDF
                            </a>
                            <button class="btn btn-primary btn-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalNuevaFactura">
                                <i class="bi bi-plus-lg"></i> <span>Nueva Factura</span>
                            </button>
                        </div>
                    </div>

                    <!-- Métricas de Facturación -->
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Facturas Emitidas</div>
                                    <div class="stat-value" id="kpiTotalFacturas">0</div>
                                </div>
                                <div class="stat-icon primary"><i class="bi bi-file-earmark-check"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Timbradas con ProFact</div>
                                    <div class="stat-value text-success" id="kpiFacturasTimbradas">0</div>
                                </div>
                                <div class="stat-icon success"><i class="bi bi-shield-check"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Monto Facturado</div>
                                    <div class="stat-value text-primary fs-5" id="kpiMontoFacturado">$0.00</div>
                                </div>
                                <div class="stat-icon info"><i class="bi bi-cash-stack"></i></div>
                            </div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="stat-card d-flex align-items-center justify-content-between">
                                <div>
                                    <div class="stat-label">Timbres ProFact Disp.</div>
                                    <div class="stat-value" style="color:#7c3aed;" id="kpiTimbresProfact">10,000</div>
                                </div>
                                <div class="stat-icon warning"><i class="bi bi-cloud-check"></i></div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabla de Facturas -->
                    <div class="card card-modern">
                        <div class="card-header-modern">
                            <h5><i class="bi bi-receipt-cutoff text-primary"></i> Comprobantes Fiscales Emitidos (CFDI 4.0)</h5>
                            <span class="badge bg-light text-dark border" id="badgeTotalFacturas">0 comprobantes</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>Folio / Serie</th>
                                            <th>Cliente &amp; RFC</th>
                                            <th>Fecha Emisión</th>
                                            <th>Subtotal</th>
                                            <th>IVA (16%)</th>
                                            <th>Total</th>
                                            <th>Folio Fiscal (UUID SAT)</th>
                                            <th>PAC</th>
                                            <th>Estatus</th>
                                            <th class="text-end">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaFacturasBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 5: DISPERSIÓN BANCARIA -->
                <div class="admin-tab-pane d-none" id="paneDispersion">
                    <div class="page-header-simple">
                        <div>
                            <h1>Dispersión bancaria</h1>
                            <p>Generación de archivos de layout estructurado y transferencias masivas a cuentas CLABE.</p>
                        </div>
                        <div class="page-actions">
                            <select class="form-select form-select-sm" id="selectConvenioBanco" style="width: 160px;">
                                <option value="UNIVERSAL">Layout Universal SPEI</option>
                                <option value="BBVA">Layout BBVA</option>
                                <option value="BANORTE">Layout Banorte</option>
                                <option value="SANTANDER">Layout Santander</option>
                                <option value="BANAMEX">Layout Banamex</option>
                            </select>
                            <a href="#" class="btn btn-outline-primary btn-sm" id="btnDescargarLayoutTxt" target="_blank">
                                <i class="bi bi-download"></i> Layout (.txt)
                            </a>
                            <button class="btn btn-success btn-sm" id="btnEjecutarDispersionMasiva">
                                <i class="bi bi-check2-circle"></i> Aplicar Pagos SPEI
                            </button>
                        </div>
                    </div>

                    <!-- Tabla de Transferencias -->
                    <div class="card card-modern">
                        <div class="card-header-modern">
                            <h5><i class="bi bi-credit-card text-primary"></i> Lote de Transferencias Electrónicas</h5>
                            <span class="badge bg-light text-dark border" id="badgeTotalTransferencias">0 transferencias</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>Colaborador</th>
                                            <th>Cuenta CLABE (18 dígitos)</th>
                                            <th>Banco Receptor</th>
                                            <th>Monto Neto</th>
                                            <th>Concepto</th>
                                            <th>Referencia SPEI</th>
                                            <th>Estado Transacción</th>
                                            <th class="text-end">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaDispersionBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 6: NOTIFICACIONES -->
                <div class="admin-tab-pane d-none" id="paneNotificaciones">
                    <div class="page-header-simple">
                        <div>
                            <h1>Comunicados</h1>
                            <p>Difusión masiva de eventos, publicación de recibos y alertas al portal del trabajador.</p>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-4">
                            <div class="card card-modern p-3">
                                <h6 class="fw-bold mb-3 text-dark small"><i class="bi bi-send me-1 text-primary"></i> Enviar Aviso a la Plantilla</h6>
                                <form id="formEnviarAviso">
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold text-muted">Título *</label>
                                        <input type="text" class="form-control form-control-sm" name="titulo" placeholder="Ej. Depósito de Nómina Listo" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold text-muted">Canal *</label>
                                        <select class="form-select form-select-sm" name="canal">
                                            <option value="PORTAL">Portal Web &amp; Campana</option>
                                            <option value="EMAIL">Correo Electrónico</option>
                                            <option value="PUSH">Mensaje Push Móvil</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold text-muted">Mensaje *</label>
                                        <textarea class="form-control form-control-sm" name="mensaje" rows="3" placeholder="Escribe el aviso..." required></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm w-100">
                                        <i class="bi bi-send-check"></i> Emitir Notificación
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-8">
                            <div class="card card-modern">
                                <div class="card-header-modern">
                                    <h5><i class="bi bi-inbox text-primary"></i> Historial de Comunicados Emitidos</h5>
                                    <button class="btn btn-outline-secondary btn-sm" id="btnRecargarNotificacionesAdmin">
                                        <i class="bi bi-arrow-clockwise"></i> Actualizar
                                    </button>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-custom table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Fecha</th>
                                                    <th>Canal</th>
                                                    <th>Título</th>
                                                    <th>Mensaje</th>
                                                    <th>Lectura</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tablaNotificacionesAdminBody">
                                                <!-- Dinámico -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 7: AUDITORÍA & REGLAS FISCALES -->
                <div class="admin-tab-pane d-none" id="paneAuditoria">
                    <div class="page-header-simple">
                        <div>
                            <h1>Auditoría y reglas fiscales</h1>
                            <p>Trazabilidad inmutable de cambios (Audit Trail) y configuración de tablas fiscales vigentes.</p>
                        </div>
                        <div class="page-actions">
                            <button class="btn btn-outline-secondary btn-sm" id="btnRecargarLogs" title="Actualizar bitácora">
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                            <ul class="nav nav-pills" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active btn-sm py-1 px-3 fw-semibold" id="tabLogsBtn" data-bs-toggle="pill" data-bs-target="#tabLogsPane">
                                        <i class="bi bi-journal-text me-1"></i> Audit Trail
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link btn-sm py-1 px-3 fw-semibold" id="tabReglasBtn" data-bs-toggle="pill" data-bs-target="#tabReglasPane">
                                        <i class="bi bi-sliders me-1"></i> Reglas Fiscales
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="tab-content">
                        <!-- Sub-tab Audit Trail -->
                        <div class="tab-pane fade show active" id="tabLogsPane">
                            <div class="row g-3 mb-3">
                                <div class="col-sm-6 col-lg-3">
                                    <div class="stat-card">
                                        <div class="stat-label">Total Eventos Auditados</div>
                                        <div class="stat-value" id="kpiAuditTotal">0</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="stat-card">
                                        <div class="stat-label">Ajustes Financieros</div>
                                        <div class="stat-value text-warning" id="kpiAuditAjustes">0</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="stat-card">
                                        <div class="stat-label">Timbrados Fiscales</div>
                                        <div class="stat-value text-primary" id="kpiAuditTimbrados">0</div>
                                    </div>
                                </div>
                                <div class="col-sm-6 col-lg-3">
                                    <div class="stat-card">
                                        <div class="stat-label">Integridad Criptográfica</div>
                                        <div class="stat-value fs-6 text-success"><i class="bi bi-patch-check-fill"></i> SHA-256 Verificada</div>
                                    </div>
                                </div>
                            </div>

                            <div class="card card-modern">
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-custom table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Fecha &amp; Hora</th>
                                                    <th>Usuario</th>
                                                    <th>Acción Auditada</th>
                                                    <th>Módulo</th>
                                                    <th>Descripción</th>
                                                    <th>IP</th>
                                                    <th>Hash SHA-256</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tablaAuditLogsBody">
                                                <!-- Dinámico -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sub-tab Reglas Fiscales -->
                        <div class="tab-pane fade" id="tabReglasPane">
                            <div class="card card-modern">
                                <div class="card-header-modern">
                                    <h5><i class="bi bi-cash-coin text-primary"></i> Tasas y Parámetros Laborales Parametrizados</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-custom table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Clave</th>
                                                    <th>Nombre del Parámetro</th>
                                                    <th>Valor Vigente</th>
                                                    <th>Unidad</th>
                                                    <th>Descripción</th>
                                                    <th class="text-end">Acción</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tablaReglasFiscalesBody">
                                                <!-- Dinámico -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 8: GRAPHQL GATEWAY & BROKER -->
                <div class="admin-tab-pane d-none" id="paneGraphQL">
                    <div class="page-header-simple">
                        <div>
                            <h1>GraphQL y eventos</h1>
                            <p>Orquestador federado de subgrafos (Páginas 7 y 8) y visualizador de eventos asíncronos.</p>
                        </div>
                    </div>

                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="graphql-terminal mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-info fw-bold small"><i class="bi bi-terminal me-1"></i> GraphQL Query (Página 8)</span>
                                    <button class="btn btn-sm btn-outline-info py-0 px-2" id="btnCargarQueryEjemplo">Recargar Query</button>
                                </div>
                                <textarea class="graphql-editor mb-2" id="graphqlQueryInput"></textarea>
                                <button class="btn btn-info btn-sm w-100 fw-bold" id="btnEjecutarGraphQL">
                                    <i class="bi bi-play-fill"></i> Ejecutar Consulta en el Gateway
                                </button>
                            </div>
                        </div>

                        <div class="col-lg-6">
                            <div class="graphql-terminal">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-success fw-bold small"><i class="bi bi-braces me-1"></i> Respuesta JSON Unificada</span>
                                    <span class="badge bg-secondary font-monospace" id="graphqlDuration">0.0 ms</span>
                                </div>
                                <div class="graphql-output" id="graphqlResultOutput">
                                    Presiona "Ejecutar Consulta" para federar los subgrafos en tiempo real.
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="card card-modern p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0 text-dark small"><i class="bi bi-broadcast text-purple me-1" style="color:#7c3aed;"></i> Flujo de Eventos Asíncronos (Message Broker Simulado)</h6>
                                    <button class="btn btn-sm btn-outline-secondary py-0" id="btnRecargarEventosBroker"><i class="bi bi-arrow-clockwise"></i></button>
                                </div>
                                <div id="messageBrokerEventsList">
                                    <!-- Dinámico -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PANE 9: HEALTH STATUS DASHBOARD (SOLO ADMIN - MICROSERVICIO INDEPENDIENTE) -->
                <div class="admin-tab-pane d-none" id="paneHealthStatus">
                    <div class="page-header-simple d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h1>Estado de los servicios</h1>
                            <p class="mb-0">Monitoreo en tiempo real de servicios (UP/DOWN), conteo de requests, latencia y tiempo total desde el microservicio independiente (<code>:3001</code>).</p>
                        </div>
                        <div class="page-actions">
                            <span class="badge bg-secondary font-monospace" id="healthServiceStatusBadge">VERIFICANDO...</span>
                            <button class="btn btn-sm btn-outline-primary" id="btnRetryHealthEmbed">
                                <i class="bi bi-arrow-clockwise"></i> Reconectar
                            </button>
                            <a href="http://localhost:3001" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success" id="btnOpenHealthExternal">
                                <i class="bi bi-box-arrow-up-right"></i> Abrir en nueva pestaña
                            </a>
                        </div>
                    </div>

                    <div id="healthOfflineAlert" class="card card-modern border-warning p-4 d-none">
                        <div class="d-flex align-items-start gap-3">
                            <div class="text-warning fs-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                            <div>
                                <h5 class="fw-bold mb-1">Microservicio Health Dashboard no disponible</h5>
                                <p class="text-muted small mb-2">Este panel se ejecuta en un servicio independiente (Node.js en el puerto <code>3001</code>). Inicia el microservicio para ver el estado de cada servicio, requests, latencia y gráficas.</p>
                                <pre class="bg-dark text-info p-2 rounded small mb-3">cd health-dashboard &amp;&amp; node server.js</pre>
                                <button class="btn btn-sm btn-primary" id="btnRetryHealthOffline">
                                    <i class="bi bi-arrow-clockwise"></i> Reintentar conexión
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="healthFrameWrapper" class="card card-modern overflow-hidden border-0 shadow-sm">
                        <iframe id="healthDashboardFrame" title="Health Status Dashboard" style="width: 100%; height: 82vh; min-height: 680px; border: 0; background: #0f172a;"></iframe>
                    </div>
                </div>

                <section class="admin-tab-pane d-none" id="panePruebaPeticiones">
                    <div class="page-header-simple">
                        <div>
                            <h1>Pruebas de peticiones</h1>
                            <p>Envía un lote de peticiones de prueba y observa cuáles esperan, se ejecutan o terminan.</p>
                        </div>
                    </div>

                    <div class="card card-modern mb-4">
                        <div class="card-header-modern"><h5>Configurar lote</h5></div>
                        <form class="card-body" id="requestLabForm">
                            <fieldset id="requestLabOptions">
                                <legend class="visually-hidden">Parámetros de la prueba</legend>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label" for="requestLabCount">Número de peticiones</label>
                                        <input class="form-control" id="requestLabCount" type="number" min="1" max="24" value="9" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="requestLabLimit">Peticiones simultáneas</label>
                                        <select class="form-select" id="requestLabLimit">
                                            <option value="1">1 a la vez (secuencial)</option>
                                            <option value="2">2 a la vez</option>
                                            <option value="3" selected>3 a la vez</option>
                                            <option value="4">4 a la vez</option>
                                            <option value="5">5 a la vez</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="requestLabDelay">Demora máxima por petición</label>
                                        <select class="form-select" id="requestLabDelay">
                                            <option value="300">300 ms</option>
                                            <option value="800" selected>800 ms</option>
                                            <option value="1500">1.5 s</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-check mt-3">
                                    <input class="form-check-input" type="checkbox" id="requestLabErrors">
                                    <label class="form-check-label" for="requestLabErrors">Simular un fallo cada tres peticiones</label>
                                </div>
                                <button class="btn btn-primary mt-3" type="submit">Ejecutar prueba</button>
                            </fieldset>
                        </form>
                    </div>

                    <div class="card card-modern">
                        <div class="card-header-modern"><h5>Resultados</h5></div>
                        <div class="card-body">
                            <p class="text-muted mb-0" id="requestLabStatus" role="status">Ejecuta una prueba para ver los tiempos y resultados.</p>
                            <div class="d-none" id="requestLabProgressPanel">
                                <progress class="request-lab-progress" id="requestLabProgress" value="0" max="1" aria-label="Peticiones terminadas"></progress>
                                <dl class="request-lab-summary mb-0">
                                    <div><dt>En cola</dt><dd id="requestLabQueued">0</dd></div>
                                    <div><dt>En curso</dt><dd id="requestLabRunning">0</dd></div>
                                    <div><dt>Completadas</dt><dd id="requestLabSucceeded">0</dd></div>
                                    <div><dt>Con error</dt><dd id="requestLabFailed">0</dd></div>
                                    <div><dt>Total transcurrido</dt><dd id="requestLabTotal">—</dd></div>
                                </dl>
                            </div>
                        </div>
                        <div class="table-responsive d-none" id="requestLabTable">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th scope="col">Petición</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col">Espera en cola</th>
                                        <th scope="col">Tiempo de respuesta</th>
                                        <th scope="col">Resultado</th>
                                    </tr>
                                </thead>
                                <tbody id="requestLabRows"></tbody>
                            </table>
                        </div>
                    </div>
                </section>

            </div>

            <!-- =================================================
                 VISTAS PARA EMPLEADO (Portal de Autoconsulta)
                 ================================================= -->
            <div id="viewEmpleado" class="d-none">
                <section class="employee-pane d-none" id="paneMiAsistencia">
                    <div class="page-header-simple">
                        <div>
                            <h1>Hola, <span id="empNombreSaludo">colaborador</span></h1>
                            <p>Registra tu asistencia y revisa tus solicitudes.</p>
                        </div>
                        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalSolicitudIncidencia">
                            <i class="bi bi-calendar-plus" aria-hidden="true"></i> Solicitar vacaciones o permiso
                        </button>
                    </div>
                    <div class="row g-4">
                        <div class="col-xl-4">
                            <div class="clock-display-card">
                                <div class="small text-uppercase text-info mb-1"><i class="bi bi-geo-alt"></i> Checador Digital</div>
                                <div class="digital-time" id="liveClockDisplay">12:00:00</div>
                                <div class="digital-date" id="liveDateDisplay">Lunes, 01 de Octubre de 2026</div>

                                <div class="d-flex justify-content-center gap-3 mb-2">
                                    <div class="form-check form-check-inline text-white small">
                                        <input class="form-check-input" type="radio" name="modalidadRadio" id="radioPresencial" value="PRESENCIAL" checked>
                                        <label class="form-check-label" for="radioPresencial">Presencial</label>
                                    </div>
                                    <div class="form-check form-check-inline text-white small">
                                        <input class="form-check-input" type="radio" name="modalidadRadio" id="radioTeletrabajo" value="TELETRABAJO">
                                        <label class="form-check-label" for="radioTeletrabajo">Teletrabajo</label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <button class="btn btn-sm btn-outline-light border-opacity-25" type="button" id="btnCapturarGps">
                                        <i class="bi bi-crosshair"></i> <span id="lblGpsStatus">Ubicación GPS</span>
                                    </button>
                                </div>

                                <button class="btn btn-clock-in" id="btnMarcarAsistencia">
                                    <i class="bi bi-fingerprint fs-4"></i>
                                    <span>Marcar Asistencia</span>
                                </button>

                                <div class="mt-2 text-white-50 small" style="font-size: 0.75rem;" id="clockFeedback">
                                    Registro con sello de tiempo y geolocalización.
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-8">
                            <div class="card card-modern">
                                <div class="card-header-modern">
                                    <h5><i class="bi bi-clock-history text-primary"></i> Registro de asistencias y solicitudes</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-custom table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Fecha</th>
                                                    <th>Tipo</th>
                                                    <th>Modalidad</th>
                                                    <th>Detalle</th>
                                                    <th>Estatus</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tablaMisIncidenciasBody">
                                                <!-- Dinámico -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="employee-pane d-none" id="paneMisRecibos">
                    <div class="page-header-simple">
                        <div>
                            <h1>Mis recibos</h1>
                            <p>Consulta los comprobantes de nómina de tus últimos periodos.</p>
                        </div>
                    </div>
                    <div class="card card-modern mb-4">
                        <div class="card-header-modern">
                            <h5><i class="bi bi-file-earmark-pdf text-primary"></i> Recibos de nómina</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-custom table-hover">
                                    <thead>
                                        <tr>
                                            <th>Periodo</th>
                                            <th>Percepciones</th>
                                            <th>Deducciones</th>
                                            <th>Neto a Recibir</th>
                                            <th>Folio Fiscal</th>
                                            <th class="text-end">Comprobante</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaMisRecibosBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="employee-pane d-none" id="paneMiExpediente">
                    <div class="page-header-simple">
                        <div>
                            <h1>Mi expediente</h1>
                            <p>Consulta tus datos laborales y descarga tu constancia.</p>
                        </div>
                    </div>
                    <div class="card card-modern">
                        <div class="card-header-modern">
                            <h5><i class="bi bi-person-vcard text-primary"></i> Datos laborales</h5>
                        </div>
                        <div class="card-body">
                            <ul class="list-group list-group-flush small">
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Puesto:</span> <strong id="empPuesto">-</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Departamento:</span> <strong id="empDepto">-</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">RFC:</span> <span class="font-monospace text-dark fw-bold" id="empRfc">-</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">CURP:</span> <span class="font-monospace text-dark" id="empCurp">-</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Contrato:</span> <strong id="empContrato">INDETERMINADO</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Cuenta CLABE:</span> <span class="font-monospace text-primary fw-bold" id="empClabe">-</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0">
                                    <span class="text-muted">Salario Diario:</span> <strong class="text-success" id="empSalarioDiario">$0.00</strong>
                                </li>
                                <li class="list-group-item d-flex justify-content-between px-0 bg-light rounded p-2 mt-2">
                                    <span class="text-muted"><i class="bi bi-sun text-warning me-1"></i> Vacaciones Disponibles (LFT):</span>
                                    <strong class="text-primary" id="empVacacionesDisponibles">12 días</strong>
                                </li>
                            </ul>

                            <div class="mt-3 d-flex flex-column gap-2">
                                <button class="btn btn-outline-success btn-sm" id="btnDescargarMiConstancia">
                                    <i class="bi bi-award"></i> Descargar Constancia Laboral
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="employee-pane d-none" id="paneMiClima">
                    <div class="page-header-simple">
                        <div>
                            <h1>Clima</h1>
                            <p>Consulta las condiciones del tiempo por ciudad.</p>
                        </div>
                    </div>
                    <div class="card weather-card-emp mb-4 shadow-sm border-0">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-white bg-opacity-25 text-white border-0 px-2 py-1 small">
                                        <i class="bi bi-cloud-sun me-1"></i> OpenWeatherMap
                                    </span>
                                    <span class="badge bg-success bg-opacity-75 text-white border-0 px-2 py-1 small" id="weatherBadgeStatus">
                                        <i class="bi bi-broadcast me-1"></i> En vivo
                                    </span>
                                    <span class="text-white-50 small d-none d-md-inline" id="weatherSubtitleFuente">Condiciones meteorológicas en tiempo real</span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <div class="input-group input-group-sm" style="max-width: 250px;">
                                        <span class="input-group-text bg-white bg-opacity-20 text-white border-0"><i class="bi bi-geo-alt"></i></span>
                                        <select class="form-select form-select-sm bg-white bg-opacity-20 text-white border-0" id="weatherCitySelect" aria-label="Ciudad para la consulta del clima" style="cursor: pointer;">
                                            <option value="Ciudad de México" class="text-dark" selected>Ciudad de México</option>
                                            <option value="Guadalajara" class="text-dark">Guadalajara</option>
                                            <option value="Monterrey" class="text-dark">Monterrey</option>
                                            <option value="Puebla" class="text-dark">Puebla</option>
                                            <option value="Querétaro" class="text-dark">Querétaro</option>
                                            <option value="Cancún" class="text-dark">Cancún</option>
                                            <option value="Tijuana" class="text-dark">Tijuana</option>
                                            <option value="custom" class="text-dark">🔍 Otra ciudad...</option>
                                        </select>
                                    </div>
                                    <button class="btn btn-sm btn-light bg-opacity-25 text-white border-0" id="btnWeatherGps" title="Detectar clima con mi ubicación GPS">
                                        <i class="bi bi-crosshair"></i> <span class="d-none d-sm-inline">Mi Ubicación GPS</span>
                                    </button>
                                    <button class="btn btn-sm btn-light bg-opacity-25 text-white border-0" id="btnWeatherRefresh" title="Actualizar datos del clima">
                                        <i class="bi bi-arrow-clockwise"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="row align-items-center g-3">
                                <div class="col-md-5 d-flex align-items-center gap-3">
                                    <div class="weather-icon-wrapper p-2 rounded-circle d-flex align-items-center justify-content-center" style="width: 76px; height: 76px;">
                                        <img id="weatherIconImg" src="https://openweathermap.org/img/wn/01d@2x.png" alt="Clima" style="width: 64px; height: 64px;">
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-baseline gap-2">
                                            <span class="display-5 fw-bold mb-0 text-white" id="weatherTempDisplay">--°C</span>
                                            <span class="text-white-50 fs-6" id="weatherCityDisplay">Ciudad de México, MX</span>
                                        </div>
                                        <p class="mb-0 text-white fw-semibold text-capitalize small" id="weatherDescDisplay">Cargando estado del tiempo...</p>
                                    </div>
                                </div>

                                <div class="col-md-7">
                                    <div class="row g-2 text-center text-sm-start">
                                        <div class="col-6 col-sm-3">
                                            <div class="weather-metric-box">
                                                <div class="text-white-50 small" style="font-size: 0.72rem;"><i class="bi bi-thermometer-half text-warning"></i> Sensación</div>
                                                <div class="text-white fw-bold" id="weatherFeelsDisplay">--°C</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <div class="weather-metric-box">
                                                <div class="text-white-50 small" style="font-size: 0.72rem;"><i class="bi bi-droplet text-info"></i> Humedad</div>
                                                <div class="text-white fw-bold" id="weatherHumidityDisplay">--%</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <div class="weather-metric-box">
                                                <div class="text-white-50 small" style="font-size: 0.72rem;"><i class="bi bi-wind text-light"></i> Viento</div>
                                                <div class="text-white fw-bold" id="weatherWindDisplay">-- km/h</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-3">
                                            <div class="weather-metric-box">
                                                <div class="text-white-50 small" style="font-size: 0.72rem;"><i class="bi bi-arrows-expand text-success"></i> Min / Max</div>
                                                <div class="text-white fw-bold" id="weatherMinMaxDisplay">--° / --°</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

        </main>

    </div>

    <!-- =====================================================
         MODALES
         ===================================================== -->

    <!-- Modal: Nuevo Empleado -->
    <div class="modal fade" id="modalNuevoEmpleado" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus text-primary"></i> Registrar Nuevo Empleado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formNuevoEmpleado">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nombre Completo *</label>
                                <input type="text" class="form-control" name="nombre" placeholder="Ej. Roberto Sánchez Díaz" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">RFC *</label>
                                <input type="text" class="form-control text-uppercase" name="rfc" placeholder="SADR900101XYZ" maxlength="13" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">CURP *</label>
                                <input type="text" class="form-control text-uppercase" name="curp" placeholder="SADR900101HDFR01" maxlength="18" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Puesto *</label>
                                <input type="text" class="form-control" name="puesto" placeholder="Ej. Desarrollador Web" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Departamento *</label>
                                <select class="form-select" name="departamento" required>
                                    <option value="">Seleccione...</option>
                                    <option value="Tecnología">Tecnología e Informática</option>
                                    <option value="Recursos Humanos">Recursos Humanos</option>
                                    <option value="Finanzas">Finanzas y Contabilidad</option>
                                    <option value="Operaciones">Operaciones</option>
                                    <option value="Dirección General">Dirección General</option>
                                    <option value="Marketing">Marketing y Ventas</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tipo Contrato *</label>
                                <select class="form-select" name="tipo_contrato" required>
                                    <option value="TIEMPO INDETERMINADO">Tiempo Indeterminado</option>
                                    <option value="OBRA DETERMINADA">Obra Determinada</option>
                                    <option value="TIEMPO DETERMINADO">Tiempo Determinado</option>
                                    <option value="PERIODO DE PRUEBA">Periodo de Prueba</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Salario Diario (MXN) *</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="1" class="form-control" name="salario_diario" placeholder="650.00" required>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Cuenta CLABE (18 dígitos) *</label>
                                <input type="text" class="form-control font-monospace" name="cuenta_clabe" placeholder="012180001234567890" maxlength="18" minlength="18" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Fecha de Ingreso *</label>
                                <input type="date" class="form-control" name="fecha_ingreso" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="col-12 mt-2 pt-2 border-top">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="checkCrearUsuario" name="crear_usuario" checked>
                                    <label class="form-check-label fw-semibold small" for="checkCrearUsuario">Crear usuario para portal de autoconsulta</label>
                                </div>
                            </div>
                            <div class="col-md-12" id="boxEmailUsuario">
                                <label class="form-label small fw-semibold">Correo de Acceso</label>
                                <input type="email" class="form-control" name="email" placeholder="empleado@empresa.com">
                                <small class="text-muted">Contraseña por defecto: <strong>123456</strong>.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Guardar Empleado</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Nueva Incidencia (Admin/RH) -->
    <div class="modal fade" id="modalNuevaIncidencia" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-calendar-plus text-primary"></i> Registrar Incidencia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formNuevaIncidencia">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Empleado *</label>
                            <select class="form-select" name="empleado_id" id="incidenciaEmpleadoSelect" required>
                                <!-- Dinámico -->
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tipo *</label>
                                <select class="form-select" name="tipo" id="incidenciaTipoSelect" required>
                                    <option value="ASISTENCIA">ASISTENCIA (Checador)</option>
                                    <option value="HORA_EXTRA">HORA EXTRA</option>
                                    <option value="FALTA">FALTA</option>
                                    <option value="RETARDO">RETARDO</option>
                                    <option value="VACACIONES">VACACIONES</option>
                                    <option value="INCAPACIDAD">INCAPACIDAD MÉDICA</option>
                                    <option value="PERMISO">PERMISO</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Fecha *</label>
                                <input type="date" class="form-control" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Modalidad *</label>
                                <select class="form-select" name="modalidad">
                                    <option value="PRESENCIAL">Presencial (Sede)</option>
                                    <option value="TELETRABAJO">Teletrabajo</option>
                                </select>
                            </div>
                            <div class="col-6 d-none" id="boxHorasExtraInput">
                                <label class="form-label small fw-semibold">Horas Extra</label>
                                <input type="number" step="0.5" min="0.5" max="12" class="form-control" name="horas_extra" value="2.0">
                            </div>
                        </div>
                        <div class="row g-2 mb-3 d-none" id="boxIncapacidadInput">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Ramo Incapacidad</label>
                                <select class="form-select" name="tipo_incapacidad">
                                    <option value="ENFERMEDAD GENERAL">Enfermedad General</option>
                                    <option value="RIESGO DE TRABAJO">Riesgo de Trabajo</option>
                                    <option value="MATERNIDAD">Maternidad</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Folio IMSS</label>
                                <input type="text" class="form-control text-uppercase" name="folio_medico" placeholder="IMSS-123456">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Observaciones</label>
                            <textarea class="form-control" name="observaciones" rows="2" placeholder="Detalle justificativo..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-circle"></i> Guardar Incidencia</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Solicitud de Incidencia (Empleado) -->
    <div class="modal fade" id="modalSolicitudIncidencia" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-send text-primary"></i> Solicitud de Incidencia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formSolicitudEmpleado">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Tipo de Solicitud *</label>
                            <select class="form-select" name="tipo" id="solicitudTipoSelect" required>
                                <option value="VACACIONES">Día de Vacaciones</option>
                                <option value="HORA_EXTRA">Reporte de Horas Extra</option>
                                <option value="INCAPACIDAD">Incapacidad Médica IMSS</option>
                                <option value="PERMISO">Permiso Personal</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Fecha *</label>
                            <input type="date" class="form-control" name="fecha" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="mb-3 d-none" id="boxSolicitudHorasExtra">
                            <label class="form-label small fw-semibold">Horas Trabajadas</label>
                            <input type="number" step="0.5" min="0.5" max="10" class="form-control" name="horas_extra" value="2.0">
                        </div>
                        <div class="row g-2 mb-3 d-none" id="boxSolicitudIncapacidad">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Ramo Incapacidad</label>
                                <select class="form-select" name="tipo_incapacidad">
                                    <option value="ENFERMEDAD GENERAL">Enfermedad General</option>
                                    <option value="RIESGO DE TRABAJO">Riesgo de Trabajo</option>
                                    <option value="MATERNIDAD">Maternidad</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Folio IMSS</label>
                                <input type="text" class="form-control text-uppercase" name="folio_medico" placeholder="MED-123456">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Justificación *</label>
                            <textarea class="form-control" name="observaciones" rows="2" placeholder="Escribe el motivo..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send-check"></i> Enviar Solicitud</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Ajuste Manual Justificado (Auditoría) -->
    <div class="modal fade" id="modalAjusteManual" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square text-primary"></i> Ajuste Manual Justificado</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAjusteManual">
                    <input type="hidden" name="detalle_id" id="ajusteDetalleId">
                    <div class="modal-body">
                        <div class="mb-2">
                            <span class="text-muted small">Colaborador:</span>
                            <strong id="ajusteEmpleadoNombre" class="d-block fs-6">-</strong>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Bono ($)</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="bonos" id="ajusteBonos" value="0.00">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Deducción Préstamo ($)</label>
                                <input type="number" step="0.01" min="0" class="form-control" name="deduccion_prestamo" id="ajustePrestamo" value="0.00">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ajuste Neto ($)</label>
                            <input type="number" step="0.01" class="form-control" name="ajuste_manual" id="ajusteNeto" value="0.00">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-danger">Justificación de Auditoría *</label>
                            <textarea class="form-control" name="justificacion" id="ajusteJustificacion" rows="2" placeholder="Motivo del ajuste conforme a políticas internas..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-circle"></i> Aplicar Ajuste</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Expediente Digital Completo -->
    <div class="modal fade" id="modalExpediente" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-person text-primary"></i> Expediente Digital</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="modalExpedienteContent">
                    <!-- Dinámico -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Constancia Laboral Oficial Membretada -->
    <div class="modal fade" id="modalConstanciaLaboral" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header no-print">
                    <h5 class="modal-title fw-bold"><i class="bi bi-award text-primary"></i> Constancia Laboral Oficial</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="modalConstanciaPrintable">
                    <!-- Dinámico -->
                </div>
                <div class="modal-footer no-print">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimir Constancia / Guardar PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Nuevo Periodo de Nómina -->
    <div class="modal fade" id="modalNuevoPeriodo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-calendar-event text-primary"></i> Apertura de Periodo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formNuevoPeriodo">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Código *</label>
                            <input type="text" class="form-control text-uppercase" name="periodo" placeholder="Ej. 2026-Q2" required>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Inicio *</label>
                                <input type="date" class="form-control" name="fecha_inicio" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Fin *</label>
                                <input type="date" class="form-control" name="fecha_fin" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Abrir Periodo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Visor Recibo CFDI 4.0 -->
    <div class="modal fade" id="modalRecibo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header no-print">
                    <h5 class="modal-title fw-bold"><i class="bi bi-receipt text-primary"></i> Recibo de Nómina CFDI 4.0</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="modalReciboPrintable">
                    <!-- Dinámico -->
                </div>
                <div class="modal-footer no-print">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" class="btn btn-outline-info btn-sm" id="btnDescargarXmlRecibo" target="_blank">
                        <i class="bi bi-file-code"></i> Descargar XML CFDI
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimir Recibo / Guardar PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Arquitectura & Servicios (Tabla Entradas y Salidas - Página 6) -->
    <div class="modal fade" id="modalMapaServicios" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-diagram-3-fill text-primary"></i> Arquitectura de Servicios (Páginas 2 a 8 del Documento)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-dark small">
                                <tr>
                                    <th>Servicio</th>
                                    <th>Entradas Requeridas</th>
                                    <th>Salidas Generadas</th>
                                    <th>Mecanismo de Comunicación</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                                <tr>
                                    <td class="fw-bold text-primary">1. Empleados y Expediente (HR Core)</td>
                                    <td>Datos personales, contrato, puesto, salario base, cuenta CLABE.</td>
                                    <td>Perfil completo, historial laboral, SDI y constancias laborales.</td>
                                    <td><span class="badge bg-light text-dark border">Subgrafo GraphQL</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-info">2. Incidencias y Asistencia</td>
                                    <td>ID empleado, reloj checador (GPS/IP), horas extra, incapacidades.</td>
                                    <td>Resumen de incidencias por periodo (días trabajados, horas extra, faltas).</td>
                                    <td><span class="badge bg-light text-dark border">Subgrafo GraphQL</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-warning text-dark">3. Motor de Cálculo</td>
                                    <td>Resumen incidencias, sueldo base, tablas fiscales/ISR vigentes.</td>
                                    <td>Desglose de pre-nómina (monto bruto, percepciones, deducciones, neto).</td>
                                    <td><span class="badge text-white" style="background:#7c3aed;">Emite: NominaAprobada</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-success">4. Timbrado Fiscal</td>
                                    <td>Pre-nómina autorizada, certificados de sello digital (CSD).</td>
                                    <td>XML timbrado fiscalmente, UUID (Folio Fiscal), Sello SAT y estatus.</td>
                                    <td><span class="badge bg-success">Emite: ReciboTimbrado</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-primary">5. Dispersión y Pagos</td>
                                    <td>Lista de pagos netos aprobados, cuentas CLABE destino, convenio.</td>
                                    <td>Archivo de dispersión (Layout bancario) y comprobante de transferencia.</td>
                                    <td><span class="badge bg-info text-dark">Escucha: ReciboTimbrado</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-danger">6. Notificaciones</td>
                                    <td>Evento "Nómina Timbrada", ID recibo, canal (email/push/portal).</td>
                                    <td>Representación gráfica (PDF del recibo), estatus de entrega y notificación.</td>
                                    <td><span class="badge bg-info text-dark">Escucha: ReciboTimbrado</span></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-secondary">7. Usuarios e Identidad (Auth)</td>
                                    <td>Credenciales (email/contraseña), token de autenticación.</td>
                                    <td>Token de acceso seguro (JWT), perfil de rol (ADMIN, RH, AUDITOR, EMPLEADO).</td>
                                    <td><span class="badge bg-dark">RBAC Seguro</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Editar Regla Fiscal (Admin) -->
    <div class="modal fade" id="modalEditarReglaFiscal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-sliders text-primary"></i> Modificar Parámetro Fiscal</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditarReglaFiscal">
                    <input type="hidden" name="clave" id="reglaClaveInput">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nombre del Parámetro</label>
                            <input type="text" class="form-control form-control-sm" id="reglaNombreInput" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nuevo Valor *</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.0001" min="0" class="form-control" name="valor" id="reglaValorInput" required>
                                <span class="input-group-text" id="reglaUnidadInput">%</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-danger">Motivo de Auditoría *</label>
                            <textarea class="form-control form-control-sm" name="motivo" rows="2" placeholder="Ej. Actualización conforme a publicación del DOF..." required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-circle"></i> Guardar y Auditar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Configuración & Diagnóstico del PAC ProFact -->
    <div class="modal fade" id="modalProfactConfig" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cloud-check-fill text-info me-1"></i> Configuración del PAC ProFact (Web Service SOAP)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formProfactConfig">
                    <div class="modal-body p-4">
                        <!-- Tarjeta de Diagnóstico y Estado en Vivo -->
                        <div class="card bg-light border-0 p-3 mb-4 rounded-3">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div>
                                    <span class="fw-bold small text-dark"><i class="bi bi-activity text-success me-1"></i> Estado del Servicio ProFact:</span>
                                    <span class="badge bg-success" id="pacStatusBadge">ONLINE</span>
                                    <span class="badge bg-secondary ms-1" id="pacAmbienteBadge">SANDBOX</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-info text-dark fw-bold d-flex align-items-center gap-1 shadow-sm" id="btnTestConexionProfact">
                                    <i class="bi bi-lightning-charge-fill"></i> Probar Conexión en Vivo
                                </button>
                            </div>
                            <div class="small text-muted mb-2 font-monospace" style="font-size: 0.75rem;" id="pacEndpointDesc">
                                Endpoint: https://pruebas.timbracfdi33.mx/Timbrado.asmx?wsdl
                            </div>
                            <div class="p-2 bg-white rounded border small" id="pacTestOutput" style="min-height: 48px; font-size: 0.8rem;">
                                Haz clic en "Probar Conexión en Vivo" para consultar el Web Service de ProFact y tus timbres disponibles.
                            </div>
                        </div>

                        <!-- Formulario de Parámetros de Integración -->
                        <h6 class="fw-bold text-dark small mb-3"><i class="bi bi-sliders me-1"></i> Parámetros de Timbrado Fiscal</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Ambiente de Operación *</label>
                                <select class="form-select form-select-sm" name="ambiente" id="profactAmbienteSelect">
                                    <option value="SANDBOX">Sandbox de Pruebas (ProFact Test Server)</option>
                                    <option value="PRODUCCION">Producción (Timbres Oficiales SAT)</option>
                                    <option value="SIMULADO">Simulador Local (Desarrollo Offline)</option>
                                </select>
                                <small class="text-muted" style="font-size: 0.72rem;">En Sandbox no se consumen folios reales del SAT.</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Usuario Integrador (Token ProFact) *</label>
                                <input type="text" class="form-control form-control-sm font-monospace" name="usuario_integrador" id="profactUsuarioIntegradorInput" placeholder="Token asignado por ProFact">
                                <small class="text-muted" style="font-size: 0.72rem;">Proporcionado en tu kit de integración de ProFact.</small>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">RFC Emisor *</label>
                                <input type="text" class="form-control form-control-sm text-uppercase" name="rfc_emisor" id="profactRfcEmisorInput" value="NOM210315AB1" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold text-muted">Razón Social Emisor *</label>
                                <input type="text" class="form-control form-control-sm" name="razon_social_emisor" id="profactRazonSocialInput" value="SISTEMA DE NOMINAS Y PERSONAL S.A. DE C.V." required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Régimen Fiscal *</label>
                                <select class="form-select form-select-sm" name="regimen_fiscal_emisor" id="profactRegimenInput">
                                    <option value="601">601 - General de Ley Personas Morales</option>
                                    <option value="605">605 - Sueldos y Salarios e Ingresos Asimilados</option>
                                    <option value="612">612 - Personas Físicas con Actividades Empresariales</option>
                                    <option value="626">626 - Régimen Simplificado de Confianza (RESICO)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Lugar de Expedición (Código Postal) *</label>
                                <input type="text" class="form-control form-control-sm" name="lugar_expedicion" id="profactLugarExpedicionInput" value="06600" maxlength="5" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Guardar Configuración</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Nueva Factura CFDI 4.0 -->
    <div class="modal fade" id="modalNuevaFactura" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-plus text-primary me-1"></i> Nueva Factura Electrónica CFDI 4.0</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formNuevaFactura">
                    <div class="modal-body p-4">
                        <h6 class="fw-bold small text-dark mb-3"><i class="bi bi-building me-1"></i> Datos del Cliente (Receptor)</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold text-muted">Nombre o Razón Social *</label>
                                <input type="text" class="form-control form-control-sm" name="cliente_nombre" placeholder="Ej. EMPRESAS UNIDAS DEL NORTE S.A. DE C.V." required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">RFC Cliente *</label>
                                <input type="text" class="form-control form-control-sm text-uppercase" name="cliente_rfc" placeholder="EUN190520AB3" maxlength="13" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Código Postal Receptor *</label>
                                <input type="text" class="form-control form-control-sm" name="cliente_domicilio_fiscal" placeholder="06600" maxlength="5" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Uso de CFDI *</label>
                                <select class="form-select form-select-sm" name="cliente_uso_cfdi" required>
                                    <option value="G03">G03 - Gastos en general</option>
                                    <option value="G01">G01 - Adquisición de mercancías</option>
                                    <option value="G02">G02 - Devoluciones, descuentos o bonificaciones</option>
                                    <option value="P01">P01 - Por definir</option>
                                    <option value="CP01">CP01 - Pagos</option>
                                    <option value="S01">S01 - Sin efectos fiscales</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold text-muted">Régimen Fiscal *</label>
                                <select class="form-select form-select-sm" name="cliente_regimen_fiscal" required>
                                    <option value="601">601 - General de Ley Personas Morales</option>
                                    <option value="612">612 - Personas Físicas con Actividades Empresariales</option>
                                    <option value="626">626 - Régimen Simplificado de Confianza (RESICO)</option>
                                    <option value="603">603 - Personas Morales con Fines no Lucrativos</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Forma de Pago *</label>
                                <select class="form-select form-select-sm" name="forma_pago" required>
                                    <option value="03">03 - Transferencia electrónica de fondos (SPEI)</option>
                                    <option value="01">01 - Efectivo</option>
                                    <option value="04">04 - Tarjeta de crédito</option>
                                    <option value="28">28 - Tarjeta de débito</option>
                                    <option value="99">99 - Por definir</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Método de Pago *</label>
                                <select class="form-select form-select-sm" name="metodo_pago" required>
                                    <option value="PUE">PUE - Pago en una sola exhibición</option>
                                    <option value="PPD">PPD - Pago en parcialidades o diferido</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold small text-dark mb-0"><i class="bi bi-box-seam me-1"></i> Concepto Facturado</h6>
                        </div>
                        <div class="row g-2 mb-3 bg-light p-3 rounded">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-muted">Clave SAT *</label>
                                <input type="text" class="form-control form-control-sm" name="concepto_clave" value="84111500" placeholder="84111500" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-muted">Descripción del Servicio / Producto *</label>
                                <input type="text" class="form-control form-control-sm" name="concepto_descripcion" value="Servicios de procesamiento y cálculo de nómina corporativa" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold text-muted">Cantidad *</label>
                                <input type="number" step="1" min="1" class="form-control form-control-sm" name="concepto_cantidad" id="facturaCantidadInput" value="1" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold text-muted">Precio Unitario *</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text">$</span>
                                    <input type="number" step="0.01" min="1" class="form-control" name="concepto_valor_unitario" id="facturaPrecioInput" value="12500.00" required>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen de Totales -->
                        <div class="d-flex justify-content-end">
                            <div class="p-3 bg-light rounded text-end" style="min-width: 250px;">
                                <div class="small d-flex justify-content-between">
                                    <span class="text-muted">Subtotal:</span> <strong id="lblFacturaSubtotal">$12,500.00</strong>
                                </div>
                                <div class="small d-flex justify-content-between">
                                    <span class="text-muted">IVA (16%):</span> <strong id="lblFacturaIva">$2,000.00</strong>
                                </div>
                                <div class="fs-6 fw-bold text-success d-flex justify-content-between border-top pt-1 mt-1">
                                    <span>Total:</span> <span id="lblFacturaTotal">$14,500.00 MXN</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save"></i> Guardar Factura</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Visor de Factura CFDI 4.0 (Printable / PDF) -->
    <div class="modal fade" id="modalVisorFactura" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header no-print">
                    <h5 class="modal-title fw-bold"><i class="bi bi-receipt text-primary me-1"></i> Factura Electrónica CFDI 4.0 (PAC ProFact)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4" id="modalFacturaPrintable">
                    <!-- Dinámico -->
                </div>
                <div class="modal-footer no-print">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                    <a href="#" class="btn btn-outline-info btn-sm" id="btnDescargarXmlFactura" target="_blank">
                        <i class="bi bi-file-code"></i> Descargar XML
                    </a>
                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                        <i class="bi bi-printer"></i> Imprimir Factura / Guardar PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Selector Demo Interactivo (Roles y Membresías Bronce / Plata / Oro) -->
    <div class="modal fade" id="modalSelectorDemo" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white p-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="p-2 bg-primary rounded text-white" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="bi bi-person-gear"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Selector de Entorno Demo: Rol &amp; Membresía</h5>
                            <span class="small text-white-50">Prueba NóminaPay alternando roles y niveles de servicio en tiempo real.</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light">
                    <!-- Nav Tabs del Selector Demo -->
                    <ul class="nav nav-pills nav-fill mb-4 p-1 bg-white rounded shadow-sm border" id="demoSwitcherTabs">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold py-2" data-bs-toggle="pill" data-bs-target="#tabDemoRoles">
                                <i class="bi bi-people-fill me-1"></i> 1. Cambiar Rol de Usuario
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold py-2" data-bs-toggle="pill" data-bs-target="#tabDemoPlanes">
                                <i class="bi bi-trophy-fill me-1 text-warning"></i> 2. Planes de Servicio (Bronce, Plata, Oro)
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- PESTAÑA 1: SELECTOR DE ROL -->
                        <div class="tab-pane fade show active" id="tabDemoRoles">
                            <div class="alert alert-info d-flex align-items-center gap-2 mb-3 py-2">
                                <i class="bi bi-info-circle-fill fs-5"></i>
                                <span class="small">Haz clic en cualquiera de los 4 perfiles para cambiar de identidad inmediatamente sin necesidad de ingresar contraseña.</span>
                            </div>

                            <div class="row g-3">
                                <!-- Rol Admin -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="role-select-card" id="cardRoleAdmin" onclick="switchUserRoleDemo('ADMIN')">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-primary text-uppercase px-2 py-1">ADMIN</span>
                                            <i class="bi bi-shield-check text-primary fs-3"></i>
                                        </div>
                                        <h6 class="fw-bold mb-1">Administrador</h6>
                                        <p class="text-muted small mb-2">admin@nominas.com</p>
                                        <ul class="small text-muted ps-3 mb-3" style="font-size: 0.78rem;">
                                            <li>Control total de todos los servicios</li>
                                            <li>Timbrado fiscal y dispersión SPEI</li>
                                            <li>Configuración de PAC y auditoría</li>
                                        </ul>
                                        <button type="button" class="btn btn-sm btn-outline-primary w-100 fw-semibold">
                                            Seleccionar Admin
                                        </button>
                                    </div>
                                </div>

                                <!-- Rol RH -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="role-select-card" id="cardRoleRH" onclick="switchUserRoleDemo('RH')">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-info text-dark text-uppercase px-2 py-1">RH</span>
                                            <i class="bi bi-people text-info fs-3"></i>
                                        </div>
                                        <h6 class="fw-bold mb-1">Recursos Humanos</h6>
                                        <p class="text-muted small mb-2">rh@nominas.com</p>
                                        <ul class="small text-muted ps-3 mb-3" style="font-size: 0.78rem;">
                                            <li>Altas y expedientes de personal</li>
                                            <li>Aprobación de incidencias y checador</li>
                                            <li>Cálculo de nómina y ProFact</li>
                                        </ul>
                                        <button type="button" class="btn btn-sm btn-outline-info w-100 fw-semibold">
                                            Seleccionar RH
                                        </button>
                                    </div>
                                </div>

                                <!-- Rol Auditor -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="role-select-card" id="cardRoleAuditor" onclick="switchUserRoleDemo('AUDITOR')">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-warning text-dark text-uppercase px-2 py-1">AUDITOR</span>
                                            <i class="bi bi-search text-warning fs-3"></i>
                                        </div>
                                        <h6 class="fw-bold mb-1">Auditor Fiscal</h6>
                                        <p class="text-muted small mb-2">auditor@nominas.com</p>
                                        <ul class="small text-muted ps-3 mb-3" style="font-size: 0.78rem;">
                                            <li>Solo lectura y auditoría estricta</li>
                                            <li>Revisión de timbres y cálculos</li>
                                            <li>Consulta de Audit Trail SAT</li>
                                        </ul>
                                        <button type="button" class="btn btn-sm btn-outline-warning text-dark w-100 fw-semibold">
                                            Seleccionar Auditor
                                        </button>
                                    </div>
                                </div>

                                <!-- Rol Empleado -->
                                <div class="col-md-6 col-lg-3">
                                    <div class="role-select-card" id="cardRoleEmpleado" onclick="switchUserRoleDemo('EMPLEADO')">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge bg-success text-uppercase px-2 py-1">EMPLEADO</span>
                                            <i class="bi bi-person-badge text-success fs-3"></i>
                                        </div>
                                        <h6 class="fw-bold mb-1">Colaborador</h6>
                                        <p class="text-muted small mb-2">empleado@nominas.com</p>
                                        <ul class="small text-muted ps-3 mb-3" style="font-size: 0.78rem;">
                                            <li>Portal de autoconsulta personal</li>
                                            <li>Checador GPS con recompensas 🪙</li>
                                            <li>Descarga de recibos CFDI y clima</li>
                                        </ul>
                                        <button type="button" class="btn btn-sm btn-outline-success w-100 fw-semibold">
                                            Seleccionar Empleado
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PESTAÑA 2: SELECTOR DE PLANES (BRONCE, PLATA, ORO) -->
                        <div class="tab-pane fade" id="tabDemoPlanes">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0">Nivel de Servicio Activo: <span class="badge" id="lblPlanActivoModal">ORO</span></h6>
                                    <small class="text-muted">Cambia el plan para experimentar cómo se habilitan o restringen las funciones.</small>
                                </div>
                                <span class="badge bg-dark px-3 py-2 text-white"><i class="bi bi-lightning-charge text-warning"></i> Cambios en caliente</span>
                            </div>

                            <div class="row g-3">
                                <!-- PLAN BRONCE -->
                                <div class="col-lg-4">
                                    <div class="plan-card plan-card-bronce p-4 h-100 d-flex flex-column" id="cardPlanBronce">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge plan-badge-bronce px-3 py-1 fs-6">BRONCE 🥉</span>
                                            <span class="text-muted small">Gratuito</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Plan Emprendedor</h5>
                                        <p class="text-muted small mb-3">Micronegocios y startups con nómina básica.</p>

                                        <div class="p-2 bg-light rounded small mb-3 border">
                                            <strong>Límite:</strong> Hasta 5 colaboradores
                                        </div>

                                        <ul class="list-unstyled small text-muted flex-grow-1 mb-4" style="line-height: 1.6;">
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Hasta 5 empleados en nómina</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Cálculo fiscal de ISR e IMSS</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Checador de asistencias básico</li>
                                            <li class="mb-2 text-danger"><i class="bi bi-x-circle-fill me-2"></i> Timbrado ProFact requiere 10 NC/recibo</li>
                                            <li class="mb-2 text-danger"><i class="bi bi-x-circle-fill me-2"></i> Layouts bancarios SPEI bloqueados (20 NC)</li>
                                            <li class="mb-2 text-danger"><i class="bi bi-x-circle-fill me-2"></i> Facturación comercial desactivada</li>
                                            <li class="mb-2 text-danger"><i class="bi bi-x-circle-fill me-2"></i> Consola GraphQL y Broker desactivados</li>
                                        </ul>

                                        <button type="button" class="btn btn-outline-dark w-100 fw-bold btn-switch-plan" data-plan="BRONCE" onclick="switchMembershipPlan('BRONCE')">
                                            Activar Plan Bronce
                                        </button>
                                    </div>
                                </div>

                                <!-- PLAN PLATA -->
                                <div class="col-lg-4">
                                    <div class="plan-card plan-card-plata p-4 h-100 d-flex flex-column" id="cardPlanPlata">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge plan-badge-plata px-3 py-1 fs-6">PLATA 🥈</span>
                                            <span class="text-muted small fw-bold">$499 MXN / mes</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Plan Pyme Avanzada</h5>
                                        <p class="text-muted small mb-3">Empresas en expansión con timbrado y dispersión.</p>

                                        <div class="p-2 bg-light rounded small mb-3 border">
                                            <strong>Límite:</strong> Hasta 15 colaboradores
                                        </div>

                                        <ul class="list-unstyled small text-muted flex-grow-1 mb-4" style="line-height: 1.6;">
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Hasta 15 colaboradores en plantilla</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Timbrado ProFact incluido (30 timbres)</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Layouts bancarios SPEI habilitados</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Facturación comercial (hasta 10 facturas)</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Checador GPS y Clima OpenWeatherMap</li>
                                            <li class="mb-2 text-success"><i class="bi bi-check-circle-fill me-2"></i> Auditoría completa (Audit Trail)</li>
                                            <li class="mb-2 text-danger"><i class="bi bi-x-circle-fill me-2"></i> Consola GraphQL y Broker desactivados</li>
                                        </ul>

                                        <button type="button" class="btn btn-outline-secondary w-100 fw-bold btn-switch-plan" data-plan="PLATA" onclick="switchMembershipPlan('PLATA')">
                                            Activar Plan Plata
                                        </button>
                                    </div>
                                </div>

                                <!-- PLAN ORO -->
                                <div class="col-lg-4">
                                    <div class="plan-card plan-card-oro p-4 h-100 d-flex flex-column active-plan" id="cardPlanOro">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="badge plan-badge-oro px-3 py-1 fs-6">ORO 🥇 VIP</span>
                                            <span class="text-warning-emphasis small fw-bold">$1,299 MXN / mes</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Plan Corporativo Total</h5>
                                        <p class="text-muted small mb-3">Acceso total a todos los servicios sin límites.</p>

                                        <div class="p-2 rounded small mb-3 border border-warning" style="background: #fffbeb;">
                                            <strong class="text-warning-emphasis">Todo ILIMITADO:</strong> Sin topes de personal
                                        </div>

                                        <ul class="list-unstyled small text-muted flex-grow-1 mb-4" style="line-height: 1.6;">
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> Colaboradores ILIMITADOS</li>
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> Timbrado ProFact ILIMITADO</li>
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> Facturación Comercial ILIMITADA</li>
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> Dispersión masiva SPEI multbanco</li>
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> Subgrafo GraphQL &amp; Broker en tiempo real</li>
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> Auditoría forense SAT de eventos</li>
                                            <li class="mb-2 text-success fw-semibold"><i class="bi bi-check-circle-fill me-2"></i> +20% NóminaCoins extra al recargar</li>
                                        </ul>

                                        <button type="button" class="btn btn-warning w-100 fw-bold btn-switch-plan text-dark shadow-sm" data-plan="ORO" onclick="switchMembershipPlan('ORO')">
                                            <i class="bi bi-trophy-fill me-1"></i> Plan Activo (Oro)
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Billetera Virtual NóminaCoins (🪙 NC) y Tienda de Beneficios -->
    <div class="modal fade" id="modalBilleteraCoins" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header text-white p-3" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fs-3">🪙</span>
                        <div>
                            <h5 class="modal-title fw-bold mb-0">Billetera NóminaCoins (NC)</h5>
                            <span class="small text-white-50">Moneda interna oficial de NóminaPay para servicios, certificaciones y recompensas.</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4 bg-light">
                    <!-- Tarjeta Hero de Saldo -->
                    <div class="wallet-hero-card mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <span class="text-white-50 small text-uppercase fw-semibold"><i class="bi bi-wallet2 me-1"></i> Saldo Disponible</span>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <h1 class="display-4 fw-bold mb-0 text-warning" id="walletHeroSaldo">250</h1>
                                    <span class="fs-4 text-warning-emphasis fw-bold">NC</span>
                                </div>
                                <div class="small text-white-50 mt-1">
                                    Ganadas: <span class="text-white fw-semibold" id="walletTotalGanado">250 NC</span> &bull; 
                                    Gastadas: <span class="text-white fw-semibold" id="walletTotalGastado">0 NC</span>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2 text-sm-end">
                                <span class="text-white-50 small">Recarga rápida en Modo Demo:</span>
                                <div class="btn-group shadow-sm">
                                    <button class="btn btn-sm btn-outline-warning text-white fw-bold" onclick="recargarMonedasDemo(50)">+50 NC</button>
                                    <button class="btn btn-sm btn-warning text-dark fw-bold" onclick="recargarMonedasDemo(100)">+100 NC</button>
                                    <button class="btn btn-sm btn-outline-warning text-white fw-bold" onclick="recargarMonedasDemo(500)">+500 NC</button>
                                </div>
                                <span class="text-warning small" id="walletBonoOroMsg" style="font-size: 0.72rem;">
                                    <i class="bi bi-star-fill"></i> ¡Bono VIP Oro: +20% adicional en recargas!
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Pestañas de la Billetera -->
                    <ul class="nav nav-tabs nav-fill mb-3" id="walletTabs">
                        <li class="nav-item">
                            <button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tabWalletTienda">
                                <i class="bi bi-bag-check-fill me-1 text-primary"></i> Tienda de Servicios y Beneficios
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tabWalletHistorial">
                                <i class="bi bi-clock-history me-1 text-secondary"></i> Historial de Transacciones
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- PESTAÑA: TIENDA DE RECOMPENSAS / SERVICIOS -->
                        <div class="tab-pane fade show active" id="tabWalletTienda">
                            <div class="alert alert-light border small text-muted py-2 mb-3 d-flex align-items-center justify-content-between">
                                <span><i class="bi bi-lightbulb-fill text-warning me-1"></i> Puedes gastar tus NóminaCoins en servicios para la empresa o beneficios laborales para colaboradores.</span>
                                <span class="badge bg-secondary" id="badgeTotalItemsTienda">9 disponibles</span>
                            </div>

                            <div class="row g-3" id="contenedorCatalogoMonedas">
                                <!-- Dinámico -->
                            </div>
                        </div>

                        <!-- PESTAÑA: HISTORIAL DE TRANSACCIONES -->
                        <div class="tab-pane fade" id="tabWalletHistorial">
                            <div class="table-responsive bg-white rounded border">
                                <table class="table table-sm table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Tipo</th>
                                            <th>Concepto</th>
                                            <th>Categoría</th>
                                            <th class="text-end">Monto</th>
                                            <th class="text-end">Saldo Resultante</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaHistorialMonedasBody">
                                        <!-- Dinámico -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Cliente Frontend SPA JS -->
    <script src="js/app.js?v=<?php echo time(); ?>"></script>
    <script src="js/request-lab.js?v=<?php echo filemtime(__DIR__ . '/js/request-lab.js'); ?>" type="module"></script>
</body>
</html>
