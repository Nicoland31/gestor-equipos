<?php

class EquipoModel
{
    protected $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    /* Equipos de los que el usuario es miembro */
    public function listar_por_usuario($id_usuario)
    {
        $this->db->query("SELECT e.id, e.nombre, e.descripcion, e.id_lider
                          FROM equipo e
                          INNER JOIN usuario_equipo ue ON ue.id_equipo = e.id
                          WHERE ue.id_usuario = :id_usuario
                          ORDER BY e.nombre");
        $this->db->bind('id_usuario', $id_usuario);
        return $this->db->registers();
    }

    /* Miembros de un equipo */
    public function miembros($id_equipo)
    {
        $this->db->query("SELECT u.id, u.nombre, u.apellido, u.email
                          FROM usuario u
                          INNER JOIN usuario_equipo ue ON ue.id_usuario = u.id
                          WHERE ue.id_equipo = :id_equipo
                            AND u.deleted_at IS NULL
                          ORDER BY u.nombre");
        $this->db->bind('id_equipo', $id_equipo);
        return $this->db->registers();
    }

    /* Crea el equipo y agrega al líder como primer miembro. Devuelve el id nuevo */
    public function crear($nombre, $descripcion, $id_lider)
    {
        $this->db->query("INSERT INTO equipo (nombre, descripcion, id_lider)
                          VALUES (:nombre, :descripcion, :id_lider)");
        $this->db->bind('nombre', $nombre);
        $this->db->bind('descripcion', $descripcion);
        $this->db->bind('id_lider', $id_lider);
        $this->db->execute();
        $id_equipo = $this->db->lastId();

        $this->agregar_miembro($id_equipo, $id_lider);
        return $id_equipo;
    }

    /* Agrega un usuario a un equipo (si ya estaba, no hace nada) */
    public function agregar_miembro($id_equipo, $id_usuario)
    {
        $this->db->query("INSERT IGNORE INTO usuario_equipo (id_usuario, id_equipo)
                          VALUES (:id_usuario, :id_equipo)");
        $this->db->bind('id_usuario', $id_usuario);
        $this->db->bind('id_equipo', $id_equipo);
        return $this->db->execute();
    }

     /* ¿Este usuario es el líder de este equipo? */
    public function es_lider_de($id_equipo, $id_usuario)
    {
        $this->db->query("SELECT id FROM equipo
                          WHERE id = :id_equipo AND id_lider = :id_usuario");
        $this->db->bind('id_equipo', $id_equipo);
        $this->db->bind('id_usuario', $id_usuario);
        return (bool) $this->db->register();
    }

    /* ¿Este usuario pertenece a este equipo? */
    public function es_miembro($id_equipo, $id_usuario)
    {
        $this->db->query("SELECT id_usuario FROM usuario_equipo
                          WHERE id_equipo = :id_equipo AND id_usuario = :id_usuario");
        $this->db->bind('id_equipo', $id_equipo);
        $this->db->bind('id_usuario', $id_usuario);
        return (bool) $this->db->register();
    }
}