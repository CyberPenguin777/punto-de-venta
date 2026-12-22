# Despliegue de la demostración (Render + SQLite)

Esta carpeta contiene los archivos necesarios para desplegar una versión de **solo lectura** del sistema en Render, usando una base de datos SQLite con datos ficticios.

## Credenciales de prueba

- **Usuario:** `demo`
- **Contraseña:** `DemoPOS2026!`
- **Modo:** solo lectura (`DEMO_MODE=true`). Permite consultar módulos, ver gráficas, simular la vista del punto de venta y exportar reportes; bloquea altas, ediciones y borrados.

## Archivos incluidos

- `Dockerfile`: construye la imagen PHP 8.3 + Apache con `pdo_sqlite`, genera `*-local.php` y ejecuta `build_demo_db.php`.
- `build_demo_db.php`: crea `deploy/demo/demo.sqlite` a partir de `database/schema.sql` adaptado a SQLite y carga datos ficticios.
- `entrypoint.sh`: ajusta el puerto `$PORT` asignado por Render y arranca Apache.
- `render.yaml`: definición lista para desplegar en Render desde la rama `demo`.

## Pasos para desplegar en Render

1. Sube la rama `demo` a GitHub (`git push -u origin demo`).
2. En Render, crea un nuevo **Web Service** conectado al repositorio `CyberPenguin777/punto-de-venta`.
3. Selecciona la rama **`demo`**, entorno **Docker**, y ruta del Dockerfile `./deploy/demo/Dockerfile` (o usa **Blueprint** para leer `deploy/demo/render.yaml`).
4. Verifica que la variable de entorno `DEMO_MODE` esté en `true`.
5. Al finalizar la compilación, abre la URL generada por Render e inicia sesión con el usuario de prueba.
