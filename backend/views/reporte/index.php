<?php

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var float $ventasHoy */
/** @var float $ventasTurno */
/** @var int $productosBajosStock */
/** @var int $proximosVencer */
/** @var array $ventasSemana */
/** @var array $topProductos */

$this->title = 'Reportes';

// Preparar datos para los gráficos
$labelsSemana = [];
$dataSemana = [];
foreach ($ventasSemana as $v) {
    $labelsSemana[] = date('d/m', strtotime($v['dia']));
    $dataSemana[] = (float)$v['total'];
}

$labelsTop = [];
$dataTop = [];
foreach ($topProductos as $tp) {
    $labelsTop[] = mb_strimwidth($tp['nombre'], 0, 15, "...");
    $dataTop[] = (float)$tp['cantidad'];
}
?>

<style>
    .reporte-index {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
        user-select: none;
    }

    .reporte-header {
        margin-bottom: 1.5rem;
    }

    .reporte-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin-bottom: 0.25rem;
        letter-spacing: -0.01em;
    }

    .reporte-header p {
        color: var(--pos-text-muted);
        font-size: 0.925rem;
        margin-bottom: 0;
    }

    .reporte-section-title {
        font-size: 0.95rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0 0 0.75rem;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 1.75rem;
    }

    @media (max-width: 1100px) {
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 600px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }

    .reporte-kpi {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        padding: 18px 20px;
        text-align: left;
        text-decoration: none;
        color: var(--pos-text);
        transition: background-color 120ms ease-out, border-color 120ms ease-out;
    }

    a.reporte-kpi:hover,
    a.reporte-kpi:focus {
        background: var(--pos-surface-low);
        border-color: var(--pos-border-strong);
        color: var(--pos-text);
    }

    .reporte-kpi-label {
        font-size: 0.85rem;
        font-weight: 500;
        color: var(--pos-text-muted);
        margin-bottom: 0.5rem;
    }

    .reporte-kpi-value {
        font-size: 1.6rem;
        font-weight: 600;
        color: var(--pos-text);
        line-height: 1.2;
        margin: 0;
    }

    .reporte-kpi-unit {
        font-family: var(--font-sans);
        font-size: 0.8rem;
        font-weight: 400;
        color: var(--pos-text-muted);
        margin-left: 4px;
    }

    .reporte-kpi-danger {
        color: var(--pos-danger);
    }

    .reporte-kpi-warning {
        color: var(--pos-warning);
    }

    .reporte-link-card,
    .reporte-export-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 16px 20px;
        color: var(--pos-text);
        text-decoration: none;
        transition: background-color 120ms ease-out, border-color 120ms ease-out;
    }

    .reporte-link-card:hover,
    .reporte-link-card:focus {
        background: var(--pos-surface-low);
        border-color: var(--pos-border-strong);
        color: var(--pos-text);
    }

    .reporte-card-title {
        font-size: 0.975rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0 0 2px;
    }

    .reporte-card-desc {
        font-size: 0.85rem;
        color: var(--pos-text-muted);
        margin: 0;
    }
</style>

