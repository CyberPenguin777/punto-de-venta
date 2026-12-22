<?php
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var common\models\Compra[] $compras */

$this->title = 'Compras';
?>
<style>
    body { user-select: none; }
    .compra-index {
        max-width: 1200px;
        margin: 0 auto;
        padding: 4px 4px 20px;
    }
    .compra-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.25rem;
    }
    .compra-header h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: var(--pos-text);
        margin: 0;
        letter-spacing: -0.01em;
    }
    .compra-toolbar {
        padding: 14px 18px;
        margin-bottom: 1.25rem;
    }
    .compra-note {
        font-size: 0.82rem;
        color: var(--pos-text-muted);
    }
    .date-error-msg {
        font-size: 0.75rem;
        color: var(--pos-danger);
        display: none;
        margin-top: 4px;
        font-weight: 500;
    }
    .is-invalid-date {
        border-color: var(--pos-danger) !important;
    }
</style>

<div class="compra-index">
    <div class="compra-header">
        <h1 class="font-editorial"><?= Html::encode($this->title) ?></h1>
        <?= Html::a('<i class="fas fa-plus me-1"></i> Registrar compra', ['create'], ['class' => 'btn btn-sm btn-editorial-primary px-3 py-2']) ?>
    </div>

    <div class="editorial-card compra-toolbar">
        <form method="get" class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <input type="hidden" name="r" value="compra/index">
            <div class="d-flex flex-wrap align-items-start gap-2">
                <div>
                    <div class="input-group input-group-sm" style="width: auto; min-width: 185px;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Desde</span>
                        <input type="date" name="desde" id="desde" class="form-control" style="border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);" value="<?= Html::encode($desde ?? '') ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div id="error-desde" class="date-error-msg">Debe ser menor a la fecha final</div>
                </div>
                <div>
                    <div class="input-group input-group-sm" style="width: auto; min-width: 185px;">
                        <span class="input-group-text" style="background: var(--pos-surface-low); border-color: var(--pos-border-strong); color: var(--pos-text-muted);">Hasta</span>
                        <input type="date" name="hasta" id="hasta" class="form-control" style="border-color: var(--pos-border-strong); background: var(--pos-surface); color: var(--pos-text);" value="<?= Html::encode($hasta ?? '') ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div id="error-hasta" class="date-error-msg">Debe ser mayor a la fecha inicial</div>
                </div>
                <button type="submit" class="btn btn-sm btn-editorial-primary px-3">
                    <i class="fas fa-filter me-1"></i> Filtrar
                </button>
                <?php if (!empty($desde) || !empty($hasta)): ?>
                    <a href="<?= Url::to(['index']) ?>" class="btn btn-sm btn-editorial-neutral px-2" title="Limpiar">
                        <i class="fas fa-times me-1"></i> Limpiar
                    </a>
                <?php endif; ?>
            </div>
            <?php if (empty($desde) && empty($hasta)): ?>
                <span class="compra-note align-self-center">Mostrando las últimas 10 facturas registradas</span>
            <?php endif; ?>
        </form>
    </div>

    <div class="editorial-card overflow-hidden">
        <div class="table-responsive">
            <table class="table editorial-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-start">Fecha de recepción</th>
                        <th class="text-start">Proveedor</th>
                        <th class="text-start">Documento</th>
                        <th class="text-end">Importe total</th>
                        <th class="text-center" style="width: 110px;">Estado</th>
                        <th class="text-start">Responsable</th>
                        <th class="text-end" style="min-width: 165px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($compras as $c): ?>
                    <tr>
                        <td class="text-start font-tabular text-nowrap">
                            <div class="fw-medium"><?= date('d/m/Y', strtotime($c->fecha_recepcion)) ?></div>
                            <small style="color: var(--pos-text-muted);"><?= date('H:i', strtotime($c->fecha_recepcion)) ?></small>
                        </td>
                        <td class="text-start fw-medium">
                            <?= Html::encode($c->proveedor->nombre_comercial ?? 'Sin proveedor') ?>
                        </td>
                        <td class="text-start">
                            <div class="small" style="color: var(--pos-text-muted);"><?= Html::encode(ucfirst(strtolower((string)$c->tipo_documento))) ?></div>
                            <span class="font-tabular fw-medium"><?= Html::encode($c->numero_documento) ?></span>
                        </td>
                        <td class="text-end font-tabular fw-semibold text-nowrap">
                            $<?= number_format($c->total, 2) ?>
                        </td>
                        <td class="text-center">
                            <span class="editorial-pill editorial-pill-success">Recibido</span>
                        </td>
                        <td class="text-start">
                            <?= Html::encode($c->usuario->nombre_completo ?? 'Sin asignar') ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?= Html::a('<i class="fas fa-eye me-1"></i> Ver', ['view', 'id' => $c->id], [
                                'class' => 'btn btn-sm btn-editorial-neutral me-1',
                                'title' => 'Ver detalles'
                            ]) ?>
                            <?= Html::a('<i class="fas fa-file-pdf me-1"></i> PDF', ['generar-pdf', 'id' => $c->id], [
                                'class' => 'btn btn-sm btn-editorial-neutral trigger-save-picker',
                                'title' => 'Descargar PDF',
                                'data-mime' => 'application/pdf',
                                'data-name' => 'Compra_' . Html::encode($c->numero_documento) . '.pdf'
                            ]) ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($compras)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5" style="color: var(--pos-text-muted);">
                            No hay facturas de compra registradas hasta el momento.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$js = <<<'JS'
    $(document).on('change', '#desde, #hasta', function() {
        validarFechasCompra();
    });

    function validarFechasCompra() {
        var inicio = $('#desde').val();
        var fin = $('#hasta').val();
        var $elInicio = $('#desde');
        var $elFin = $('#hasta');
        var $msgInicio = $('#error-desde');
        var $msgFin = $('#error-hasta');
        var $btn = $('button[type="submit"]');

        if (inicio && fin && inicio > fin) {
            $elInicio.addClass('is-invalid-date');
            $elFin.addClass('is-invalid-date');
            $msgInicio.fadeIn();
            $msgFin.fadeIn();
            $btn.prop('disabled', true).addClass('opacity-50');
        } else {
            $elInicio.removeClass('is-invalid-date');
            $elFin.removeClass('is-invalid-date');
            $msgInicio.fadeOut();
            $msgFin.fadeOut();
            $btn.prop('disabled', false).removeClass('opacity-50');
        }
    }
    validarFechasCompra();
JS;
$this->registerJs($js);
?>
