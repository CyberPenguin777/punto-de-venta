<?php
declare(strict_types=1);

/**
 * Crea deploy/demo/demo.sqlite a partir de database/schema.sql adaptado a SQLite
 * y carga datos ficticios para la demostración de solo lectura.
 */

$root = dirname(__DIR__, 2);
$schemaFile = $root . '/database/schema.sql';
$dbFile = __DIR__ . '/demo.sqlite';

if (!file_exists($schemaFile)) {
    fwrite(STDERR, "No se encontró database/schema.sql\n");
    exit(1);
}

if (file_exists($dbFile)) {
    unlink($dbFile);
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = OFF;');

$sql = file_get_contents($schemaFile);

// Extraer únicamente los bloques CREATE TABLE (...) ... ;
preg_match_all('/CREATE TABLE\s+`([^`]+)`\s*\((.*?)\)\s*ENGINE=[^;]*;/s', $sql, $matches, PREG_SET_ORDER);

foreach ($matches as $m) {
    $table = $m[1];
    $body = $m[2];

    // Limpiar sintaxis específica de MySQL para compatibilidad con SQLite
    $lines = explode("\n", $body);
    $cleanLines = [];
    $primaryKeyCols = [];

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || $trim === ',') {
            continue;
        }
        // Omitir índices secundarios y constraints complejos de MySQL
        if (preg_match('/^(UNIQUE\s+KEY|KEY|CONSTRAINT|FULLTEXT|SPATIAL)\b/i', $trim)) {
            continue;
        }
        if (preg_match('/^PRIMARY\s+KEY\s*\((.+)\)/i', $trim, $pk)) {
            $cols = array_map(fn($c) => trim($c, " `"), explode(',', $pk[1]));
            $primaryKeyCols = $cols;
            continue;
        }

        $line = rtrim($trim, ',');
        $line = preg_replace('/\s+CHARACTER SET\s+\w+/i', '', $line);
        $line = preg_replace('/\s+COLLATE\s+\w+/i', '', $line);
        $line = preg_replace('/\s+unsigned\b/i', '', $line);
        $line = preg_replace('/\s+ON UPDATE CURRENT_TIMESTAMP/i', '', $line);
        $line = preg_replace('/\bAUTO_INCREMENT\b/i', '', $line);
        $line = preg_replace('/\benum\s*\([^)]+\)/i', 'TEXT', $line);
        $line = preg_replace('/\btinyint(?:\(\d+\))?/i', 'INTEGER', $line);
        $line = preg_replace('/\bsmallint(?:\(\d+\))?/i', 'INTEGER', $line);
        $line = preg_replace('/\bint(?:\(\d+\))?/i', 'INTEGER', $line);
        $line = preg_replace('/\bdecimal\s*\(\d+\s*,\s*\d+\)/i', 'REAL', $line);
        $line = preg_replace('/\bvarchar\s*\(\d+\)/i', 'TEXT', $line);
        $line = preg_replace('/\bCOMMENT\s+\'[^\']*\'/i', '', $line);
        $line = preg_replace('/\bDEFAULT\s+\'(\d+)\'/i', 'DEFAULT $1', $line);

        // Si es columna `id` INTEGER y es llave primaria única, usar AUTOINCREMENT de SQLite
        if (preg_match('/^`([^`]+)`\s+INTEGER\b/i', $line, $cm)) {
            $colName = $cm[1];
            $cleanLines[] = ['col' => $colName, 'def' => $line];
        } else {
            $cleanLines[] = ['col' => null, 'def' => $line];
        }
    }

    $defs = [];
    foreach ($cleanLines as $item) {
        if (count($primaryKeyCols) === 1 && $item['col'] === $primaryKeyCols[0]) {
            $defs[] = '`' . $item['col'] . '` INTEGER PRIMARY KEY AUTOINCREMENT';
        } else {
            $defs[] = $item['def'];
        }
    }
    if (count($primaryKeyCols) > 1) {
        $pkQuoted = implode(', ', array_map(fn($c) => '`' . $c . '`', $primaryKeyCols));
        $defs[] = "PRIMARY KEY ($pkQuoted)";
    }

    $createSql = "CREATE TABLE `$table` (\n  " . implode(",\n  ", $defs) . "\n);";
    $pdo->exec($createSql);
}

