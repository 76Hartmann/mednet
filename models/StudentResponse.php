<?php
class StudentResponse
{
    public function __construct(private mysqli $db) {}

    public function store(array $data): array
    {
        $idEstudiante = (int) $data['id_estudiante'];
        $respuestas = $data['respuestas'] ?? [];
        if (!is_array($respuestas) || count($respuestas) === 0) {
            throw new InvalidArgumentException('Debes enviar al menos una respuesta.');
        }

        $this->db->begin_transaction();
        try {
            $idsPreguntas = [];
            foreach ($respuestas as $respuesta) {
                $idPregunta = (int) ($respuesta['id_pregunta'] ?? 0);
                if ($idPregunta <= 0) {
                    throw new InvalidArgumentException('Cada respuesta debe incluir id_pregunta.');
                }

                $texto = $respuesta['respuesta_texto'] ?? null;
                $idOpcion = isset($respuesta['id_opcion']) && $respuesta['id_opcion'] !== '' ? (int) $respuesta['id_opcion'] : 0;

                $stmt = $this->db->prepare(
                    'INSERT INTO respuestas_caso (id_pregunta, id_estudiante, respuesta_texto, id_opcion)
                     VALUES (?, ?, ?, NULLIF(?, 0))'
                );
                $stmt->bind_param('iisi', $idPregunta, $idEstudiante, $texto, $idOpcion);
                $stmt->execute();
                $idsPreguntas[] = $idPregunta;
            }

            $idCaso = $this->caseIdFromQuestion($idsPreguntas[0]);
            $this->saveAutoGrade($idCaso, $idEstudiante);
            $this->updateProgress($idCaso, $idEstudiante);

            $this->db->commit();
            return [
                'id_caso' => $idCaso,
                'id_estudiante' => $idEstudiante,
                'respuestas_guardadas' => count($respuestas),
                'resultado' => $this->resultForStudent($idCaso, $idEstudiante)
            ];
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function resultForStudent(int $idCaso, int $idEstudiante): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pregunta, enunciado, tipo, orden
             FROM preguntas_caso
             WHERE id_caso = ?
             ORDER BY orden ASC, id_pregunta ASC'
        );
        $stmt->bind_param('i', $idCaso);
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $total = count($questions);
        $respondidas = 0;
        $totalOpcion = 0;
        $correctas = 0;
        $detalle = [];

        foreach ($questions as $question) {
            $latest = $this->latestAnswer((int) $question['id_pregunta'], $idEstudiante);
            if ($latest) {
                $respondidas++;
            }
            if ($question['tipo'] === 'opcion_multiple') {
                $totalOpcion++;
                if ($latest && (int) ($latest['es_correcta'] ?? 0) === 1) {
                    $correctas++;
                }
            }

            $detalle[] = [
                'id_pregunta' => (int) $question['id_pregunta'],
                'enunciado' => $question['enunciado'],
                'tipo' => $question['tipo'],
                'respondida' => (bool) $latest,
                'respuesta_texto' => $latest['respuesta_texto'] ?? null,
                'id_opcion' => isset($latest['id_opcion']) ? (int) $latest['id_opcion'] : null,
                'opcion_texto' => $latest['opcion_texto'] ?? null,
                'es_correcta' => isset($latest['es_correcta']) ? (bool) $latest['es_correcta'] : null
            ];
        }

        $porcentaje = $totalOpcion > 0 ? round(($correctas / $totalOpcion) * 100, 2) : null;
        $nota = $totalOpcion > 0 ? round(($correctas / $totalOpcion) * 5, 2) : null;

        return [
            'id_caso' => $idCaso,
            'id_estudiante' => $idEstudiante,
            'total_preguntas' => $total,
            'preguntas_respondidas' => $respondidas,
            'preguntas_opcion_multiple' => $totalOpcion,
            'correctas_opcion_multiple' => $correctas,
            'porcentaje_correctas' => $porcentaje,
            'nota_sobre_5' => $nota,
            'detalle' => $detalle
        ];
    }

