# Punto de venta

Desarrollé este sistema para una farmacia local que necesitaba registrar ventas y controlar las existencias por lote. En el mostrador, el lector de códigos agiliza la captura de productos. Al cobrar, el personal puede abrir el cajón de dinero e imprimir el ticket.

El panel administrativo permite revisar caducidades y consultar los movimientos de cada turno. La aplicación usa PHP con Yii2 Advanced y guarda los datos en MySQL.

## Demostración en línea

Puedes probar la interfaz administrativa en modo de **solo lectura** (base SQLite con datos ficticios, desplegada desde la rama [`demo`](https://github.com/CyberPenguin777/punto-de-venta/tree/demo)):

- **URL:** https://punto-de-venta-ssap.onrender.com
- **Usuario de prueba:** `demo`
- **Contraseña:** `DemoPOS2026!`

> Al estar hospedada en el plan gratuito de Render, la primera carga tras un periodo de inactividad puede tardar unos segundos. Las acciones de escritura están deshabilitadas en la demostración.

## Vista previa

La interfaz administrativa incluye modo claro y modo oscuro. Para cambiar de tema, abre el menú del perfil en la esquina superior derecha y selecciona el interruptor de modo claro/oscuro (la preferencia se guarda en el navegador).

| Modo claro | Modo oscuro |
| :--------- | :---------- |
| ![Dashboard en modo claro](./assets/dashboard-light.png) | ![Dashboard en modo oscuro](./assets/dashboard-dark.png) |
| ![Punto de venta en modo claro](./assets/pos-light.png) | ![Punto de venta en modo oscuro](./assets/pos-dark.png) |
| ![Catálogo de productos en modo claro](./assets/productos-light.png) | ![Catálogo de productos en modo oscuro](./assets/productos-dark.png) |

<table>
  <tr>
    <th width="65%" align="left">Reportes</th>
    <th width="35%" align="left">Acceso</th>
  </tr>
  <tr>
    <td width="65%" valign="middle">
      <img src="./assets/reportes-light.png" alt="Reportes y analítica" width="100%">
    </td>
    <td width="35%" valign="middle" align="center">
      <img src="./assets/login-light.png" alt="Pantalla de inicio de sesión" width="100%">
    </td>
  </tr>
</table>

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

1. Instala una versión de PHP compatible con [composer.json](composer.json) y aplica los parches de seguridad. Elige como mínimo la revisión 8.2.37, 8.3.38, 8.4.29 u 8.5.14 de tu rama.
2. Instala las dependencias con Composer y revisa el resultado de la auditoría.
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
