<?php
// /src/Models/User.php

require_once dirname(__DIR__, 2) . '/core/Auditoria.php';

class User
{
    //  * Busca un usuario por su nickname de forma inmune a mayúsculas/minúsculas en producción

    public static function findByUsername($username)
    {
        try {
            $db = Database::getConnection();

            // 🌟 BLINDAJE DE PRODUCCIÓN: Pasamos ambos lados a minúsculas y limpiamos espacios con trim()
            $sql = "SELECT * FROM users WHERE LOWER(username) = LOWER(:username) LIMIT 1";

            $stmt = $db->prepare($sql);
            $stmt->execute(['username' => trim($username)]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return false;
            }

            return $user;
        } catch (PDOException $e) {
            // En caso de fallo preventivo en el hosting, retornamos falso
            return false;
        }
    }

    // Devuelve cuántos usuarios existen, o null si la base de datos no responde
    public static function count()
    {
        try {
            $db = Database::getConnection();
            return (int) $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        } catch (PDOException $e) {
            return null;
        }
    }

    //  * Recupera todos los usuarios cruzando los datos con sus perfiles de rol reales

    public static function all()
    {
        try {
            $db = Database::getConnection();

            // 🌟 CONEXIÓN RELACIONAL SEGÚN TU VOLCADO:
            // Cruzamos u.perfiles_id con p.id_perfil para extraer la columna 'perfil' textualmente
            $sql = "SELECT u.*, p.perfil 
                    FROM users u
                    INNER JOIN perfiles p ON u.perfil_id = p.id_perfil
                    ORDER BY u.id_user ASC";

            $stmt = $db->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error crítico en el modelo de usuarios al consultar el personal: " . $e->getMessage());
        }
    }

    //  * Busca un usuario específico por su ID

    public static function find($id)
    {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE id_user = :id LIMIT 1");
            $stmt->execute(['id' => $id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            return false;
        }
    }

    //  * Registra un nuevo empleado de forma limpia en tu base de datos real

    public static function save($data, array $overrides = [])
    {
        if ((int) ($data['perfil_id'] ?? 0) === 1) {
            return false;
        }

        $db = Database::getConnection();
        try {
            Auditoria::asegurarTransaccional($db, ['users', 'user_permission_overrides']);
            $db->beginTransaction();

            $sql = "INSERT INTO users (nombre, apellidos, email, username, password, perfil_id, activo) 
                    VALUES (:nombre, :apellidos, :email, :username, :password, :perfil_id, :activo)";

            $stmt = $db->prepare($sql);
            $stmt->execute($data);
            $userId = (int) $db->lastInsertId();
            self::replacePermissionOverrides($db, $userId, $overrides);
            if (Auditoria::activada()) {
                $posterior = self::find($userId);
                if (!$posterior) {
                    throw new RuntimeException('No se pudo consultar la cuenta creada para la auditoría.');
                }
                $posterior['permisos'] = self::permissionOverrides($userId);
                Auditoria::registrar($db, Auditoria::usuarioActual(), 'alta', 'usuarios', $userId, null, $posterior);
            }
            $db->commit();
            return true;
        } catch (PDOException | RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('No se pudo guardar la cuenta y sus permisos individuales (SQLSTATE ' . $e->getCode() . ').');
            return false;
        }
    }

    //  * Actualiza los datos de un usuario (la contraseña es opcional)

    public static function update($id, $data, $updatePassword = false, array $overrides = [])
    {
        $user = self::find($id);
        if (!$user || (int) $id === 1 || (int) ($user['perfil_id'] ?? 0) === 1 || (int) ($data['perfil_id'] ?? 0) === 1) {
            return false;
        }

        $db = Database::getConnection();
        try {
            Auditoria::asegurarTransaccional($db, ['users', 'user_permission_overrides']);
            $db->beginTransaction();
            $anterior = null;
            if (Auditoria::activada()) {
                $consulta = $db->prepare('SELECT * FROM users WHERE id_user = :id FOR UPDATE');
                $consulta->execute(['id' => $id]);
                $anterior = $consulta->fetch(PDO::FETCH_ASSOC);
                if (!$anterior || (int) $id === 1 || (int) $anterior['perfil_id'] === 1) {
                    throw new RuntimeException('La cuenta ya no se puede modificar.');
                }
                $anterior['permisos'] = self::permissionOverrides($id);
            }
            $sql = "UPDATE users SET 
                        nombre = :nombre, 
                        apellidos = :apellidos, 
                        email = :email, 
                        username = :username, 
                        perfil_id = :perfil_id, 
                        activo = :activo";

            if ($updatePassword) {
                $sql .= ", password = :password";
            }

            $sql .= " WHERE id_user = :id";

            $data['id'] = $id;
            $stmt = $db->prepare($sql);
            $stmt->execute($data);
            self::replacePermissionOverrides($db, (int) $id, $overrides);
            if (Auditoria::activada()) {
                $posterior = self::find($id);
                if (!$posterior) {
                    throw new RuntimeException('No se pudo consultar la cuenta modificada para la auditoría.');
                }
                $posterior['permisos'] = self::permissionOverrides($id);
                $accion = (int) $anterior['activo'] === 1 && (int) $posterior['activo'] === 0 ? 'baja' : 'modificacion';
                Auditoria::registrar($db, Auditoria::usuarioActual(), $accion, 'usuarios', (int) $id, $anterior, $posterior);
            }
            $db->commit();
            return true;
        } catch (PDOException | RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('No se pudo actualizar la cuenta y sus permisos individuales (SQLSTATE ' . $e->getCode() . ').');
            return false;
        }
    }

    public static function permissionOverrides($id)
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT permission_key, allowed FROM user_permission_overrides WHERE user_id = :id');
        $stmt->execute(['id' => $id]);
        $overrides = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $overrides[$row['permission_key']] = (int) $row['allowed'];
        }
        return $overrides;
    }

    private static function replacePermissionOverrides(PDO $db, int $userId, array $overrides): void
    {
        $delete = $db->prepare('DELETE FROM user_permission_overrides WHERE user_id = :id');
        $delete->execute(['id' => $userId]);
        $insert = $db->prepare('INSERT INTO user_permission_overrides (user_id, permission_key, allowed) VALUES (:id, :permission, :allowed)');
        foreach ($overrides as $permission => $allowed) {
            $insert->execute([
                'id' => $userId,
                'permission' => $permission,
                'allowed' => (int) $allowed,
            ]);
        }
    }
}
?>
