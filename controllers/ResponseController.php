<?php
class ResponseController extends BaseController
{
    public function store(): void
    {
        $data = $this->input();
        $this->requireFields($data, ['id_estudiante', 'respuestas']);
        $result = (new StudentResponse($this->db))->store($data);
        $this->json(['message' => 'Respuestas guardadas', 'data' => $result], 201);
    }

    public function results(): void
    {
        $idCaso = isset($_GET['id_caso']) ? (int) $_GET['id_caso'] : 0;
        if ($idCaso <= 0) {
            $this->json(['error' => 'Parametro requerido: id_caso'], 422);
        }

        $model = new StudentResponse($this->db);
        if (!empty($_GET['id_estudiante'])) {
            $this->json(['data' => $model->resultForStudent($idCaso, (int) $_GET['id_estudiante'])]);
        }

        $this->json(['data' => $model->resultsForCase($idCaso)]);
    }
}
