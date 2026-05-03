<?php
class ClinicalCase
{
    public function __construct(private mysqli $db) {}

    public function all(?int $idCaso = null): array
    {
        $params = [];
        $types = '';
        $where = '';
        if ($idCaso !== null) {
            $where = 'WHERE cc.id_caso = ?';
            $params[] = $idCaso;
            $types .= 'i';
        }

        $sql = "SELECT cc.id_caso, cc.id_contenido, cc.contexto_paciente, cc.diagnostico_referencia,
                       c.titulo, c.descripcion, c.estado, c.fecha_publicacion,
                       c.id_asignatura, a.nombre AS asignatura,
                       c.id_docente, u.nombre AS docente
                FROM casos_clinicos cc
                INNER JOIN contenidos c ON c.id_contenido = cc.id_contenido
                LEFT JOIN asignaturas a ON a.id_asignatura = c.id_asignatura
                LEFT JOIN usuarios u ON u.id_usuario = c.id_docente
                $where
                ORDER BY cc.id_caso DESC";

        $stmt = $this->db->prepare($sql);
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($cases as &$case) {
            $case['preguntas'] = $this->questionsForCase((int) $case['id_caso']);
        }
        return $cases;
    }

    public function create(array $data): array
    {
        $idTipo = $this->getCaseContentTypeId();
        $descripcion = $data['descripcion'] ?? null;
        $diagnostico = $data['diagnostico_referencia'] ?? null;
        $estado = $data['estado'] ?? 'publicado';
        $idDocente = isset($data['id_docente']) && $data['id_docente'] !== '' ? (int) $data['id_docente'] : 0;
        $preguntas = $data['preguntas'] ?? [];

        if (!is_array($preguntas) || count($preguntas) === 0) {
            throw new InvalidArgumentException('El caso clinico debe tener al menos una pregunta.');
        }

        $this->db->begin_transaction();
        try {
            // 1) Crear contenido academico de tipo CASO_CLINICO.
            $stmt = $this->db->prepare(
                'INSERT INTO contenidos (titulo, descripcion, id_tipo, id_asignatura, id_docente, estado)
                 VALUES (?, ?, ?, ?, NULLIF(?, 0), ?)'
            );
            $idAsignatura = (int) $data['id_asignatura'];
            $stmt->bind_param('ssiiis', $data['titulo'], $descripcion, $idTipo, $idAsignatura, $idDocente, $estado);
            $stmt->execute();
            $idContenido = (int) $this->db->insert_id;

            // 2) Crear caso clinico asociado al contenido.
            $stmt = $this->db->prepare(
                'INSERT INTO casos_clinicos (id_contenido, contexto_paciente, diagnostico_referencia)
                 VALUES (?, ?, ?)'
            );
            $stmt->bind_param('iss', $idContenido, $data['contexto_paciente'], $diagnostico);
            $stmt->execute();
            $idCaso = (int) $this->db->insert_id;

            // 3) Crear preguntas y opciones dentro de la misma transaccion.
            $orden = 1;
            foreach ($preguntas as $pregunta) {
                $this->createQuestion($idCaso, $pregunta, $orden);
                $orden++;
            }

            $this->db->commit();
            return ['id_caso' => $idCaso, 'id_contenido' => $idContenido, 'titulo' => $data['titulo']];
        } catch (Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    private function createQuestion(int $idCaso, array $pregunta, int $ordenFallback): void
    {
        $enunciado = trim((string) ($pregunta['enunciado'] ?? ''));
        if ($enunciado === '') {
            throw new InvalidArgumentException('Cada pregunta debe tener enunciado.');
        }

        $tipo = $pregunta['tipo'] ?? 'abierta';
        if (!in_array($tipo, ['abierta', 'opcion_multiple'], true)) {
            throw new InvalidArgumentException('Tipo de pregunta no valido.');
        }
        $orden = isset($pregunta['orden']) ? (int) $pregunta['orden'] : $ordenFallback;

        $stmt = $this->db->prepare(
            'INSERT INTO preguntas_caso (id_caso, enunciado, tipo, orden) VALUES (?, ?, ?, ?)'
        );
        $stmt->bind_param('issi', $idCaso, $enunciado, $tipo, $orden);
        $stmt->execute();
        $idPregunta = (int) $this->db->insert_id;

        if ($tipo === 'opcion_multiple') {
            $opciones = $pregunta['opciones'] ?? [];
            if (!is_array($opciones) || count($opciones) < 2) {
                throw new InvalidArgumentException('Las preguntas de opcion multiple requieren al menos dos opciones.');
            }

            foreach ($opciones as $opcion) {
                $texto = trim((string) ($opcion['texto'] ?? ''));
                if ($texto === '') {
                    throw new InvalidArgumentException('Cada opcion debe tener texto.');
                }
                $esCorrecta = !empty($opcion['es_correcta']) ? 1 : 0;
                $stmt = $this->db->prepare(
                    'INSERT INTO opciones_pregunta (id_pregunta, texto, es_correcta) VALUES (?, ?, ?)'
                );
                $stmt->bind_param('isi', $idPregunta, $texto, $esCorrecta);
                $stmt->execute();
            }
        }
    }

    private function questionsForCase(int $idCaso): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pregunta, id_caso, enunciado, tipo, orden
             FROM preguntas_caso
             WHERE id_caso = ?
             ORDER BY orden ASC, id_pregunta ASC'
        );
        $stmt->bind_param('i', $idCaso);
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($questions as &$question) {
            $question['opciones'] = [];
            if ($question['tipo'] === 'opcion_multiple') {
                $stmt = $this->db->prepare(
                    'SELECT id_opcion, id_pregunta, texto, es_correcta
                     FROM opciones_pregunta
                     WHERE id_pregunta = ?
                     ORDER BY id_opcion ASC'
                );
                $idPregunta = (int) $question['id_pregunta'];
                $stmt->bind_param('i', $idPregunta);
                $stmt->execute();
                $question['opciones'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            }
        }

        return $questions;
    }

    private function getCaseContentTypeId(): int
    {
        $stmt = $this->db->prepare("SELECT id_tipo FROM tipos_contenido WHERE nombre = 'CASO_CLINICO' LIMIT 1");
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row) {
            throw new RuntimeException('No existe el tipo de contenido CASO_CLINICO. Ejecuta database/schema.sql.');
        }
        return (int) $row['id_tipo'];
    }
}
