<?php
class SubjectController extends BaseController
{
    public function index(): void
    {
        $this->json(['data' => (new Subject($this->db))->all()]);
    }

    public function store(): void
    {
        $data = $this->input();
        $this->requireFields($data, ['nombre']);
        $subject = (new Subject($this->db))->create($data);
        $this->json(['message' => 'Asignatura creada', 'data' => $subject], 201);
    }
}
