<?php

class EquipoController extends BaseController
{
    private $equipoModel;
    private $authModel;

    public function __construct()
    {
        $this->equipoModel = $this->model('EquipoModel');
        $this->authModel   = $this->model('AuthModel');
    }

    /* GET /api/equipos: mis equipos, con sus miembros */
    public function index()
    {
        $this->requireLogin();

        $equipos = $this->equipoModel->listar_por_usuario($_SESSION['user_id']);
        foreach ($equipos as $equipo) {
            $equipo->miembros = $this->equipoModel->miembros($equipo->id);
        }

        $this->jsonResponse(['success' => true, 'equipos' => $equipos]);
    }

    /* POST /api/equipos: crear equipo (solo con permiso) */
    public function store()
    {
        $this->requierePermiso('gestionar_equipos');

        $data   = $this->getJsonBody();
        $nombre = trim($data['nombre'] ?? '');
        $desc   = trim($data['descripcion'] ?? '');

        if ($nombre === '') {
            $this->jsonResponse(['success' => false, 'message' => 'El nombre es obligatorio'], 400);
        }

        $id = $this->equipoModel->crear($nombre, $desc, $_SESSION['user_id']);

        $this->jsonResponse(['success' => true, 'message' => 'Equipo creado', 'id' => $id], 201);
    }

    /* POST /api/equipos/miembros: agregar un usuario por email a MI equipo */
    public function agregarMiembro()
    {
        $this->requierePermiso('gestionar_equipos');

        $data      = $this->getJsonBody();
        $id_equipo = (int) ($data['id_equipo'] ?? 0);
        $email     = trim($data['email'] ?? '');

        if ($id_equipo === 0 || $email === '') {
            $this->jsonResponse(['success' => false, 'message' => 'Faltan datos'], 400);
        }

        // Solo el líder de ESE equipo puede agregar gente
        if (!$this->equipoModel->es_lider_de($id_equipo, $_SESSION['user_id'])) {
            $this->jsonResponse(['success' => false, 'message' => 'No sos el líder de este equipo'], 403);
        }

        $usuario = $this->authModel->buscar_por_mail(['email' => $email]);
        if (!$usuario) {
            $this->jsonResponse(['success' => false, 'message' => 'No existe un usuario con ese email'], 404);
        }

        $this->equipoModel->agregar_miembro($id_equipo, $usuario->id);

        $this->jsonResponse(['success' => true, 'message' => 'Miembro agregado']);
    }
}