<div class="reporte-index">
    <div class="reporte-header">
        <h1 class="font-editorial">Reportes y analítica</h1>
        <p>Resumen de ventas, estado del inventario y exportación de documentos.</p>
    </div>

    <h2 class="reporte-section-title">Indicadores del día</h2>
    <div class="stats-grid">
        <div class="editorial-card reporte-kpi">
            <span class="reporte-kpi-label">Ventas de hoy</span>
            <p class="reporte-kpi-value font-tabular">$<?= number_format($ventasHoy, 2) ?></p>
        </div>
        <a href="<?= Url::to(['/reporte/bajo-stock']) ?>" class="editorial-card reporte-kpi">
            <span class="reporte-kpi-label">Bajo stock</span>
            <p class="reporte-kpi-value font-tabular<?= $productosBajosStock > 0 ? ' reporte-kpi-danger' : '' ?>">
                <?= $productosBajosStock ?><span class="reporte-kpi-unit">productos</span>
            </p>
        </a>
        <a href="<?= Url::to(['/reporte/proximos-vencimientos']) ?>" class="editorial-card reporte-kpi">
            <span class="reporte-kpi-label">Próximos vencimientos</span>
            <p class="reporte-kpi-value font-tabular<?= $proximosVencer > 0 ? ' reporte-kpi-warning' : '' ?>">
                <?= $proximosVencer ?><span class="reporte-kpi-unit">lotes</span>
            </p>
        </a>
        <div class="editorial-card reporte-kpi">
            <span class="reporte-kpi-label">Venta de turno</span>
            <p class="reporte-kpi-value font-tabular">$<?= number_format($ventasTurno, 2) ?></p>
        </div>
    </div>

    <h2 class="reporte-section-title">Reportes analíticos</h2>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <a href="<?= Url::to(['/reporte/ventas']) ?>" class="editorial-card reporte-link-card">
                <div>
                    <h3 class="reporte-card-title">Ventas detalladas</h3>
                    <p class="reporte-card-desc">Filtrar por fecha, vendedor y marca.</p>
                </div>
                <i class="fas fa-chevron-right" style="color: var(--pos-text-muted); font-size: 0.85rem;"></i>
            </a>
        </div>
        <div class="col-md-6">
            <a href="<?= Url::to(['/reporte/utilidades']) ?>" class="editorial-card reporte-link-card">
                <div>
                    <h3 class="reporte-card-title">Utilidades y márgenes</h3>
                    <p class="reporte-card-desc">Consultar ganancias y margen por producto.</p>
                </div>
                <i class="fas fa-chevron-right" style="color: var(--pos-text-muted); font-size: 0.85rem;"></i>
            </a>
        </div>
    </div>

    <h2 class="reporte-section-title">Exportación de documentos</h2>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="editorial-card reporte-export-card">
                <div>
                    <h3 class="reporte-card-title">Ticket de turno actual</h3>
                    <p class="reporte-card-desc">Resumen del turno abierto en formato PDF.</p>
                </div>
                <a href="<?= Url::to(['/reporte/generar-pdf']) ?>" class="btn btn-sm btn-editorial-neutral px-3 py-2 btn-ticket-turno text-nowrap" data-mime="application/pdf" data-name="Ticket_Turno_Actual.pdf" style="text-decoration: none;">
                    <i class="fas fa-file-pdf me-1"></i> PDF
                </a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="editorial-card reporte-export-card">
                <div>
                    <h3 class="reporte-card-title">Inventario maestro</h3>
                    <p class="reporte-card-desc">Catálogo completo y existencias en Excel.</p>
                </div>
                <a href="<?= Url::to(['/reporte/generar-excel']) ?>" class="btn btn-sm btn-editorial-success px-3 py-2 trigger-save-picker text-nowrap" data-mime="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" data-name="Inventario_Maestro.xlsx" style="text-decoration: none;">
                    <i class="fas fa-file-excel me-1"></i> Excel
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$urlCheckSesion = Url::to(['/caja/check-sesion']);
$this->registerJs(<<<JS
    $(document).on('click', '.btn-ticket-turno', function(e) {
        e.preventDefault();
        const url = $(this).attr('href');
        const suggestedName = $(this).attr('data-name') || 'Ticket_Turno_Actual.pdf';
        const mimeType = $(this).attr('data-mime') || 'application/pdf';

        // Consultar estado de la caja de forma asíncrona antes de abrir el diálogo de descarga
        $.get('{$urlCheckSesion}', function(resp) {
            if (resp && resp.hasOpenSession) {
                // Proceder con la descarga nativa
                descargarConSavePicker(url, suggestedName, mimeType);
            } else {
                Swal.fire({
                    title: 'Turno de caja inactivo',
                    text: 'No hay un turno de caja abierto para generar el ticket de turno actual.',
                    icon: 'warning',
                    confirmButtonColor: '#57615C',
                    confirmButtonText: 'Entendido',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                });
            }
        }).fail(function() {
            // Fallback en caso de error de red
            descargarConSavePicker(url, suggestedName, mimeType);
        });
    });
JS
);
?>
