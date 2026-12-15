<?php

class TareaModel
{
    protected $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    /** Estados posibles de las tareas. */
    public function buscar_estados()
    {
        $this->db->query("SELECT * FROM estado");
        return $this->db->registers();
    }

    /**
     * Tareas visibles para el usuario logueado:
     *  - sus tareas personales (sin equipo)
     *  - las tareas que le asignaron
     *  - todas las tareas de los equipos que lidera
     * Si $id_estado > 0, filtra por estado.
     */
    public function buscarTareas($id_estado = 0)
    {
        $sql = "SELECT
                    tarea.id AS id_tarea,
                    tarea.titulo,
                    tarea.descripcion,
                    tarea.created_at,
                    tarea.expired_at,
                    tarea.prioridad,
                    tarea.id_equipo,
                    tarea.id_asignado,
                    tarea.fk_id_usuario,
                    equipo.nombre AS equipo,
                    equipo.id_lider,
                    CONCAT(asignado.nombre, ' ', asignado.apellido) AS asignado,
                    estado.tipoEstado,
                    estado.color
                FROM tarea
                INNER JOIN estado ON estado.id_estado = tarea.fk_id_estado
                LEFT JOIN equipo ON equipo.id = tarea.id_equipo
                LEFT JOIN usuario asignado ON asignado.id = tarea.id_asignado
                WHERE tarea.deleted_at IS NULL
                  AND (
                        (tarea.id_equipo IS NULL AND tarea.fk_id_usuario = :uid1)
                     OR tarea.id_asignado = :uid2
                     OR equipo.id_lider = :uid3
                  )";

        if ($id_estado > 0) {
            $sql .= " AND estado.id_estado = :id_estado";
        }

        $sql .= " ORDER BY tarea.created_at DESC";

        $this->db->query($sql);
        $this->db->bind('uid1', $_SESSION['user_id']);
        $this->db->bind('uid2', $_SESSION['user_id']);
        $this->db->bind('uid3', $_SESSION['user_id']);

        if ($id_estado > 0) {
            $this->db->bind('id_estado', $id_estado);
        }

        return $this->db->registers();
    }

    /** Crea una tarea (personal o de equipo). */
    public function altaTarea($data)
    {
        $this->db->query(
            "INSERT INTO tarea
                (titulo, descripcion, expired_at, fk_id_estado, fk_id_usuario,
                 id_equipo, id_asignado, prioridad, created_at)
             VALUES
                (:titulo, :descripcion, :expired_at, :id_estado, :id_usuario,
                 :id_equipo, :id_asignado, :prioridad, CURRENT_TIMESTAMP)"
        );

        $this->db->bind('titulo', $data['titulo']);
        $this->db->bind('descripcion', $data['descripcion']);
        $this->db->bind('expired_at', $data['expired_at']);
        $this->db->bind('id_estado', $data['id_estado']);
        $this->db->bind('id_usuario', $data['id_usuario']);
        $this->db->bind('id_equipo', $data['id_equipo']);
        $this->db->bind('id_asignado', $data['id_asignado']);
        $this->db->bind('prioridad', $data['prioridad']);

        return $this->db->execute();
    }

    /** Último ID insertado. */
    public function ultimoId()
    {
        return $this->db->lastId();
    }

    /** Eliminación lógica. */
    public function eliminarTarea($id_tarea)
    {
        $this->db->query(
            "UPDATE tarea SET deleted_at = CURRENT_TIMESTAMP WHERE tarea.id = :id"
        );
        $this->db->bind('id', $id_tarea);
        return $this->db->execute();
    }

    /** Una tarea por ID (con estado). */
    public function tareaById($id_tarea)
    {
        $this->db->query(
            "SELECT tarea.*, estado.tipoEstado, estado.color
             FROM tarea
             INNER JOIN estado ON estado.id_estado = tarea.fk_id_estado
             WHERE tarea.id = :id AND tarea.deleted_at IS NULL"
        );
        $this->db->bind('id', $id_tarea);
        return $this->db->register();
    }

    /** Datos mínimos de la tarea + líder de su equipo, para decidir permisos. */
    public function tareaConEquipo($id_tarea)
    {
        $this->db->query(
            "SELECT tarea.id, tarea.fk_id_usuario, tarea.id_equipo,
                    tarea.id_asignado, equipo.id_lider
             FROM tarea
             LEFT JOIN equipo ON equipo.id = tarea.id_equipo
             WHERE tarea.id = :id AND tarea.deleted_at IS NULL"
        );
        $this->db->bind('id', $id_tarea);
        return $this->db->register();
    }

    /** Actualización completa (líder o dueño de tarea personal). */
    public function updateTarea($data)
    {
        $this->db->query(
            "UPDATE tarea
             SET titulo = :titulo,
                 descripcion = :descripcion,
                 expired_at = :expired_at,
                 fk_id_estado = :id_estado,
                 prioridad = :prioridad,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = :id_tarea"
        );
        $this->db->bind('titulo', $data['titulo']);
        $this->db->bind('descripcion', $data['descripcion']);
        $this->db->bind('expired_at', $data['expired_at']);
        $this->db->bind('id_estado', $data['id_estado']);
        $this->db->bind('prioridad', $data['prioridad']);
        $this->db->bind('id_tarea', $data['id_tarea']);
        return $this->db->execute();
    }

    /** Solo cambia el estado (lo que puede hacer un Miembro). */
    public function updateEstado($id_tarea, $id_estado)
    {
        $this->db->query(
            "UPDATE tarea
             SET fk_id_estado = :id_estado, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id_tarea"
        );
        $this->db->bind('id_estado', $id_estado);
        $this->db->bind('id_tarea', $id_tarea);
        return $this->db->execute();
    }

    /** Marca como expiradas las tareas vencidas. */
    public function expirarTareas()
    {
        $this->db->query(
            "UPDATE tarea SET fk_id_estado = 4
             WHERE expired_at < CURDATE() AND deleted_at IS NULL"
        );
        return $this->db->execute();
    }
}