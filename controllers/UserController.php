<?php
class UserController extends BaseController
{
    public function index(): void
    {
        $this->json(['data' => (new User($this->db))->all()]);
    }

    public function store(): void
    {
        $data = $this->input();
        $this->requireFields($data, ['nombre', 'email', 'password']);
        $user = (new User($this->db))->create($data);
        $this->json(['message' => 'Usuario creado', 'data' => $user], 201);
    }
}
