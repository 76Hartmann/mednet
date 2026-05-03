<?php
class Subject
{
    public function __construct(private mysqli $db) {}

    public function all(): array
    {
        $sql = "SELECT a.id_asignatura, a.nombre, a.descripcion, a.estado,
                       COALESCE(GROUP_CONCAT(DISTINCT CASE WHEN au.rol_en_asignatura = 'DOCENTE' THEN u.nombre END SEPARATOR ', '), '') AS docentes,
                       COUNT(DISTINCT CASE WHEN au.rol_en_asignatura = 'ESTUDIANTE' THEN u.id_usuario END) AS total_estudiantes
                FROM asignaturas a
                LEFT JOIN asignatura_usuario au ON au.id_asignatura = a.id_asignatura
                LEFT JOIN usuarios u ON u.id_usuario = au.id_usuario
                GROUP BY a.id_asignatura, a.nombre, a.descripcion, a.estado
                ORDER BY a.id_asignatura DESC";

        return $this->db->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function create(array $data): array
    {
        $estado = $data['estado'] ?? 'activa';
        $descripcion = $data['descripcion'] ?? null;

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO asignaturas (nombre, descripcion, estado) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('sss', $data['nombre'], $descripcion, $estado);
            $stmt->execute();
            $idAsignatura = (int) $this->db->insert_id;

            if (!empty($data['id_docente'])) {
                $this->assignUser((int) $data['id_docente'], $idAsignatura, 'DOCENTE');
            }
            if (!empty($data['id_estudiante'])) {
                $this->assignUser((int) $data['id_estudiante'], $idAsignatura, 'ESTUDIANTE');
            }
            if (!empty($data['estudiantes']) && is_array($data['estudiantes'])) {
                foreach ($data['estudiantes'] as $idEstudiante) {
                    $this->assignUser((int) $idEstudiante, $idAsignatura, 'ESTUDIANTE');
                }
            }

            $this->db->commit();
            return ['id_asignatura' => $idAsignatura, 'nombre' => $data['nombre'], 'estado' => $estado];
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function assignUser(int $idUsuario, int $idAsignatura, string $rol): void
    {
        $rol = strtoupper($rol) === 'DOCENTE' ? 'DOCENTE' : 'ESTUDIANTE';
        $stmt = $this->db->prepare(
            "INSERT INTO asignatura_usuario (id_usuario, id_asignatura, rol_en_asignatura)
             SELECT ?, ?, ? FROM DUAL
             WHERE NOT EXISTS (
                 SELECT 1 FROM asignatura_usuario
                 WHERE id_usuario = ? AND id_asignatura = ? AND rol_en_asignatura = ?
             )"
        );
        $stmt->bind_param('iisiis', $idUsuario, $idAsignatura, $rol, $idUsuario, $idAsignatura, $rol);
        $stmt->execute();
    }
}
