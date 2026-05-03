<?php
class User
{
    public function __construct(private mysqli $db) {}

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_usuario, u.nombre, u.email, u.password, u.estado,
                    GROUP_CONCAT(r.nombre ORDER BY r.nombre) AS roles
             FROM usuarios u
             LEFT JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
             LEFT JOIN roles r ON r.id_rol = ur.id_rol
             WHERE u.email = ?
             GROUP BY u.id_usuario, u.nombre, u.email, u.password, u.estado"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        return $result ?: null;
    }

    public function all(): array
    {
        $sql = "SELECT u.id_usuario, u.nombre, u.email, u.estado, u.fecha_creacion,
                       COALESCE(GROUP_CONCAT(r.nombre ORDER BY r.nombre SEPARATOR ','), '') AS roles
                FROM usuarios u
                LEFT JOIN usuario_rol ur ON ur.id_usuario = u.id_usuario
                LEFT JOIN roles r ON r.id_rol = ur.id_rol
                GROUP BY u.id_usuario, u.nombre, u.email, u.estado, u.fecha_creacion
                ORDER BY u.fecha_creacion DESC";

        $rows = $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) {
            $row['roles'] = $row['roles'] ? explode(',', $row['roles']) : [];
        }
        return $rows;
    }

    public function create(array $data): array
    {
        $roles = $this->normalizeRoles($data['roles'] ?? ($data['rol'] ?? 'ESTUDIANTE'));
        $passwordHash = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        $estado = $data['estado'] ?? 'activo';

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO usuarios (nombre, email, password, estado) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('ssss', $data['nombre'], $data['email'], $passwordHash, $estado);
            $stmt->execute();
            $idUsuario = (int) $this->db->insert_id;

            foreach ($roles as $rol) {
                $this->attachRole($idUsuario, $rol);
            }

            $this->db->commit();
            return ['id_usuario' => $idUsuario, 'nombre' => $data['nombre'], 'email' => $data['email'], 'roles' => $roles];
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function attachRole(int $idUsuario, string $rol): void
    {
        $stmt = $this->db->prepare(
            "INSERT IGNORE INTO usuario_rol (id_usuario, id_rol)
             SELECT ?, id_rol FROM roles WHERE nombre = ?"
        );
        $stmt->bind_param('is', $idUsuario, $rol);
        $stmt->execute();
    }

    private function normalizeRoles(mixed $roles): array
    {
        if (is_string($roles)) {
            $roles = [$roles];
        }
        if (!is_array($roles) || count($roles) === 0) {
            $roles = ['ESTUDIANTE'];
        }

        $allowed = ['ADMIN', 'DOCENTE', 'ESTUDIANTE'];
        $clean = [];
        foreach ($roles as $rol) {
            $rol = strtoupper(trim((string) $rol));
            if (in_array($rol, $allowed, true)) {
                $clean[] = $rol;
            }
        }

        return array_values(array_unique($clean ?: ['ESTUDIANTE']));
    }
}
