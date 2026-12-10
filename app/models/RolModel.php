<?php

class RolModel
{
    protected $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function listar()
    {
        $this->db->query("SELECT id, nombre, descripcion FROM rol ORDER BY id");
        return $this->db->registers();
    }

    public function crear($nombre, $descripcion)
    {
        $this->db->query("INSERT INTO rol (nombre, descripcion) VALUES (:nombre, :descripcion)");
        $this->db->bind('nombre', $nombre);
        $this->db->bind('descripcion', $descripcion);
        return $this->db->execute();
    }
}