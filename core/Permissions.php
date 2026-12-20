<?php

require_once __DIR__ . '/PluginInformes.php';
require_once __DIR__ . '/PluginCompras.php';
require_once __DIR__ . '/PluginAlertas.php';

class Permissions
{
    private const PROFILE_KEYS = [
        'ver_socios', 'crear_socios', 'edit_socios',
        'ver_productos', 'crear_productos', 'edit_productos',
        'ver_variedades', 'crear_variedades', 'edit_variedades',
        'ver_categorias', 'crear_categorias', 'edit_categorias',
        'ver_proveedores', 'crear_proveedores', 'edit_proveedores',
        'ver_personal', 'crear_personal', 'edit_personal',
        'ver_roles', 'crear_roles', 'edit_roles',
        'ver_cuotas', 'crear_cuotas', 'edit_cuotas',
    ];

    private const EXTRA_KEYS = [
        'ver_dispensario',
        'ver_compras',
        'crear_compras',
        'ver_informes',
        'ver_bandeja_contacto',
        'edit_bandeja_contacto',
        'ver_configuracion',
        'edit_configuracion',
        'ver_historial_dispensario',
        'imprimir_ticket_dispensario',
        'imprimir_factura_dispensario',
        'anular_ventas',
    ];

    public static function definitions(): array
    {
        $definitions = [
            'Club' => [
                'ver_socios' => 'Consultar socios',
                'crear_socios' => 'Dar de alta socios',
                'edit_socios' => 'Modificar socios',
                'ver_cuotas' => 'Consultar cuotas',
                'crear_cuotas' => 'Crear cuotas',
                'edit_cuotas' => 'Modificar cuotas',
            ],
            'Inventario' => [
                'ver_productos' => 'Consultar productos',
                'crear_productos' => 'Crear productos',
                'edit_productos' => 'Modificar productos',
                'ver_categorias' => 'Consultar categorías',
                'crear_categorias' => 'Crear categorías',
                'edit_categorias' => 'Modificar categorías',
                'ver_variedades' => 'Consultar variedades',
                'crear_variedades' => 'Crear variedades',
                'edit_variedades' => 'Modificar variedades',
            ],
            'Compras' => [
                'ver_proveedores' => 'Consultar proveedores',
                'crear_proveedores' => 'Crear proveedores',
                'edit_proveedores' => 'Modificar proveedores',
                'ver_compras' => 'Consultar compras',
                'crear_compras' => 'Registrar compras',
            ],
            'Dispensario' => [
                'ver_dispensario' => 'Acceder al TPV',
                'ver_historial_dispensario' => 'Consultar historial de ventas',
                'imprimir_ticket_dispensario' => 'Imprimir tickets',
                'imprimir_factura_dispensario' => 'Generar facturas',
                'anular_ventas' => 'Anular ventas',
            ],
            'Control' => [
                'ver_informes' => 'Consultar informes',
                'ver_bandeja_contacto' => 'Consultar mensajes de contacto',
                'edit_bandeja_contacto' => 'Marcar mensajes como leídos',
                'ver_personal' => 'Consultar personal',
                'crear_personal' => 'Crear cuentas de personal',
                'edit_personal' => 'Modificar cuentas de personal',
                'ver_roles' => 'Consultar roles y permisos',
                'crear_roles' => 'Crear roles',
                'edit_roles' => 'Modificar roles',
                'ver_configuracion' => 'Consultar configuración',
                'edit_configuracion' => 'Modificar configuración',
            ],
        ];
        if (defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION) {
            unset($definitions['Control']['ver_bandeja_contacto'], $definitions['Control']['edit_bandeja_contacto']);
        }
        return $definitions;
    }

    public static function keys(): array
    {
        return array_merge(self::PROFILE_KEYS, self::EXTRA_KEYS);
    }

    public static function normalizeOverrides($submitted): array
    {
        if (!is_array($submitted)) {
            throw new InvalidArgumentException('La matriz de permisos individuales no es válida.');
        }

        $overrides = [];
        foreach ($submitted as $key => $value) {
            if (!in_array($key, self::keys(), true)) {
                throw new InvalidArgumentException('Se ha recibido un permiso no reconocido.');
            }
            if ($value === 'inherit' || $value === '') {
                continue;
            }
            if ($value !== 'allow' && $value !== 'deny') {
                throw new InvalidArgumentException('El valor de un permiso individual no es válido.');
            }
            $overrides[$key] = $value === 'allow' ? 1 : 0;
        }

        return $overrides;
    }

