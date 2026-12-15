<?php

class TareaController extends BaseController
{
    private $tareaModel;
    private $estadoModel;
    private $equipoModel;

    public function __construct()
    {
        $this->tareaModel  = $this->model('TareaModel');
        $this->estadoModel = $this->model('EstadoModel');
        $this->equipoModel = $this->model('EquipoModel');
    }

    /**
     * Qué puede hacer el usuario logueado sobre una tarea.
     * Es la ÚNICA función que decide (DRY): la usan index, show, update y destroy.
     */
    private function permisosSobre($tarea)
    {
        $uid = $_SESSION['user_id'];

        $esPersonal = empty($tarea->id_equipo) && $tarea->fk_id_usuario == $uid;
        $esLider    = !empty($tarea->id_lider) && $tarea->id_lider == $uid;
        $esAsignado = !empty($tarea->id_asignado) && $tarea->id_asignado == $uid;

        return [
            'ver'    => $esPersonal || $esLider || $esAsignado,
            'editar' => $esPersonal || $esLider,
            'estado' => $esPersonal || $esLider
                        || ($esAsignado && $this->tienePermiso('actualizar_estado_tarea')),
        ];
    }

    /** Valida y normaliza la prioridad recibida. */
    private function prioridadValida($valor)
    {
        return in_array($valor, ['baja', 'media', 'alta'], true) ? $valor : 'media';
    }

    /** GET /api/tareas y /api/tareas/estado/{id}: tareas visibles para mí. */
    public function index($id_estado = 0)
    {
        $this->requireLogin();

        $tareas = $this->tareaModel->buscarTareas($id_estado);

        foreach ($tareas as $t) {
            $p = $this->permisosSobre($t);
            $t->puede_editar = $p['editar'];
            $t->puede_estado = $p['estado'];
        }

        $this->jsonResponse(['ok' => true, 'tareas' => $tareas]);
    }

    /** GET /api/estados */
    public function estados()
    {
        $estados = $this->estadoModel->buscar_estados();
        $this->jsonResponse(['ok' => true, 'estados' => $estados]);
    }

    /** GET /api/tareas/{id}: detalle (solo si puedo verla). */
    public function show($id_tarea = null)
    {
        $this->requireLogin();

        if (!$id_tarea) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'ID de tarea no proporcionado.'], 400);
        }

        $base = $this->tareaModel->tareaConEquipo($id_tarea);
        if (!$base) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'La tarea no existe.'], 404);
        }
        if (!$this->permisosSobre($base)['ver']) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'No tenés acceso a esta tarea.'], 403);
        }

        $tarea = $this->tareaModel->tareaById($id_tarea);
        $this->jsonResponse(['ok' => true, 'tarea' => $tarea]);
    }

    /** POST /api/tareas: crea una tarea personal o de equipo. */
    public function store()
    {
        $this->requireLogin();
        $datos = $this->getJsonBody();

        $id_equipo   = !empty($datos['id_equipo']) ? (int) $datos['id_equipo'] : null;
        $id_asignado = !empty($datos['id_asignado']) ? (int) $datos['id_asignado'] : null;

        if ($id_equipo !== null) {
            // Tarea de equipo: solo con permiso Y siendo líder de ese equipo
            $this->requierePermiso('asignar_tareas');

            if (!$this->equipoModel->es_lider_de($id_equipo, $_SESSION['user_id'])) {
                $this->jsonResponse(['ok' => false, 'mensaje' => 'No sos el líder de este equipo.'], 403);
            }
            if ($id_asignado === null) {
                $id_asignado = (int) $_SESSION['user_id'];
            }
            if (!$this->equipoModel->es_miembro($id_equipo, $id_asignado)) {
                $this->jsonResponse(['ok' => false, 'mensaje' => 'El usuario asignado no pertenece al equipo.'], 400);
            }
        } else {
            // Tarea personal: no se asigna a nadie
            $id_asignado = null;
        }

        $data = [
            'titulo'      => trim($datos['titulo'] ?? ''),
            'descripcion' => trim($datos['descripcion'] ?? ''),
            'expired_at'  => $datos['expired_at'] ?? null,
            'id_estado'   => $datos['id_estado'] ?? 1,
            'id_usuario'  => $_SESSION['user_id'],
            'id_equipo'   => $id_equipo,
            'id_asignado' => $id_asignado,
            'prioridad'   => $this->prioridadValida($datos['prioridad'] ?? 'media'),
        ];

        if (empty($data['titulo'])) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'El título es obligatorio.'], 400);
        }

        if ($this->tareaModel->altaTarea($data)) {
            $this->jsonResponse([
                'ok' => true,
                'mensaje' => 'Tarea creada exitosamente.',
                'id_tarea' => $this->tareaModel->ultimoId()
            ], 201);
        }

        $this->jsonResponse(['ok' => false, 'mensaje' => 'No se pudo crear la tarea.'], 500);
    }

    /** PATCH /api/tareas/{id}: el líder edita todo; el asignado solo el estado. */
    public function update($id_tarea = null)
    {
        $this->requireLogin();

        if (!$id_tarea) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'ID de tarea no válido.'], 400);
        }

        $base = $this->tareaModel->tareaConEquipo($id_tarea);
        if (!$base) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'La tarea no existe.'], 404);
        }

        $p     = $this->permisosSobre($base);
        $datos = $this->getJsonBody();

        if ($p['editar']) {
            $data = [
                'titulo'      => trim($datos['titulo'] ?? ''),
                'descripcion' => trim($datos['descripcion'] ?? ''),
                'expired_at'  => $datos['expired_at'] ?? null,
                'id_estado'   => $datos['id_estado'] ?? 1,
                'prioridad'   => $this->prioridadValida($datos['prioridad'] ?? 'media'),
                'id_tarea'    => $id_tarea,
            ];
            if (empty($data['titulo'])) {
                $this->jsonResponse(['ok' => false, 'mensaje' => 'El título es obligatorio.'], 400);
            }
            $ok = $this->tareaModel->updateTarea($data);
        } elseif ($p['estado']) {
            // Miembro asignado: solo puede cambiar el estado
            $ok = $this->tareaModel->updateEstado($id_tarea, $datos['id_estado'] ?? 1);
        } else {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'No tenés permiso para modificar esta tarea.'], 403);
        }

        $this->jsonResponse([
            'ok' => (bool) $ok,
            'mensaje' => $ok ? 'Tarea actualizada correctamente.' : 'Sin cambios realizados.'
        ]);
    }

    /** DELETE /api/tareas/{id}: solo líder del equipo o dueño de tarea personal. */
    public function destroy($id_tarea = null)
    {
        $this->requireLogin();

        if (!$id_tarea) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'ID de tarea no provisto.'], 400);
        }

        $base = $this->tareaModel->tareaConEquipo($id_tarea);
        if (!$base) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'La tarea no existe.'], 404);
        }
        if (!$this->permisosSobre($base)['editar']) {
            $this->jsonResponse(['ok' => false, 'mensaje' => 'No tenés permiso para eliminar esta tarea.'], 403);
        }

        $eliminado = $this->tareaModel->eliminarTarea($id_tarea);

        $this->jsonResponse([
            'ok' => (bool) $eliminado,
            'mensaje' => $eliminado
                ? 'Tarea eliminada exitosamente.'
                : 'Error al intentar eliminar la tarea.'
        ]);
    }
}