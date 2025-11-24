<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($title) ? htmlspecialchars($title) : "Sistema de Gestión"; ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="wrapper d-flex">
        <!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header">
                <h3><i class="bi bi-folder-fill me-2"></i><span>DocForense</span></h3>
                <small>Sistema de Documentos</small>
            </div>
            
            <ul class="list-unstyled components">
    <li>
        <a href="index.php?pagina=dashboard" 
           class="<?php echo (!isset($_GET['pagina']) || $_GET['pagina'] == 'dashboard') ? 'active' : ''; ?>">
            <i class="bi bi-speedometer2"></i> <span>Dashboard</span>
        </a>
    </li>
    <li>
        <a href="index.php?pagina=documentos" 
           class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'documentos') ? 'active' : ''; ?>">
            <i class="bi bi-files"></i> <span>Documentos</span>
        </a>
    </li>
    <li>
        <a href="index.php?pagina=clasificaciones" 
           class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'clasificaciones') ? 'active' : ''; ?>">
            <i class="bi bi-folder"></i> <span>Clasificaciones</span>
        </a>
    </li>
    <li>
        <a href="index.php?pagina=analistas" 
           class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'analistas') ? 'active' : ''; ?>">
            <i class="bi bi-people"></i> <span>Analistas</span>
        </a>
    </li>
    <li>
        <a href="index.php?pagina=reportes" class="<?= isset($_GET['pagina']) && $_GET['pagina'] == 'reportes' ? 'active' : '' ?>">
        <i class="bi bi-graph-up"></i> <span>Reportes</span>
        </a>
    </li>
    <li>
        <a href="index.php?pagina=asignaciones" 
           class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'asignaciones') ? 'active' : ''; ?>">
            <i class="bi bi-journal-text"></i> <span>Asignaciones</span>
        </a>
    </li>
    <li>
        <a href="index.php?pagina=configuracion" class="<?= isset($_GET['pagina']) && $_GET['pagina'] == 'configuracion' ? 'active' : '' ?>">
        <i class="bi bi-gear"></i> <span>Configuración</span>
        </a>
    </li>
</ul>


        </nav>

        <!-- Contenido principal -->
        <div id="content">
            <!-- Header -->
            <header id="header">
                <button type="button" id="sidebarCollapse" class="btn btn-outline-secondary">
                    <i class="bi bi-list"></i> <span>Menú</span>
                </button>
                
                <div class="d-flex align-items-center">
                    <div class="search-bar me-3">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" placeholder="Buscar documentos...">
                    </div>
                    
                    <div class="dropdown me-3">
                        <button class="btn btn-light btn-sm position-relative" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                3
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#"><i class="bi bi-file-earmark-text me-2"></i>Nuevo documento compartido</a></li>
                            <li><a class="dropdown-item" href="#"><i class="bi bi-folder-plus me-2"></i>Nueva clasificación creada</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#">Ver todas las notificaciones</a></li>
                        </ul>
                    </div>
                    
                    <div class="dropdown">
                        <button class="btn d-flex align-items-center" type="button" data-bs-toggle="dropdown">
                            <div class="me-2 text-end">
                                <h6 class="mb-0"><?php echo isset($_SESSION['usuario']['Nombre']) ? htmlspecialchars($_SESSION['usuario']['Nombre'] . ' ' . $_SESSION['usuario']['Apellido']) : 'Usuario'; ?></h6>
                                <small class="text-muted"><?php echo isset($_SESSION['usuario']['rol']) ? htmlspecialchars($_SESSION['usuario']['rol']) : 'Rol'; ?></small>
                            </div>
                            <img src="https://ui-avatars.com/api/?name=<?php echo isset($_SESSION['usuario']['Nombre']) ? urlencode($_SESSION['usuario']['Nombre'].' '.$_SESSION['usuario']['Apellido']) : 'U'; ?>&background=3498db&color=fff" class="rounded-circle" width="35" height="35">
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person me-2"></i> Perfil</a></li>
                            <li><a class="dropdown-item" href="configuracion.php"><i class="bi bi-gear me-2"></i> Configuración</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión</a></li>
                        </ul>
                    </div>
                </div>
            </header>
            
            <main>
                <?php echo isset($content) ? $content : '<div class="container-fluid"><div class="alert alert-info">Contenido no disponible</div></div>'; ?>
            </main>

            <footer>
                <p>&copy; <?php echo date("Y"); ?> - Sistema de Gestión Documental</p>
            </footer>
        </div>
    </div>

            <!-- Gemini Chat Assistant -->
    <script src="public/js/gemini-chat.js"></script>

        <!-- Estilos opcionales para animación -->
        <style>
        @keyframes pulse {
            0% { opacity: 0.4; }
            50% { opacity: 1; }
            100% { opacity: 0.4; }
        }
        .animate-pulse { animation: pulse 1.5s infinite; }
        </style>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Funcionalidad para colapsar el sidebar
        document.addEventListener('DOMContentLoaded', function() {
            var sidebarCollapse = document.getElementById('sidebarCollapse');
            if (sidebarCollapse) {
                sidebarCollapse.addEventListener('click', function () {
                    var sidebar = document.getElementById('sidebar');
                    if (sidebar) {
                        sidebar.classList.toggle('active');
                    }
                });
            }
        });
    </script>


</body>
</html>