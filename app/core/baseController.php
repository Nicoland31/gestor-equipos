<?php 

/**
 * BaseController
 * Clase base para controladores. Maneja carga de modelos, 
 * renderizado del layout SPA y respuestas JSON para la API.
 */
class BaseController {

    // Cargar modelo
    public function model($model) {
        require_once '../app/models/' . $model . '.php';
        return new $model();
    }

    // Cargar vista HTML (para la SPA solo se usa para renderizar layout.php)
    public function view($view, $data = []) {
        if (file_exists('../app/views/' . $view . '.php')) {
            require_once '../app/views/' . $view . '.php';
        } else {
            $this->jsonResponse(['error' => 'La vista requerida no existe'], 404);
        }
    }

    // Responder en formato JSON (uso exclusivo para endpoints API)
    public function jsonResponse($data, $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }  
    // Rol Líder (id_rol = 1 en la tabla rol)
    const ROL_LIDER = 1;

    // Guardia 1: corta con 401 si no hay sesión iniciada
    protected function requireLogin() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'No autenticado'
            ], 401);
        }
    }

    // Guardia 2: corta con 403 si el usuario no es Líder
    protected function soloLider() {
        $this->requireLogin();
        if (($_SESSION['user_rol'] ?? null) != self::ROL_LIDER) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Acceso denegado: se requiere rol Líder'
            ], 403);
        }
    }
    
    // ¿El usuario logueado tiene este permiso? (true / false)
    protected function tienePermiso($codigo) {
        return in_array($codigo, $_SESSION['user_permisos'] ?? [], true);
    }

    // Guardia 3: corta con 403 si falta el permiso indicado
    protected function requierePermiso($codigo) {
        $this->requireLogin();
        if (!$this->tienePermiso($codigo)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Acceso denegado: falta el permiso ' . $codigo
            ], 403);
        }
    }

    // Helper para capturar y decodificar payloads JSON enviados por fetch()
    public function getJsonBody() {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
}