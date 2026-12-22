<?php

/** @var \yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use common\widgets\Alert;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);
$this->registerCssFile('@web/css/mockup_layout.css');

$currentRoute = Yii::$app->controller->route;
?>
<style>
    #app-wrapper { display: flex; min-height: 100vh; user-select: none; }
    input, textarea, .select2-search__field { user-select: text !important; }
    .section-header {
        height: 28px;
        display: flex;
        align-items: center;
        margin: 10px 0 4px 0;
        padding-left: 12px;
        font-size: 10px;
        color: var(--pos-text-muted);
        font-weight: 600;
        letter-spacing: 0.5px;
        transition: all 0.2s;
        overflow: hidden;
    }
    #sidebar.minimized .section-header {
        justify-content: center;
        padding-left: 0;
    }
    #sidebar.minimized .section-header::after {
        content: "";
        display: block;
        width: 28px;
        height: 1px;
        background: var(--pos-border);
    }
    #sidebar.minimized .section-header span { display: none !important; }
    #main-content { flex-grow: 1; min-width: 0; display: flex; flex-direction: column; background-color: var(--pos-bg); }
</style>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php $this->registerCsrfMetaTags() ?>
    <link rel="stylesheet" href="<?= Url::to('@web/css/all.min.css') ?>">
    <title><?= Html::encode($this->title) ?></title>
    <link rel="stylesheet" href="<?= Url::to('@web/css/cropper.min.css') ?>">
    <style>
        .cropper-container { max-height: 400px !important; }
        .preview-logo { width: 100px; height: 100px; overflow: hidden; border-radius: 10px; border: 2px dashed #ddd; margin: 10px auto; display: flex; align-items: center; justify-content: center; }
        .preview-logo img { max-width: 100%; }
        /* Fix SweetAlert z-index */
        .swal2-container {
            z-index: 20000 !important;
        }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Commissioner:wght@400;500;600&family=Gelasio:wght@600&family=Spline+Sans+Mono:wght@500&display=swap" rel="stylesheet">
    <?php $this->head() ?>
    <link rel="stylesheet" href="<?= Url::to('@web/css/editorial-theme.css') . '?v=' . filemtime(Yii::getAlias('@webroot/css/editorial-theme.css')) ?>">
    <script>
        if (localStorage.getItem('pos-theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>
</head>
<body>
<?php $this->beginBody() ?>

<?php if ($currentRoute === 'site/login'): ?>
    <?= $content ?>
<?php else: ?>
    <div id="app-wrapper">
<?php 
$esAdmin = false;
$nombreCompleto = 'Invitado';
if (!Yii::$app->user->isGuest) {
    $user = Yii::$app->user->identity; // Ya es un objeto Usuario directamente

    // Nombre desde el modelo unificado (getter virtual siempre disponible)
    $nombreCompleto = !empty($user->nombres)
        ? $user->nombre_completo
        : '@' . $user->username;

    // Identificar rol directamente desde la relación del modelo unificado
    if ($user->rol && in_array(strtolower($user->rol->nombre), ['administrador', 'superadmin', 'admin'])) {
        $esAdmin = true;
    }
}
?>
        <!-- SIDEBAR -->
        <aside id="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-toggle-container" id="toggle-sidebar">
                    <i class="fas fa-bars"></i>
                </div>
                <div class="brand">
                    <!-- Logo personalizado: coloca tu archivo en backend/web/img/logos/logo.png y descomenta -->
                    <!-- <img src="<?= Yii::getAlias('@web') ?>/img/logos/logo.png" alt="Logo del negocio" class="sidebar-logo-img" style="max-width: 100%; height: auto;"> -->
                    <span class="brand-label"><i class="fas fa-store me-2" style="color: var(--pos-primary);"></i>POS</span>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <?php if ($esAdmin): ?>
                <a href="<?= Url::to(['/site/dashboard']) ?>" class="nav-item <?= $currentRoute === 'site/dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> <span>Dashboard</span>
                </a>
                <a href="<?= Url::to(['/cotizacion/index']) ?>" class="nav-item <?= $currentRoute === 'cotizacion/index' ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice-dollar"></i> <span>Cotizaciones</span>
                </a>
                <?php endif; ?>
                
                <a href="<?= Url::to(['/pos/index']) ?>" class="nav-item <?= (strpos($currentRoute, 'pos/') === 0 || $currentRoute === 'caja/abrir') ? 'active' : '' ?>">
                    <i class="fas fa-cash-register"></i> <span>Ventas</span>
                </a>

                <?php if ($esAdmin): ?>
                <a href="<?= Url::to(['/caja/index']) ?>" class="nav-item <?= (strpos($currentRoute, 'caja/') === 0 && $currentRoute !== 'caja/abrir') ? 'active' : '' ?>">
                    <i class="fas fa-vault"></i> <span>Cortes de caja</span>
                </a>
                
                <a href="<?= Url::to(['/compra/index']) ?>" class="nav-item <?= strpos($currentRoute, 'compra/') === 0 ? 'active' : '' ?>">
                    <i class="fas fa-truck-loading"></i> <span>Compras</span>
                </a>

                <a href="<?= Url::to(['/producto/index']) ?>" class="nav-item <?= (strpos($currentRoute, 'producto/') === 0 && $currentRoute !== 'producto/ajuste-masivo') ? 'active' : '' ?>">
                    <i class="fas fa-box"></i> <span>Productos</span>
                </a>

                <a href="<?= Url::to(['/producto/ajuste-masivo', 'origen' => 'sidebar']) ?>" class="nav-item <?= ($currentRoute === 'producto/ajuste-masivo' || $currentRoute === 'reporte/inventario') ? 'active' : '' ?>">
                    <i class="fas fa-boxes"></i> <span>Inventario</span>
                </a>
                
                <a href="<?= Url::to(['/reporte/index']) ?>" class="nav-item <?= (strpos($currentRoute, 'reporte/') === 0 && $currentRoute !== 'reporte/inventario') ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice-dollar"></i> <span>Reportes</span>
                </a>

                <div class="section-header"><span>Gestión</span></div>
                
                <a href="<?= Url::to(['/user/index']) ?>" class="nav-item <?= strpos($currentRoute, 'user/') === 0 ? 'active' : '' ?>">
                    <i class="fas fa-users"></i> <span>Usuarios</span>
                </a>
                
                <a href="<?= Url::to(['/proveedor/index']) ?>" class="nav-item <?= strpos($currentRoute, 'proveedor/') === 0 ? 'active' : '' ?>">
                    <i class="fas fa-handshake"></i> <span>Proveedores</span>
                </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-footer">
                <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'm-0', 'id' => 'logout-form'])
                    . Html::submitButton(
                        '<i class="fas fa-sign-out-alt"></i> <span>Cerrar sesión</span>',
                        [
                            'class' => 'nav-item text-danger border-0 bg-transparent w-100 text-start', 
                            'style' => 'cursor:pointer;',
                            'id' => 'btn-logout'
                        ]
                    )
                    . Html::endForm();
                ?>
            </div>
        </aside>

        <!-- CONTENIDO PRINCIPAL DE MOCKUP -->
        <main id="main-content">
            <header id="topbar">
                <span id="topbar-title"></span>
                <div class="user-info" style="cursor: pointer; position: relative; color: var(--pos-text);" id="profile-trigger">
                   <span class="d-none d-md-inline" style="margin-right: 6px; font-size: 0.875rem;"><?= Html::encode($nombreCompleto) ?></span>
                   <i class="fas fa-user-circle user-avatar" style="color: var(--pos-text-muted);"></i>
                   
                   <div id="profile-dropdown" style="display:none; position:absolute; top:115%; right:0; background:var(--pos-surface); box-shadow:0 8px 24px rgba(0,0,0,0.08); border-radius:var(--pos-radius-md); min-width:195px; z-index:1000; padding:6px; border:1px solid var(--pos-border);">
                        <a href="#" id="change-pass-opt" style="display:flex; align-items:center; gap:10px; padding:9px 12px; color:var(--pos-text); text-decoration:none; font-size:0.875rem; font-weight:500; border-radius:var(--pos-radius-sm);">
                            <i class="fas fa-key" style="color:var(--pos-text-muted); width:18px; text-align:center;"></i> Cambiar contraseña
                        </a>
                        <?php if (\common\models\Usuario::isAdmin()): ?>
                        <a href="#" id="change-logo-opt" style="display:flex; align-items:center; gap:10px; padding:9px 12px; color:var(--pos-text); text-decoration:none; font-size:0.875rem; font-weight:500; border-radius:var(--pos-radius-sm);">
                            <i class="fas fa-store" style="color:var(--pos-text-muted); width:18px; text-align:center;"></i> Datos del negocio
                        </a>
                        <?php endif; ?>
                        <div style="border-top:1px solid var(--pos-border); margin:4px 0;"></div>
                        <button type="button" id="toggle-theme" style="display:flex; align-items:center; gap:10px; padding:9px 12px; color:var(--pos-text); background:transparent; border:0; width:100%; text-align:left; font-size:0.875rem; font-weight:500; border-radius:var(--pos-radius-sm); cursor:pointer;">
                            <i class="fas fa-moon" id="theme-icon" style="color:var(--pos-text-muted); width:18px; text-align:center;"></i> <span id="theme-label">Modo oscuro</span>
                        </button>
                   </div>
                </div>
            </header>

            <div class="content-body">
                <?= Alert::widget() ?>
                <?= $content ?>
            </div>
        </main>
    </div>

    <!-- MODAL CAMBIO CONTRASEÑA -->
    <div id="modal-password" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.45); z-index:9999; justify-content:center; align-items:center; user-select: none; padding: 16px;">
        <div class="editorial-card" style="padding:24px; width:100%; max-width:400px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:18px; padding-bottom:12px; border-bottom:1px solid var(--pos-border);">
                <h3 class="font-editorial" style="margin:0; font-size:1.2rem; color:var(--pos-text);">Cambiar contraseña</h3>
                <i class="fas fa-times" id="close-pw-modal" style="cursor:pointer; color:var(--pos-text-muted);"></i>
            </div>
            
            <form id="form-change-password">
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:0.8rem; font-weight:500; color:var(--pos-text); margin-bottom:4px;">Contraseña actual</label>
                    <input type="password" name="current_password" required class="form-control" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                </div>
                <div style="margin-bottom:14px;">
                    <label style="display:block; font-size:0.8rem; font-weight:500; color:var(--pos-text); margin-bottom:4px;">Nueva contraseña</label>
                    <input type="password" name="new_password" required class="form-control" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                    <small style="font-size:0.72rem; color:var(--pos-text-muted);">Mínimo 8 caracteres, 1 mayúscula y 1 número.</small>
                </div>
                <div style="margin-bottom:18px;">
                    <label style="display:block; font-size:0.8rem; font-weight:500; color:var(--pos-text); margin-bottom:4px;">Repetir nueva contraseña</label>
                    <input type="password" name="repeat_password" required class="form-control" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                </div>
                
                <button type="submit" class="btn btn-editorial-primary w-100 py-2">
                    Actualizar contraseña
                </button>
            </form>
        </div>
    </div>

    <!-- MODAL DATOS DEL NEGOCIO (UNIFICADO - 2 COLUMNAS) -->
    <div id="modal-logo" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.45); z-index:1050; justify-content:center; align-items:center; overflow-y: auto; padding: 16px;">
        <div class="editorial-card" style="padding:24px; width:100%; max-width:800px; margin: 20px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom: 1px solid var(--pos-border); padding-bottom: 12px;">
                <h3 class="font-editorial" style="margin:0; font-size:1.3rem; color:var(--pos-text);">Configuración del negocio</h3>
                <i class="fas fa-times" id="close-logo-modal" style="cursor:pointer; color:var(--pos-text-muted); font-size: 1.1rem;"></i>
            </div>
            
            <?php 
                $empresa = \common\models\Configuracion::getEmpresaConfig();
            ?>

            <div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start; margin-bottom: 16px;">
                
                <!-- COLUMNA IZQUIERDA: DATOS -->
                <div style="flex: 1 1 320px; min-width: 0;">
                    <h4 style="font-size: 0.92rem; font-weight: 600; color: var(--pos-text); margin-bottom: 14px; padding-bottom: 6px; border-bottom: 1px solid var(--pos-border);">Datos generales</h4>
                    <div style="margin-bottom: 14px;">
                        <label style="display:block; font-size:0.8rem; font-weight:500; color:var(--pos-text); margin-bottom:4px;">Nombre del negocio</label>
                        <input type="text" id="config-nombre" value="<?= Html::encode($empresa['nombre']) ?>" placeholder="Ej: Punto de venta" class="form-control" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                    </div>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 14px;">
                        <div>
                            <div style="display:flex !important; align-items:center !important; justify-content: space-between !important; gap: 6px !important; margin-bottom: 4px !important;">
                                <label style="font-size:0.8rem !important; font-weight:500 !important; color:var(--pos-text) !important; margin:0 !important;">RFC</label>
                                <label style="font-size: 0.7rem !important; color: var(--pos-text-muted) !important; display: inline-flex !important; align-items: center !important; gap: 4px !important; cursor: pointer !important; margin: 0 !important; white-space: nowrap !important;">
                                    <input type="checkbox" id="check-mostrar-rfc" <?= $empresa['mostrar_rfc'] ? 'checked' : '' ?> style="margin:0 !important; cursor: pointer !important; width: auto !important;"> 
                                    <span style="margin:0 !important;">En ticket</span>
                                </label>
                            </div>
                            <input type="text" id="config-ruc" value="<?= Html::encode($empresa['rfc']) ?>" maxlength="13" placeholder="12 o 13 caracteres" class="form-control font-tabular" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                        </div>
                        <div>
                            <div style="display:flex !important; align-items:center !important; justify-content: space-between !important; gap: 6px !important; margin-bottom: 4px !important;">
                                <label style="font-size:0.8rem !important; font-weight:500 !important; color:var(--pos-text) !important; margin:0 !important;">Teléfono</label>
                                <label style="font-size: 0.7rem !important; color: var(--pos-text-muted) !important; display: inline-flex !important; align-items: center !important; gap: 4px !important; cursor: pointer !important; margin: 0 !important; white-space: nowrap !important;">
                                    <input type="checkbox" id="check-mostrar-telefono" <?= $empresa['mostrar_telefono'] ? 'checked' : '' ?> style="margin:0 !important; cursor: pointer !important; width: auto !important;"> 
                                    <span style="margin:0 !important;">En ticket</span>
                                </label>
                            </div>
                            <input type="text" id="config-telefono" value="<?= Html::encode($empresa['telefono']) ?>" class="form-control font-tabular" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                        </div>
                    </div>

                    <div style="margin-bottom: 0;">
                        <div style="display:flex !important; align-items:center !important; justify-content: space-between !important; gap: 6px !important; margin-bottom: 4px !important;">
                            <label style="font-size:0.8rem !important; font-weight:500 !important; color:var(--pos-text) !important; margin:0 !important;">Dirección</label>
                            <label style="font-size: 0.7rem !important; color: var(--pos-text-muted) !important; display: inline-flex !important; align-items: center !important; gap: 4px !important; cursor: pointer !important; margin: 0 !important; white-space: nowrap !important;">
                                <input type="checkbox" id="check-mostrar-direccion" <?= $empresa['mostrar_direccion'] ? 'checked' : '' ?> style="margin:0 !important; cursor: pointer !important; width: auto !important;"> 
                                <span style="margin:0 !important;">En ticket</span>
                            </label>
                        </div>
                        <input type="text" id="config-direccion" value="<?= Html::encode($empresa['direccion']) ?>" class="form-control" style="border-color:var(--pos-border-strong); background:var(--pos-surface); color:var(--pos-text);">
                    </div>
                </div>

                <!-- COLUMNA DERECHA: LOGO -->
                <div style="flex: 1 1 260px; min-width: 0;">
                    <h4 style="font-size: 0.92rem; font-weight: 600; color: var(--pos-text); margin-bottom: 14px; padding-bottom: 6px; border-bottom: 1px solid var(--pos-border);">Logotipo</h4>
                    
                    <div id="step-1-select" style="height: 196px;">
                        <div style="border: 1px dashed var(--pos-border-strong); padding: 24px; text-align: center; border-radius: var(--pos-radius-md); background: var(--pos-surface-low); height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                            <i class="fas fa-image fa-lg" style="color: var(--pos-text-muted); margin-bottom: 8px;"></i>
                            <p style="margin:0; color: var(--pos-text-muted); font-size: 0.85rem;">Actualizar logo</p>
                            <input type="file" id="input-logo-file" accept="image/*" style="display:none;">
                            <button type="button" class="btn btn-sm btn-editorial-neutral mt-3 px-3" onclick="document.getElementById('input-logo-file').click()">
                                <i class="fas fa-upload me-1"></i>Elegir imagen
                            </button>
                        </div>
                    </div>

                    <div id="step-2-crop" style="display:none;">
                        <div style="background: var(--pos-surface-low); border: 1px solid var(--pos-border); border-radius: var(--pos-radius-md); overflow: hidden;">
                            <img id="image-to-crop" style="max-width: 100%; height: 200px;">
                        </div>
                        <button type="button" class="btn btn-sm btn-editorial-neutral mt-2 w-100" id="btn-cancel-crop">Cambiar imagen seleccionada</button>
                    </div>
                </div>
            </div>

            <!-- ZONA DE VALIDACIÓN -->
            <div style="padding: 14px 16px; background: var(--pos-danger-soft); border-radius: var(--pos-radius-md); border: 1px solid var(--pos-danger); margin-bottom: 16px;">
                <label style="display:block; font-size:0.8rem; font-weight:600; color:var(--pos-danger); margin-bottom:6px;">Confirmar con contraseña de administrador</label>
                <input type="password" id="config-password-confirm" placeholder="Contraseña actual" class="form-control" style="border-color:var(--pos-danger); background:var(--pos-surface); color:var(--pos-text);">
            </div>

            <!-- ZONA DE ACCIÓN -->
            <button type="button" id="btn-save-config-master" class="btn btn-editorial-primary w-100 py-2">
                Guardar cambios
            </button>
        </div>
    </div>
