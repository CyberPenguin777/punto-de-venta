# Punto de venta

> **Demostración en línea (solo lectura):** https://punto-de-venta-ssap.onrender.com
> - **Usuario de prueba:** `demo`
> - **Contraseña:** `DemoPOS2026!`
>
> Tras un periodo de inactividad, Render puede tardar cerca de un minuto en iniciar la aplicación. Deja la pestaña abierta mientras carga.

[Guía técnica de la demostración](./deploy/demo/README.md)

Sistema web de punto de venta e inventario desarrollado con **PHP** y **Yii2 Advanced** (MySQL). Centraliza la operación de mostrador (ventas, impresión de tickets y cortes de caja) y la administración de catálogo, lotes, caducidades, proveedores, compras, cotizaciones y reportes exportables en PDF y Excel.

## Origen y alcance del proyecto

Este software nació a partir de un trabajo real diseñado para un **negocio farmacéutico local** y entregado en funcionamiento. La entrega incluyó la puesta en marcha del sistema y la integración con el equipo físico de mostrador: **cajón de dinero, impresora de tickets y lector de código de barras**.

> **Nota:** esta versión pública fue limpiada de nombres, logotipos, bases de datos y credenciales de la implementación original. Su arquitectura es **modular y reutilizable**, por lo que puede adaptarse a otros giros comerciales además de farmacias (con soporte opcional para lotes, caducidades y unidades de medida).

## Vista previa

La interfaz administrativa incluye modo claro y modo oscuro. Para cambiar de tema, abre el menú del perfil en la esquina superior derecha y selecciona el interruptor de modo claro/oscuro (la preferencia se guarda en el navegador).

| Modo claro | Modo oscuro |
| :--------- | :---------- |
| ![Dashboard en modo claro](./assets/dashboard-light.png) | ![Dashboard en modo oscuro](./assets/dashboard-dark.png) |
| ![Punto de venta en modo claro](./assets/pos-light.png) | ![Punto de venta en modo oscuro](./assets/pos-dark.png) |
| ![Catálogo de productos en modo claro](./assets/productos-light.png) | ![Catálogo de productos en modo oscuro](./assets/productos-dark.png) |

| Reportes | Acceso |
| :------- | :----- |
| ![Reportes y analítica](./assets/reportes-light.png) | ![Pantalla de inicio de sesión](./assets/login-light.png) |

## Módulos incluidos

### Mostrador (`frontend/`)
- **Punto de venta (`PosController`):** registro de ventas y generación de ticket imprimible.
- **Control de caja (`CajaController`):** apertura, seguimiento y cierre de turnos.

### Administración (`backend/`)
- **Catálogo e inventario (`ProductoController`, `CategoriaController`, `MarcaController`, `UnidadMedidaController`):** control de productos, lotes, conteo físico histórico y ajuste masivo.
- **Compras y proveedores (`CompraController`, `ProveedorController`):** gestión de proveedores y generación de comprobantes PDF.
- **Cotizaciones (`CotizacionController`):** armado y descarga de cotizaciones en PDF.
- **Reportes (`ReporteController`, `CajaController`):** reportes de ventas y cortes de turno en PDF, y exportación de inventario a Excel (`.xlsx`).
- **Usuarios y permisos (`UserController`, `RbacController`):** autenticación, roles de acceso y configuración general.
- **Seguimiento interno (`ProjectController`, `ProjectUserController`, `TaskController`):** asignación de tareas y usuarios.

## Estructura del proyecto

```text
punto-de-venta/
├── backend/       # Panel administrativo, reportes PDF/Excel y control de inventario
├── frontend/      # Interfaz de punto de venta (mostrador) y tickets
├── common/        # Modelos compartidos, configuración base y plantillas de correo
├── console/       # Migraciones, inicialización RBAC y comandos CLI
└── environments/  # Plantillas de configuración de Yii2
```

## Puesta en marcha local

1. **Requisitos mínimos (seguridad PHP):** usa una versión de PHP parcheada contra las vulnerabilidades de 2026 (`CVE-2026-109618`, `CVE-2026-109619` y `CVE-2026-151070`): **PHP 8.2.37+, 8.3.38+, 8.4.29+ o 8.5.14+**.
2. Instala las dependencias de PHP con Composer y verifica auditoría:
   ```bash
   composer install
   composer audit
   ```
3. Copia las plantillas de configuración y coloca tus credenciales locales:
   ```bash
   cp common/config/main-local.php.example common/config/main-local.php
   cp backend/config/main-local.php.example backend/config/main-local.php
   cp frontend/config/main-local.php.example frontend/config/main-local.php
   cp common/config/params-local.php.example common/config/params-local.php
   cp backend/config/params-local.php.example backend/config/params-local.php
   cp frontend/config/params-local.php.example frontend/config/params-local.php
   cp console/config/params-local.php.example console/config/params-local.php
   ```
4. Crea una base de datos MySQL (`pos_general`, charset `utf8mb4`) e importa el esquema limpio **sin datos reales**:
   ```bash
   mysql -u TU_USUARIO -p pos_general < database/schema.sql
   ```
5. Configura tu servidor web apuntando a `frontend/web` (mostrador) y `backend/web` (administración). Al abrir el panel administrativo sin usuarios registrados, el sistema redirige automáticamente al asistente inicial (`site/setup`) para crear la primera cuenta administradora.

## Seguridad

- No se incluyen contraseñas, `cookieValidationKey`, logotipos, scripts de depuración ni bases de datos reales.
- Los archivos `*-local.php`, `*.sqlite`, `vendor/` y `runtime/` están excluidos en `.gitignore`.
- Las cargas de imágenes validan extensión, MIME real (`finfo`), tamaño (máx. 2 MB), renombrado aleatorio y bloquean ejecución PHP con `.htaccess`.
- `backend/config/main.php` y los controladores administrativos exigen autenticación (`AccessControl`) y rol administrador; las cookies usan `httpOnly` y `SameSite=Lax`.
- `YII_DEBUG` permanece en `false` y `YII_ENV` en `prod` por defecto.

## Licencia

Este proyecto se distribuye bajo la licencia **BSD-3-Clause**. La estructura base de Yii2 conserva el aviso original de Yii Software LLC en [LICENSE.md](./LICENSE.md).
