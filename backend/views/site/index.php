<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */

$this->title = 'Punto de venta - vistas';
?>

<header class="gallery-header">
    <h1>Punto de venta</h1>
    <p>Seleccione una pantalla para acceder al control operativo</p>
</header>

<div class="gallery-grid">
    
    <!-- DASHBOARD -->
    <a href="<?= Url::to(['/site/dashboard']) ?>" class="mockup-item">
        <div class="mockup-preview"><i class="fas fa-chart-pie"></i></div>
        <div class="mockup-info">
            <h2>Panel principal</h2>
            <p>Resumen ejecutivo de ventas y estados.</p>
            <span class="btn-view">Acceder al Módulo <i class="fas fa-chevron-right"></i></span>
        </div>
    </a>

    <!-- POS -->
    <a href="<?= Url::to(['/pos/index']) ?>" class="mockup-item">
        <div class="mockup-preview"><i class="fas fa-cash-register"></i></div>
        <div class="mockup-info">
            <h2>Punto de venta</h2>
            <p>Interfaz de facturación rápida y cajas.</p>
            <span class="btn-view">Acceder al Módulo <i class="fas fa-chevron-right"></i></span>
        </div>
    </a>

    <!-- INVENTARIO -->
    <a href="<?= Url::to(['/producto/index']) ?>" class="mockup-item">
        <div class="mockup-preview"><i class="fas fa-boxes-stacked"></i></div>
        <div class="mockup-info">
            <h2>Inventario</h2>
            <p>Gestión técnica de productos y lotes.</p>
            <span class="btn-view">Acceder al Módulo <i class="fas fa-chevron-right"></i></span>
        </div>
    </a>

    <!-- REGISTRO -->
    <a href="<?= Url::to(['/producto/create']) ?>" class="mockup-item">
        <div class="mockup-preview"><i class="fas fa-plus-circle"></i></div>
        <div class="mockup-info">
            <h2>Alta de producto</h2>
            <p>Formulario de registro y clasificación.</p>
            <span class="btn-view">Acceder al Módulo <i class="fas fa-chevron-right"></i></span>
        </div>
    </a>

    <!-- REPORTES -->
    <a href="<?= Url::to(['/reporte/index']) ?>" class="mockup-item">
        <div class="mockup-preview"><i class="fas fa-file-invoice-dollar"></i></div>
        <div class="mockup-info">
            <h2>Reportes</h2>
            <p>Analítica y exportación de datos operativos.</p>
            <span class="btn-view">Acceder al Módulo <i class="fas fa-chevron-right"></i></span>
        </div>
    </a>

    <!-- USUARIOS -->
    <a href="<?= Url::to(['/user/index']) ?>" class="mockup-item">
        <div class="mockup-preview"><i class="fas fa-users-gear"></i></div>
        <div class="mockup-info">
            <h2>Usuarios</h2>
            <p>Control de personal, roles y accesos.</p>
            <span class="btn-view">Acceder al Módulo <i class="fas fa-chevron-right"></i></span>
        </div>
    </a>

</div>

<footer class="mt-5 text-center" style="color: #94a3b8; font-size: 14px; padding-bottom: 2rem;">
    <p>&copy; 2026 Punto de venta</p>
</footer>
