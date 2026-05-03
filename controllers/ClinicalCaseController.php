<?php
class ClinicalCaseController extends BaseController
{
    public function index(): void
    {
        $id = isset($_GET['id']) && $_GET['id'] !== '' ? (int) $_GET['id'] : null;
        $cases = (new ClinicalCase($this->db))->all($id);

        if ($id !== null) {
            if (!$cases) {
                $this->json(['error' => 'Caso no encontrado'], 404);
            }
            $this->json(['data' => $cases[0]]);
        }

        $this->json(['data' => $cases]);
    }

    public function store(): void
    {
        $data = $this->input();
        $this->requireFields($data, ['titulo', 'id_asignatura', 'contexto_paciente', 'preguntas']);
        $case = (new ClinicalCase($this->db))->create($data);
        $this->json(['message' => 'Caso clinico creado', 'data' => $case], 201);
    }
}
