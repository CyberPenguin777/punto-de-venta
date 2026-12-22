<?php

namespace console\controllers;

use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

/**
 * Inicializador de RBAC para Punto de Venta.
 *
 * Estructura de roles:
 *   SuperAdmin → Administrador   (SuperAdmin hereda todo lo de Administrador)
 *   Cajero                       (rol independiente)
 *
 * El único rol que puede desactivar/editar a otros Administradores es SuperAdmin.
 * El primer usuario creado en el setup recibe automáticamente el rol SuperAdmin.
 */
class RbacController extends Controller
{
    /**
     * Inicializa (o reinicia) los roles del sistema.
     * ADVERTENCIA: Elimina todos los roles y asignaciones existentes.
     */
    public function actionInit()
    {
        $auth = Yii::$app->authManager;
        $auth->removeAll();

        // Rol: Cajero — acceso al POS y operaciones de caja
        $cajero = $auth->createRole('Cajero');
        $auth->add($cajero);

        // Rol: Administrador — acceso completo al sistema de gestión
        $admin = $auth->createRole('Administrador');
        $auth->add($admin);

        // Rol: SuperAdmin — hereda todo de Administrador + puede gestionar otros admins
        $superAdmin = $auth->createRole('SuperAdmin');
        $auth->add($superAdmin);
        $auth->addChild($superAdmin, $admin);

        echo "[OK] RBAC inicializado:\n";
        echo "   - SuperAdmin → Administrador (jerarquía)\n";
        echo "   - Cajero (rol independiente)\n";
        return ExitCode::OK;
    }

    /**
     * Asigna un rol a un usuario por su ID.
     * Uso: php yii rbac/assign SuperAdmin 1
     */
    public function actionAssign($roleName, $userId)
    {
        $auth = Yii::$app->authManager;
        $role = $auth->getRole($roleName);

        if (!$role) {
            echo "[ERROR] El rol '{$roleName}' no existe. Roles disponibles: SuperAdmin, Administrador, Cajero.\n";
            return ExitCode::UNSPECIFIED_ERROR;
        }

        try {
            $auth->assign($role, $userId);
            echo "[OK] Rol '{$roleName}' asignado al usuario ID {$userId}.\n";
        } catch (\Exception $e) {
            echo "[ERROR] Error: " . $e->getMessage() . "\n";
            return ExitCode::UNSPECIFIED_ERROR;
        }

        return ExitCode::OK;
    }

    /**
     * Muestra el estado actual de los roles y asignaciones.
     */
    public function actionStatus()
    {
        $auth = Yii::$app->authManager;

        echo "=== Roles definidos ===\n";
        foreach ($auth->getRoles() as $role) {
            echo "  {$role->name}\n";
        }

        echo "\n=== Jerarquía ===\n";
        $children = Yii::$app->db->createCommand('SELECT parent, child FROM auth_item_child')->queryAll();
        foreach ($children as $c) {
            echo "  {$c['parent']} → {$c['child']}\n";
        }

        echo "\n=== Asignaciones ===\n";
        $assignments = Yii::$app->db->createCommand('SELECT user_id, item_name FROM auth_assignment ORDER BY user_id')->queryAll();
        foreach ($assignments as $a) {
            echo "  Usuario {$a['user_id']}: {$a['item_name']}\n";
        }

        return ExitCode::OK;
    }
}
