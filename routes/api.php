<?php
/**
 * Router REST minimo.
 * Acepta estas tres formas para evitar 404 en entornos locales:
 *  - /mednet/api/login                 si .htaccess esta activo
 *  - /mednet/api/index.php/login       usando PATH_INFO
 *  - /mednet/api/index.php?path=login  fallback usado por el frontend
 */
function current_api_route(): string
{
    if (!empty($_GET['path'])) {
        return trim((string) $_GET['path'], '/');
    }

    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

    if ($scriptName && str_starts_with($uri, $scriptName)) {
        return trim(substr($uri, strlen($scriptName)), '/');
    }

    $scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if ($scriptDir && str_starts_with($uri, $scriptDir)) {
        return trim(substr($uri, strlen($scriptDir)), '/');
    }

    return trim($uri, '/');
}

function api_not_found(string $route): void
{
    http_response_code(404);
    echo json_encode([
        'error' => 'Ruta API no encontrada',
        'ruta_detectada' => $route,
        'nota' => 'Si /api/login da 404, usa /api/index.php?path=login o habilita AllowOverride para .htaccess.'
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$route = current_api_route();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($route === '' || $route === 'health') {
    echo json_encode(['status' => 'ok', 'app' => APP_NAME], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

switch ($route) {
    case 'login':
        if ($method === 'POST') {
            (new AuthController())->login();
        }
        break;

    case 'usuarios':
        if ($method === 'GET') {
            (new UserController())->index();
        }
        if ($method === 'POST') {
            (new UserController())->store();
        }
        break;

    case 'asignaturas':
        if ($method === 'GET') {
            (new SubjectController())->index();
        }
        if ($method === 'POST') {
            (new SubjectController())->store();
        }
        break;

    case 'casos':
        if ($method === 'GET') {
            (new ClinicalCaseController())->index();
        }
        if ($method === 'POST') {
            (new ClinicalCaseController())->store();
        }
        break;

    case 'respuestas':
        if ($method === 'POST') {
            (new ResponseController())->store();
        }
        break;

    case 'resultados':
        if ($method === 'GET') {
            (new ResponseController())->results();
        }
        break;
}

api_not_found($route);