    public function resultsForCase(int $idCaso): array
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT u.id_usuario, u.nombre, u.email, MAX(rc.fecha_respuesta) AS ultima_respuesta
             FROM respuestas_caso rc
             INNER JOIN preguntas_caso pc ON pc.id_pregunta = rc.id_pregunta
             INNER JOIN usuarios u ON u.id_usuario = rc.id_estudiante
             WHERE pc.id_caso = ?
             GROUP BY u.id_usuario, u.nombre, u.email
             ORDER BY ultima_respuesta DESC'
        );
        $stmt->bind_param('i', $idCaso);
        $stmt->execute();
        $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($students as &$student) {
            $student['resultado'] = $this->resultForStudent($idCaso, (int) $student['id_usuario']);
        }
        return $students;
    }

    private function latestAnswer(int $idPregunta, int $idEstudiante): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT rc.id_respuesta, rc.id_pregunta, rc.id_estudiante, rc.respuesta_texto,
                    rc.id_opcion, rc.fecha_respuesta, op.texto AS opcion_texto, op.es_correcta
             FROM respuestas_caso rc
             LEFT JOIN opciones_pregunta op ON op.id_opcion = rc.id_opcion
             WHERE rc.id_pregunta = ? AND rc.id_estudiante = ?
             ORDER BY rc.id_respuesta DESC
             LIMIT 1'
        );
        $stmt->bind_param('ii', $idPregunta, $idEstudiante);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ?: null;
    }

    private function caseIdFromQuestion(int $idPregunta): int
    {
        $stmt = $this->db->prepare('SELECT id_caso FROM preguntas_caso WHERE id_pregunta = ? LIMIT 1');
        $stmt->bind_param('i', $idPregunta);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) {
            throw new RuntimeException('Pregunta no encontrada.');
        }
        return (int) $row['id_caso'];
    }

    private function saveAutoGrade(int $idCaso, int $idEstudiante): void
    {
        $result = $this->resultForStudent($idCaso, $idEstudiante);
        if ($result['nota_sobre_5'] === null) {
            return;
        }

        $feedback = 'Calificacion automatica solo sobre preguntas de opcion multiple.';
        $nota = (float) $result['nota_sobre_5'];
        $stmt = $this->db->prepare(
            'INSERT INTO calificaciones (id_estudiante, id_actividad, id_caso, nota, retroalimentacion)
             VALUES (?, NULL, ?, ?, ?)'
        );
        $stmt->bind_param('iids', $idEstudiante, $idCaso, $nota, $feedback);
        $stmt->execute();
    }

    private function updateProgress(int $idCaso, int $idEstudiante): void
    {
        $stmt = $this->db->prepare(
            'SELECT c.id_asignatura
             FROM casos_clinicos cc
             INNER JOIN contenidos c ON c.id_contenido = cc.id_contenido
             WHERE cc.id_caso = ?'
        );
        $stmt->bind_param('i', $idCaso);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) {
            return;
        }
        $idAsignatura = (int) $row['id_asignatura'];

        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT cc.id_caso) AS total
             FROM casos_clinicos cc
             INNER JOIN contenidos c ON c.id_contenido = cc.id_contenido
             WHERE c.id_asignatura = ? AND c.estado = "publicado"'
        );
        $stmt->bind_param('i', $idAsignatura);
        $stmt->execute();
        $total = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
        if ($total <= 0) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT COUNT(DISTINCT pc.id_caso) AS respondidos
             FROM respuestas_caso rc
             INNER JOIN preguntas_caso pc ON pc.id_pregunta = rc.id_pregunta
             INNER JOIN casos_clinicos cc ON cc.id_caso = pc.id_caso
             INNER JOIN contenidos c ON c.id_contenido = cc.id_contenido
             WHERE rc.id_estudiante = ? AND c.id_asignatura = ?'
        );
        $stmt->bind_param('ii', $idEstudiante, $idAsignatura);
        $stmt->execute();
        $respondidos = (int) ($stmt->get_result()->fetch_assoc()['respondidos'] ?? 0);
        $porcentaje = round(($respondidos / $total) * 100, 2);

        $stmt = $this->db->prepare(
            'SELECT id FROM progreso_estudiante WHERE id_estudiante = ? AND id_asignatura = ? LIMIT 1'
        );
        $stmt->bind_param('ii', $idEstudiante, $idAsignatura);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();

        if ($existing) {
            $id = (int) $existing['id'];
            $stmt = $this->db->prepare(
                'UPDATE progreso_estudiante SET porcentaje_avance = ?, ultima_actividad = NOW() WHERE id = ?'
            );
            $stmt->bind_param('di', $porcentaje, $id);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare(
                'INSERT INTO progreso_estudiante (id_estudiante, id_asignatura, porcentaje_avance, ultima_actividad)
                 VALUES (?, ?, ?, NOW())'
            );
            $stmt->bind_param('iid', $idEstudiante, $idAsignatura, $porcentaje);
            $stmt->execute();
        }
    }
}
