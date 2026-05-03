<?php
/**
 * Funciones comunes para controladores REST.
 */
abstract class BaseController
{
    protected mysqli $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    protected function input(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return $_POST ?: [];
        }

        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->json(['error' => 'JSON invalido', 'detalle' => json_last_error_msg()], 400);
        }

        return is_array($data) ? $data : [];
    }

    protected function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function requireFields(array $data, array $fields): void
    {
        $missing = [];
        foreach ($fields as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                $missing[] = $field;
            }
        }

        if ($missing) {
            $this->json(['error' => 'Campos requeridos faltantes', 'campos' => $missing], 422);
        }
    }
}