<?php endif; ?>

<script src="<?= Url::to('@web/js/sweetalert2.all.min.js') ?>"></script>

<?php
$urlCambiarPassword = Url::to(['/user/cambiar-password']);
$urlCambiarLogo = Url::to(['/user/cambiar-logo']);
$urlActualizarConfig = Url::to(['/user/actualizar-config']);
$urlCheckSesion = Url::to(['/caja/check-sesion']);
$urlCerrarCaja = Url::to(['/caja/cerrar', 'id' => '999']);

$this->registerJs(<<<JS
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('toggle-sidebar');
    if (toggle) {
        toggle.addEventListener('click', () => {
            sidebar.classList.toggle('minimized');
            localStorage.setItem('sidebar-minimized', sidebar.classList.contains('minimized'));
        });
        if (localStorage.getItem('sidebar-minimized') === 'true') {
            sidebar.classList.add('minimized');
        }
    }

    // Interruptor de modo claro / oscuro
    const toggleThemeBtn = document.getElementById('toggle-theme');
    const themeIcon = document.getElementById('theme-icon');
    const themeLabel = document.getElementById('theme-label');
    const syncThemeUI = () => {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        if (themeIcon) {
            themeIcon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
        }
        if (themeLabel) {
            themeLabel.textContent = isDark ? 'Modo claro' : 'Modo oscuro';
        }
    };
    syncThemeUI();
    if (toggleThemeBtn) {
        toggleThemeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (isDark) {
                document.documentElement.removeAttribute('data-theme');
                localStorage.setItem('pos-theme', 'light');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                localStorage.setItem('pos-theme', 'dark');
            }
            syncThemeUI();
            if (profileDropdown) profileDropdown.style.display = 'none';
        });
    }

    // Menú de Perfil Dropdown
    const profileTrigger = document.getElementById('profile-trigger');
    const profileDropdown = document.getElementById('profile-dropdown');
    const changePassOpt = document.getElementById('change-pass-opt');
    const pwModal = document.getElementById('modal-password');
    const closePw = document.getElementById('close-pw-modal');

    if (profileTrigger && profileDropdown) {
        profileTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const visible = profileDropdown.style.display === 'block';
            profileDropdown.style.display = visible ? 'none' : 'block';
        });
    }

    if (changePassOpt) {
        changePassOpt.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            profileDropdown.style.display = 'none';
            if (pwModal) pwModal.style.display = 'flex';
        });
    }

    if (closePw) {
        closePw.addEventListener('click', () => {
            pwModal.style.display = 'none';
        });
    }

    // Lógica para Cambio de Logo
    const logoOpt = document.getElementById('change-logo-opt');
    const logoModal = document.getElementById('modal-logo');
    const closeLogo = document.getElementById('close-logo-modal');
    const inputLogo = document.getElementById('input-logo-file');
    const step1 = document.getElementById('step-1-select');
    const step2 = document.getElementById('step-2-crop');
    const imageToCrop = document.getElementById('image-to-crop');
    const btnCancelCrop = document.getElementById('btn-cancel-crop');
    let cropper = null;

    if (logoOpt) {
        logoOpt.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            profileDropdown.style.display = 'none';
            logoModal.style.display = 'flex';
        });
    }

    if (closeLogo) {
        closeLogo.addEventListener('click', () => {
            logoModal.style.display = 'none';
            if (cropper) cropper.destroy();
            step2.style.display = 'none';
            step1.style.display = 'block';
        });
    }

    if (inputLogo) {
        inputLogo.addEventListener('change', function(e) {
            const files = e.target.files;
            if (files && files.length > 0) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    step1.style.display = 'none';
                    step2.style.display = 'block';
                    imageToCrop.src = event.target.result;
                    
                    if (cropper) cropper.destroy();
                    cropper = new Cropper(imageToCrop, {
                        aspectRatio: NaN, 
                        viewMode: 1,
                        background: false,
                        autoCropArea: 1,
                        checkOrientation: false, // Ayuda con SVG y carga rápida
                        checkCrossOrigin: false
                    });
                };
                reader.readAsDataURL(files[0]);
            }
        });
    }

    if (btnCancelCrop) {
        btnCancelCrop.addEventListener('click', () => {
            if (cropper) cropper.destroy();
            step2.style.display = 'none';
            step1.style.display = 'block';
            inputLogo.value = '';
        });
    }

    const btnSaveMaster = document.getElementById('btn-save-config-master');

    if (btnSaveMaster) {
        btnSaveMaster.addEventListener('click', function() {
            const data = {
                nombre: document.getElementById('config-nombre').value,
                rfc: document.getElementById('config-ruc').value,
                telefono: document.getElementById('config-telefono').value,
                direccion: document.getElementById('config-direccion').value,
                mostrar_rfc: document.getElementById('check-mostrar-rfc').checked ? 1 : 0,
                mostrar_telefono: document.getElementById('check-mostrar-telefono').checked ? 1 : 0,
                mostrar_direccion: document.getElementById('check-mostrar-direccion').checked ? 1 : 0,
                password: document.getElementById('config-password-confirm').value,
                image: null
            };

            if (!data.nombre || !data.password) {
                Swal.fire('Atención', 'El nombre del negocio y su contraseña son obligatorios.', 'warning');
                return;
            }

            // Si hay un cropper activo, obtener la imagen recortada
            if (cropper && step2.style.display === 'block') {
                const canvas = cropper.getCroppedCanvas({
                    width: 400,
                    height: 400,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });
                data.image = canvas.toDataURL('image/png');
            }

            Swal.fire({
                title: 'Guardando cambios...',
                text: 'Actualizando la identidad del negocio en el sistema',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            $.post('$urlActualizarConfig', data, function(resp) {
                if (resp.success) {
                    Swal.fire({
                        title: '¡Todo listo!',
                        text: resp.message,
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }).fail(function() {
                Swal.fire('Error', 'Hubo un problema al conectar con el servidor.', 'error');
            });
        });
    }

    window.addEventListener('click', (e) => {
        // Cerrar dropdown si se hace clic fuera
        if (profileDropdown && !profileTrigger.contains(e.target)) {
            profileDropdown.style.display = 'none';
        }
    });

    $('#form-change-password').on('submit', function(e) {
        e.preventDefault();
        const \$form = $(this);
        const data = \$form.serialize();
        
        $.post('$urlCambiarPassword', data, function(resp) {
            if (resp.success) {
                Swal.fire('Éxito', resp.message, 'success');
                pwModal.style.display = 'none';
                \$form[0].reset();
            } else {
                Swal.fire('Error', resp.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error', 'No se pudo procesar la solicitud.', 'error');
        });
    });

    // Validación de Cierre de Sesión vs Caja Abierta (Prevenir descuadres)
    const logoutForm = document.getElementById('logout-form');
    if (logoutForm) {
        logoutForm.addEventListener('submit', function(e) {
            // Si ya confirmamos, enviar normalmente
            if (this.dataset.confirmed === 'true') {
                return; 
            }

            e.preventDefault();

            // Consultar estado de la caja de forma asíncrona
            $.get('$urlCheckSesion', function(resp) {
                if (resp && resp.hasOpenSession) {
                    Swal.fire({
                        title: 'Turno de caja activo',
                        text: 'No puedes cerrar sesión sin antes finalizar tu turno de caja para evitar descuadres. ¿Deseas ir a cerrar la caja ahora?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#2ecc71',
                        cancelButtonColor: '#95a5a6',
                        confirmButtonText: 'Sí, ir al arqueo',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            let url = '$urlCerrarCaja';
                            window.location.href = url.replace('999', resp.sessionId);
                        }
                    });
                } else {
                    // No hay caja abierta, cerrar sesión
                    logoutForm.dataset.confirmed = 'true';
                    logoutForm.submit();
                }
            }).fail(function() {
                // Si falla la petición por red, dejar salir por seguridad
                logoutForm.dataset.confirmed = 'true';
                logoutForm.submit();
            });
        });
    }

    // Normalización Inteligente Global (1ra Mayúscula, resto minúsculas)
    $(document).on('input', 'input[type="text"], textarea, .select2-search__field', function() {
        const \$el = $(this);

        const name = (\$el.attr('name') || '').toLowerCase();
        const type = (\$el.attr('type') || '').toLowerCase();
        const id = (\$el.attr('id') || '').toLowerCase();

        // 1. Excluir por ruta (Solo Login)
        const currentUrl = window.location.href.toLowerCase();
        if (currentUrl.includes('login')) return;

        // 2. Excluir por atributo explícito
        if (\$el.data('no-normalize') !== undefined || \$el.closest('[data-no-normalize]').length > 0) return;

        // 3. Excluir por Tipo de campo (Emails, Passwords, etc)
        const excludedTypes = ['password', 'email', 'number', 'url', 'file', 'hidden'];
        if (excludedTypes.includes(type)) return;

        // 4. Excluir por Nombre o ID (Códigos, Precios, Usuarios, Emails, etc)
        const excludedTerms = ['search', 'username', 'login', 'pass', 'codigo', 'ruc', 'precio', 'costo', 'stock', 'token', 'email', 'sku', 'monto', 'cantidad', 'efectivo', 'total', 'import', 'arqueo', 'cash', 'money', 'user', 'admin', 'valor', 'value', 'desc'];
        const isExcluded = excludedTerms.some(term => {
            return (name.includes(term)) || (id.includes(term));
        });
        if (isExcluded) return;

        const isNameField = name.includes('nombre') || name.includes('apellido') || id.includes('nombre') || id.includes('apellido') || id.includes('name');

        // Regla: Permitir letras y números (Dosis de medicamentos)
        let val = \$el.val();
        if (val.length > 0) {
            // Permitir letras, espacios, números y punto si es campo de nombre (nombre comercial)
            const allowedPattern = isNameField ? /[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ\s.]+/g : /[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ\s]+/g;
            const startPattern = isNameField ? /^[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ.]+/ : /^[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ]+/;

            val = val.replace(allowedPattern, '');
            
            // Ya no bloqueamos el inicio con números/puntos, solo caracteres raros
            val = val.replace(startPattern, '');
            
            if (val.length > 0) {
                const isSurnameField = name.includes('apellido') || id.includes('apellido');
                const isShortInput = \$el.is('input') && val.length < 50;

                // 1. Limpieza base: Permitir números, puntos (si aplica) y colapsar espacios
                val = val.replace(allowedPattern, '').replace(/\s+/g, ' ');

                // 2. Si es apellido, limitar a un máximo de 3 palabras para evitar nombres completos
                if (isSurnameField) {
                    let wordsLimit = val.split(/\s+/);
                    if (wordsLimit.length > 3) {
                        val = wordsLimit.slice(0, 3).join(' ');
                    }
                }

                // 3. Quitar basura al inicio (excepto letras y números)
                val = val.replace(/^[^a-zA-Z0-9áéíóúÁÉÍÓÚñÑ]+/, '');
                
                if (val.length > 0) {
                // 6. Aplicar Normalización (Title Case vs Sentence Case)
                const isProperNounField = ['nombre', 'apellido', 'proveedor', 'vendedor', 'auditor', 'responsable', 'completo', 'calle', 'colonia', 'ciudad', 'estado', 'sucursal'].some(t => name.includes(t) || id.includes(t));
                
                if (isProperNounField) {
                    // Smart Title Case para nombres en español (de, del, la, etc en minúsculas)
                    const particles = ['de', 'del', 'la', 'las', 'lo', 'los', 'y', 'e', 'u'];
                    let words = val.toLowerCase().split(/\s+/);
                    
                    if (words.length > 0) {
                        val = words.map((word, index) => {
                            // Si es la única palabra, capitalizar
                            if (words.length === 1) {
                                return word.charAt(0).toUpperCase() + word.slice(1);
                            }
                            // La última palabra siempre se capitaliza (núcleo del nombre/apellido)
                            if (index === words.length - 1 && word.length > 1) {
                                return word.charAt(0).toUpperCase() + word.slice(1);
                            }
                            // Primera palabra se capitaliza solo si NO es una partícula
                            if (index === 0) {
                                return particles.includes(word) ? word : (word.charAt(0).toUpperCase() + word.slice(1));
                            }
                            // Palabras intermedias se capitalizan solo si NO son partículas
                            return particles.includes(word) ? word : (word.charAt(0).toUpperCase() + word.slice(1));
                        }).join(' ');
                    }
                } else {
                    // Sentence Case (Solo la primera letra de la frase)
                    val = val.toLowerCase().replace(/^\s*\S/, function(a) { return a.toUpperCase(); });
                }
            }
            \$el.val(val);
        }
    }
});
JS
);
?>


<style>
/* Ocultar flechas (spinners) en campos numéricos globalmente */
input[type=number]::-webkit-outer-spin-button,
input[type=number]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
input[type=number] {
    -moz-appearance: textfield; /* Firefox */
}

/* Estilos para alertas globales centradas */
.alert {
    text-align: center;
    max-width: 800px;
    margin: 10px auto 20px auto !important;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
}
</style>

<?php
$this->registerJs(<<<JS
    // Desactivar el cambio de números con la rueda del ratón de forma agresiva
    document.addEventListener('wheel', function(e) {
        if (document.activeElement.type === 'number') {
            document.activeElement.blur();
        }
    }, { passive: false });
    
    $(document).on('focus', 'input[type=number]', function (e) {
        $(this).on('wheel.disableScroll', function (e) {
            e.preventDefault();
        });
    }).on('blur', 'input[type=number]', function (e) {
        $(this).off('wheel.disableScroll');
    });

    // Validación Global de Fechas (Máximo 4 cifras en el año)
    $(document).on('change', 'input[type="date"]', function() {
        var val = $(this).val();
        if (val) {
            var parts = val.split('-');
            var year = parts[0];
            if (year.length > 4) {
                $(this).val('');
                // Sin aviso intrusivo, solo limpiar para corregir
            }
        }
    });

    // Asegurar que todos los campos de fecha tengan un límite máximo de 4 cifras en el año
    $(document).ready(function() {
        $('input[type="date"]').each(function() {
            if (!$(this).attr('max')) {
                $(this).attr('max', '9999-12-31');
            }
        });
    });

    // --- Ojo de visibilidad de contraseñas global ---
    function applyPasswordToggle() {
        $('input[type="password"]').each(function() {
            const \$input = \$(this);
            if (\$input.hasClass('has-password-toggle')) {
                return;
            }
            // Evitar meter el ojito en campos ocultos o invisibles de autocompletado fake
            if (\$input.attr('name') === 'fake_pass_pos' || \$input.attr('tabindex') === '-1' || \$input.css('display') === 'none') {
                return;
            }
            \$input.addClass('has-password-toggle');

            // Asegurar que el padre sea position: relative y actúe como contenedor
            const \$parent = \$input.parent();
            if (\$parent.css('position') === 'static') {
                \$parent.css('position', 'relative');
            }

            // Crear span con íconos vectoriales SVG en línea para mostrar/ocultar
            const \$toggle = \$(
                '<span class="global-password-toggle" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; z-index: 10; display: flex; align-items: center; justify-content: center; opacity: 0.7; transition: opacity 0.2s;">' +
                    '<svg class="eye-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
                        '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>' +
                        '<circle cx="12" cy="12" r="3"></circle>' +
                    '</svg>' +
                    '<svg class="eye-off-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="display: none;">' +
                        '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>' +
                        '<line x1="1" y1="1" x2="23" y2="23"></line>' +
                    '</svg>' +
                '</span>'
            );

            // Ajustar padding-right para que el texto no tape el ojito
            \$input.css('padding-right', '36px');

            // Insertar el ojito
            \$input.after(\$toggle);

            // Evento alternar tipo text/password
            \$toggle.on('click', function() {
                if (\$input.attr('type') === 'password') {
                    \$input.attr('type', 'text');
                    \$toggle.find('.eye-icon').hide();
                    \$toggle.find('.eye-off-icon').show();
                } else {
                    \$input.attr('type', 'password');
                    \$toggle.find('.eye-icon').show();
                    \$toggle.find('.eye-off-icon').hide();
                }
            });

            \$toggle.on('mouseenter', function() { \$(this).css('opacity', '1'); });
            \$toggle.on('mouseleave', function() { \$(this).css('opacity', '0.7'); });
        });
    }

    // Registrar observadores para inicialización e inserciones dinámicas (SweetAlert, Modales, etc)
    \$(document).ready(function() {
        applyPasswordToggle();
    });
    \$(document).ajaxComplete(function() {
        applyPasswordToggle();
    });
    \$(document).on('shown.bs.modal', function() {
        applyPasswordToggle();
    });
    if (window.MutationObserver) {
        const observer = new MutationObserver(function() {
            observer.disconnect();
            applyPasswordToggle();
            observer.observe(document.body, { childList: true, subtree: true });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    } else {
        setInterval(applyPasswordToggle, 1000);
    }
JS
);
?>

<?php if (!Yii::$app->user->isGuest): ?>
<?php
$authTimeoutMs = (Yii::$app->user->authTimeout ?: 900) * 1000;
$this->registerJs(<<<JS
    (function() {
        let timeout;
        const inactivityTime = {$authTimeoutMs};

        function logout() {
            const logoutForm = document.getElementById('logout-form');
            if (logoutForm) {
                logoutForm.dataset.confirmed = 'true';
                logoutForm.submit();
            }
        }

        function resetTimer() {
            clearTimeout(timeout);
            timeout = setTimeout(logout, inactivityTime);
        }

        const events = ['mousemove', 'mousedown', 'keypress', 'touchmove', 'scroll', 'click'];
        events.forEach(function(name) {
            document.addEventListener(name, resetTimer, { passive: true });
        });

        resetTimer();
    })();
JS
);
?>
<?php endif; ?>

<script src="<?= Url::to('@web/js/cropper.min.js') ?>"></script>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();
