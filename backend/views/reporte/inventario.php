<?php
use yii\helpers\Html;
use yii\helpers\Url;
use backend\components\AppBackButton;

$this->title = 'Historial de auditorías de inventario';
$this->params['breadcrumbs'][] = ['label' => 'Reportes', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="reporte-inventario" style="max-width: 1200px; margin: 0 auto; padding: 4px 4px 20px;">
    <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <?= AppBackButton::widget(['url' => ['producto/ajuste-masivo']]) ?>
        <h1 class="font-editorial mb-0" style="font-size: 1.65rem; color: var(--pos-text);"><?= Html::encode($this->title) ?></h1>
    </div>

    <div class="editorial-card p-3 p-md-4 mb-3">
        <form method="get" action="<?= Url::to(['inventario']) ?>" class="d-flex flex-wrap align-items-end gap-2">
            <input type="hidden" name="r" value="reporte/inventario">
            <div>
                <label class="form-label small fw-medium mb-1">Desde</label>
                <input type="date" name="fecha_inicio" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" value="<?= Html::encode($fechaInicio) ?>">
            </div>
            <div>
                <label class="form-label small fw-medium mb-1">Hasta</label>
                <input type="date" name="fecha_fin" class="form-control form-control-sm" style="border-color: var(--pos-border-strong);" value="<?= Html::encode($fechaFin) ?>">
            </div>
            <button type="submit" class="btn btn-sm btn-editorial-primary px-3">
                <i class="fas fa-filter me-1"></i> Filtrar
            </button>
            <a href="<?= Url::to(['inventario']) ?>" class="btn btn-sm btn-editorial-neutral px-3">
                <i class="fas fa-times me-1"></i> Limpiar
            </a>
        </form>
    </div>

    <div class="editorial-card overflow-hidden">
        <?php if (empty($historial)): ?>
            <div class="p-5 text-center small" style="color: var(--pos-text-muted);">
                No hay registros de auditoría para el periodo seleccionado.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table editorial-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-start">Fecha del conteo</th>
                            <th class="text-start">Auditor responsable</th>
                            <th class="text-end">Artículos ajustados</th>
                            <th class="text-end" style="width: 150px;">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($historial as $sesion): ?>
                            <tr>
                                <td class="text-start font-tabular fw-medium">
                                    <?= date('d/m/Y H:i', strtotime($sesion->fecha)) ?>
                                </td>
                                <td class="text-start">
                                    <?= Html::encode($sesion->usuario->nombre_completo ?? 'Sin asignar') ?>
                                </td>
                                <td class="text-end font-tabular fw-semibold"><?= $sesion->total_items ?></td>
                                <td class="text-end text-nowrap">
                                    <?= Html::a('<i class="fas fa-file-pdf me-1"></i> Reporte PDF',
                                        ['/producto/exportar-pdf-conteo', 'id' => $sesion->id],
                                        [
                                            'class' => 'btn btn-sm btn-editorial-neutral trigger-save-picker',
                                            'data-mime' => 'application/pdf',
                                            'data-name' => 'Conteo_Fisico_' . date('Ymd', strtotime($sesion->fecha)) . '.pdf'
                                        ])
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