    public static function resolve(int $profileId, array $profile, array $overrides = []): array
    {
        $permissions = [];
        foreach (self::PROFILE_KEYS as $key) {
            $permissions[$key] = (int) ($profile[$key] ?? 0) === 1 ? 1 : 0;
        }

        $master = $profileId === 1;
        $permissions += [
            'ver_dispensario' => $profileId === 5 ? 0 : 1,
            'ver_compras' => ($profileId === 1 || $profileId === 5) ? 1 : 0,
            'crear_compras' => ($profileId === 1 || $profileId === 5) ? 1 : 0,
            'ver_informes' => $master ? 1 : 0,
            'ver_bandeja_contacto' => $master ? 1 : 0,
            'edit_bandeja_contacto' => $master ? 1 : 0,
            'ver_configuracion' => $master ? 1 : 0,
            'edit_configuracion' => $master ? 1 : 0,
            'ver_historial_dispensario' => $master ? 1 : 0,
            'imprimir_ticket_dispensario' => $master ? 1 : 0,
            'imprimir_factura_dispensario' => $master ? 1 : 0,
            'anular_ventas' => ($master || (int) ($profile['edit_socios'] ?? 0) === 1) ? 1 : 0,
        ];

        if ($master) {
            return array_fill_keys(self::keys(), 1);
        }

        foreach ($overrides as $key => $allowed) {
            if (in_array($key, self::keys(), true) && ($allowed === 0 || $allowed === 1 || $allowed === '0' || $allowed === '1')) {
                $permissions[$key] = (int) $allowed;
            }
        }

        return $permissions;
    }

    public static function forUser(PDO $db, int $userId, int $profileId): array
    {
        $stmt = $db->prepare('SELECT * FROM perfiles WHERE id_perfil = :id LIMIT 1');
        $stmt->execute(['id' => $profileId]);
        $profile = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$profile) {
            throw new RuntimeException('No se encontró el perfil asignado a la cuenta.');
        }

        if ($profileId === 1) {
            return self::resolve($profileId, $profile);
        }

