<?php
class AuthController extends BaseController
{
    public function login(): void
    {
        $data = $this->input();
        $this->requireFields($data, ['email', 'password']);

        $model = new User($this->db);
        $user = $model->findByEmail(trim((string) $data['email']));

        if (!$user || !password_verify((string) $data['password'], $user['password'])) {
            $this->json(['error' => 'Credenciales invalidas'], 401);
        }
        if ($user['estado'] !== 'activo') {
            $this->json(['error' => 'Usuario inactivo'], 403);
        }

        $roles = $user['roles'] ? explode(',', $user['roles']) : [];
        $payload = [
            'id_usuario' => (int) $user['id_usuario'],
            'nombre' => $user['nombre'],
            'email' => $user['email'],
            'roles' => $roles
        ];

        $_SESSION['usuario'] = $payload;
        $this->json(['message' => 'Login correcto', 'user' => $payload]);
    }
}