// Datos ficticios de demostración
$now = time();
$today = date('Y-m-d');
$in45Days = date('Y-m-d', strtotime('+45 days'));
$in180Days = date('Y-m-d', strtotime('+180 days'));
$passwordHash = password_hash('DemoPOS2026!', PASSWORD_BCRYPT);
$authKey = bin2hex(random_bytes(16));

// Rol administrador
$pdo->exec("INSERT INTO rol (id, nombre) VALUES (1, 'Administrador');");

// Usuario de prueba público (documentado en README)
$stmt = $pdo->prepare("
    INSERT INTO usuario (id, rol_id, username, password_hash, email, activo, nombres, apellido_paterno, apellido_materno, auth_key, status, created_at, updated_at)
    VALUES (1, 1, 'demo', :hash, 'demo@ejemplo.local', 1, 'Usuario', 'Demo', '', :auth_key, 10, :now, :now)
");
$stmt->execute([':hash' => $passwordHash, ':auth_key' => $authKey, ':now' => $now]);

// RBAC mínimo para el usuario demo
$pdo->exec("INSERT INTO auth_item (name, type, description, created_at, updated_at) VALUES ('admin', 1, 'Administrador', $now, $now);");
$pdo->exec("INSERT INTO auth_assignment (item_name, user_id, created_at) VALUES ('admin', '1', $now);");

// Configuración del negocio ficticio
$pdo->exec("INSERT INTO configuracion (id, nombre_negocio) VALUES (1, 'Distribuidora Comercial Norte');");

// Catálogos base
$pdo->exec("INSERT INTO categoria (id, nombre) VALUES (1, 'Analgésicos'), (2, 'Higiene personal'), (3, 'Vitaminas');");
$pdo->exec("INSERT INTO marca (id, nombre) VALUES (1, 'Genérica Norte'), (2, 'Salud Plus');");
$pdo->exec("INSERT INTO unidad_medida (id, nombre) VALUES (1, 'Caja'), (2, 'Frasco'), (3, 'Pieza');");
$pdo->exec("INSERT INTO proveedor (id, nombre, contacto, telefono, email) VALUES (1, 'Proveedor Ejemplo S.A.', 'Ana Torres', '555-0101', 'ventas@proveedor-ejemplo.local');");

// Productos ficticios (con algunos bajo stock y próximos a vencer para que el dashboard muestre alertas reales)
$pdo->exec("
    INSERT INTO producto (id, categoria_id, marca_id, unidad_medida_id, codigo_barras, codigo_interno, nombre_comercial, nombre_generico, precio_venta, stock_minimo, activo, es_servicio)
    VALUES
      (1, 1, 1, 1, '7501000000011', 'INT-001', 'Paracetamol 500 mg (20 tabs)', 'Paracetamol', 45.00, 10, 1, 0),
      (2, 1, 2, 1, '7501000000028', 'INT-002', 'Ibuprofeno 400 mg (10 tabs)', 'Ibuprofeno', 58.00, 15, 1, 0),
      (3, 2, 2, 2, '7501000000035', 'INT-003', 'Gel antibacterial 250 ml', 'Alcohol en gel', 38.50, 8, 1, 0),
      (4, 3, 1, 2, '7501000000042', 'INT-004', 'Vitamina C 1000 mg (30 tabs)', 'Ácido ascórbico', 120.00, 5, 1, 0);
");

// Lotes ficticios
$pdo->exec("
    INSERT INTO lote_producto (id, producto_id, numero_lote, fecha_vencimiento, stock_actual, costo_compra)
    VALUES
      (1, 1, 'L-2026-A', '$in180Days', 32, 24.00),
      (2, 2, 'L-2026-B', '$in45Days', 4, 32.00),
      (3, 3, 'L-2026-C', '$in180Days', 18, 19.50),
      (4, 4, 'L-2026-D', '$in45Days', 9, 68.00);
");

// Sesión de caja y venta ficticia de hoy
$pdo->exec("INSERT INTO sesion_caja (id, usuario_id, monto_inicial, fecha_apertura, estado) VALUES (1, 1, 500.00, '$today 08:00:00', 'abierta');");
$pdo->exec("INSERT INTO venta (id, usuario_id, sesion_caja_id, fecha, total, estado) VALUES (1, 1, 1, '$today 10:15:00', 148.00, 'completada');");
$pdo->exec("INSERT INTO venta_detalle (id, venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (1, 1, 1, 2, 45.00, 90.00), (2, 1, 2, 1, 58.00, 58.00);");

echo "Base de datos de demostración creada en: $dbFile\n";