        $stmt = $db->prepare('SELECT permission_key, allowed FROM user_permission_overrides WHERE user_id = :id');
        $stmt->execute(['id' => $userId]);
        $overrides = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $overrides[$row['permission_key']] = (int) $row['allowed'];
        }

        return self::resolve($profileId, $profile, $overrides);
    }

    public static function allows(string $key, ?array $permissions = null, ?int $profileId = null): bool
    {
        $profileId = $profileId ?? (int) ($_SESSION['perfil_id'] ?? 0);
        if ($profileId === 1) {
            return in_array($key, self::keys(), true);
        }
        if (!in_array($key, self::keys(), true)) {
            return false;
        }
        $permissions = $permissions ?? ($_SESSION['permisos'] ?? []);
        return (int) ($permissions[$key] ?? 0) === 1;
    }

    public static function current(): array
    {
        if ((int) ($_SESSION['perfil_id'] ?? 0) === 1) {
            return array_fill_keys(self::keys(), 1);
        }
        return is_array($_SESSION['permisos'] ?? null) ? $_SESSION['permisos'] : [];
    }

    public static function hasAdministrationAccess(array $permissions): bool
    {
        return self::administrationGroups($permissions) !== [];
    }

    public static function administrationGroups(array $permissions): array
    {
        if ((int) ($_SESSION['perfil_id'] ?? 0) === 1) {
            $permissions = array_fill_keys(self::keys(), 1);
        }

        $definitions = [
            'Club' => [
                ['permission' => ['ver_socios', 'crear_socios', 'edit_socios'], 'label' => 'Socios', 'url' => '/socios', 'icon' => 'bi-people'],
                ['permission' => ['ver_cuotas', 'crear_cuotas', 'edit_cuotas'], 'label' => 'Cuotas', 'url' => '/cuotas', 'icon' => 'bi-wallet2'],
                ['permission' => ['ver_cuotas', 'edit_cuotas'], 'label' => 'Alertas de cuotas', 'url' => '/alertas-cuotas', 'icon' => 'bi-calendar-event'],
            ],
            'Compras' => [
                ['permission' => ['ver_compras', 'crear_compras'], 'label' => 'Compras', 'url' => '/compras', 'icon' => 'bi-cart3'],
                ['permission' => ['ver_proveedores', 'crear_proveedores', 'edit_proveedores'], 'label' => 'Proveedores', 'url' => '/proveedores', 'icon' => 'bi-truck'],
            ],
            'Inventario' => [
                ['permission' => ['ver_productos', 'crear_productos', 'edit_productos'], 'label' => 'Productos', 'url' => '/productos', 'icon' => 'bi-box-seam'],
                ['permission' => ['ver_productos', 'edit_productos'], 'label' => 'Control de inventario', 'url' => '/control-inventario', 'icon' => 'bi-clipboard-check'],
                ['permission' => ['ver_categorias', 'crear_categorias', 'edit_categorias'], 'label' => 'Categorías', 'url' => '/categorias', 'icon' => 'bi-tags'],
                ['permission' => ['ver_variedades', 'crear_variedades', 'edit_variedades'], 'label' => 'Variedades', 'url' => '/variedades', 'icon' => 'bi-flower1'],
            ],
            'Control' => [
                ['permission' => ['ver_informes'], 'label' => 'Informes', 'url' => '/informes', 'icon' => 'bi-bar-chart-line'],
                ['permission' => ['ver_bandeja_contacto', 'edit_bandeja_contacto'], 'label' => 'Mensajes de contacto', 'url' => '/contacto/bandeja', 'icon' => 'bi-envelope'],
                ['permission' => ['ver_personal', 'crear_personal', 'edit_personal'], 'label' => 'Personal y usuarios', 'url' => '/personal', 'icon' => 'bi-person-badge'],
                ['permission' => ['ver_roles', 'crear_roles', 'edit_roles'], 'label' => 'Roles y permisos', 'url' => '/roles', 'icon' => 'bi-shield-lock'],
                ['permission' => ['ver_configuracion', 'edit_configuracion'], 'label' => 'Configuración', 'url' => '/configuracion', 'icon' => 'bi-gear'],
            ],
        ];

        if ((int) ($_SESSION['perfil_id'] ?? 0) === 1
            && is_file((defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/plugins/auditoria/AuditoriaController.php')) {
            $definitions['Control'][] = [
                'permission' => ['ver_configuracion'], 'label' => 'Auditoría de actividad',
                'url' => '/auditoria', 'icon' => 'bi-shield-check',
            ];
        }
        if ((int) ($_SESSION['perfil_id'] ?? 0) === 1
            && is_file((defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/plugins/copias_seguridad/CopiasSeguridadController.php')) {
            $definitions['Control'][] = [
                'permission' => ['ver_configuracion'], 'label' => 'Copias de seguridad',
                'url' => '/copias-seguridad', 'icon' => 'bi-archive',
            ];
        }

        if (!PluginInformes::disponible()
            && !(defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION)
            && (int) ($_SESSION['perfil_id'] ?? 0) === 1
            && class_exists('Demo') && !Demo::activa()) {
            $definitions['Control'][] = [
                'permission' => ['ver_informes'], 'label' => 'Uso de la demo',
                'url' => '/informes/demo', 'icon' => 'bi-people'
            ];
        }

        $groups = [];
        foreach ($definitions as $name => $items) {
            $visible = [];
            foreach ($items as $item) {
                if (in_array($item['url'], ['/compras', '/proveedores'], true) && !PluginCompras::disponible()) {
                    continue;
                }
                if ($item['url'] === '/informes' && !PluginInformes::disponible()) {
                    continue;
                }
                if ($item['url'] === '/alertas-cuotas'
                    && (PluginAlertas::controlador('cuotas') === null || (int) ($permissions['ver_socios'] ?? 0) !== 1)) {
                    continue;
                }
                if ($item['url'] === '/control-inventario' && PluginAlertas::controlador('inventario') === null) {
                    continue;
                }
                if (defined('CCSM_DISTRIBUTION') && CCSM_DISTRIBUTION && $item['url'] === '/contacto/bandeja') {
                    continue;
                }
                foreach ($item['permission'] as $permission) {
                    if ((int) ($permissions[$permission] ?? 0) === 1) {
                        $visible[] = $item;
                        break;
                    }
                }
            }
            if ($visible) {
                $groups[$name] = $visible;
            }
        }
        return $groups;
    }
}
