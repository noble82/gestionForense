<?php
// controllers/DashboardController.php

// Verificar sesión
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Incluir modelos
include 'models/DashboardModel.php';

// Crear instancia del modelo
$dashboardModel = new DashboardModel($conn);

// Obtener las estadísticas generales
$estadisticas = $dashboardModel->getEstadisticasGenerales();
$documentos_recientes = $dashboardModel->getDocumentosRecientes(5);
$eficiencia = $dashboardModel->getEficiencia();

// Preparar datos para la vista
$data = [
    'estadisticas' => $estadisticas,
    'documentos_recientes' => $documentos_recientes,
    'eficiencia' => $eficiencia
];

// Título de la página
$title = 'Dashboard - Sistema Documental';

// Incluir la vista
include 'view/dashboard_view.php';
?>