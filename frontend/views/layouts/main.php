<?php

/** @var \yii\web\View $this */
/** @var string $content */

use frontend\assets\AppAsset;
use common\widgets\Alert;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);
$this->registerCssFile('@web/css/mockup_layout.css');

$currentRoute = Yii::$app->controller->route;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php $this->registerCsrfMetaTags() ?>
    <link rel="stylesheet" href="<?= Url::to('@web/css/all.min.css') ?>">
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<div class="app-wrapper">
    <!-- SIDEBAR (Unificado con Backend) -->
    <aside id="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-mortar-pestle sidebar-logo"></i>
            <span>Punto de venta</span>
        </div>
        
        <nav class="sidebar-nav">
            <?php $backendBaseUrl = rtrim(getenv('BACKEND_URL') ?: 'http://127.0.0.1:8081', '/'); ?>
            <a href="<?= \yii\helpers\Html::encode($backendBaseUrl . '/index.php?r=site/index') ?>" class="nav-item">
                <i class="fas fa-home"></i> Volver al Panel
            </a>
            
            <a href="<?= Url::to(['/pos/index']) ?>" class="nav-item <?= strpos($currentRoute, 'pos/') === 0 ? 'active' : '' ?>">
                <i class="fas fa-cash-register"></i> Ventas (POS)
            </a>
            
            <a href="<?= \yii\helpers\Html::encode($backendBaseUrl . '/index.php?r=producto/index') ?>" class="nav-item">
                <i class="fas fa-boxes-stacked"></i> Inventario
            </a>
            
            <a href="<?= \yii\helpers\Html::encode($backendBaseUrl . '/index.php?r=reporte/index') ?>" class="nav-item">
                <i class="fas fa-chart-line"></i> Reportes
            </a>
        </nav>

        <div class="sidebar-footer p-3">
            <?= Html::beginForm(['/site/logout'], 'post')
                . Html::submitButton(
                    '<i class="fas fa-sign-out-alt"></i> Cerrar Sesión',
                    ['class' => 'nav-item text-danger border-0 bg-transparent w-100 text-start']
                )
                . Html::endForm();
            ?>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main id="main-content">
        <header id="topbar">
            <div class="topbar-left">
                <h4 class="mb-0 fw-bold text-dark"><?= Html::encode($this->title) ?></h4>
            </div>
            <div class="topbar-right d-flex align-items-center gap-3">
                <div class="text-end d-none d-md-block">
                    <div class="fw-bold fw-600"><?= Yii::$app->user->identity->username ?? 'Invitado' ?></div>
                    <small class="text-muted">Personal de Ventas</small>
                </div>
                <div class="avatar shadow-sm" style="width: 45px; height: 45px; background: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-user-circle fa-2x text-secondary"></i>
                </div>
            </div>
        </header>

        <div class="content-body" style="background: #f1f5f9;">
            <?= Alert::widget() ?>
            <?= $content ?>
        </div>
    </main>
</div>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();
