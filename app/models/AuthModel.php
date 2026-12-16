<?php

class AuthModel {
    protected $db;

    public function __construct()
    {
        $this->db = new Database;
    }

    /* Alta de usuario: la contraseña se guarda como HASH (bcrypt con salt automática). */
    public function crear_usuario($data)
    {
        $hash = password_hash(trim($data['pass']), PASSWORD_DEFAULT);

        $this->db->query("INSERT INTO usuario
                            (nombre, apellido, avatar, email, pass, pass_hash, created_at)
                          VALUES
                            (:nombre, :apellido, :avatar, :email, '', :pass_hash, CURRENT_TIMESTAMP)");
        $this->db->bind('nombre', $data['nombre']);
        $this->db->bind('apellido', $data['apellido']);
        $this->db->bind('avatar', $data['avatar']);
        $this->db->bind('email', $data['email']);
        $this->db->bind('pass_hash', $hash);

        return $this->db->execute() ? true : false;
    }

    /* Busca un usuario por email. Trae pass_hash (nuevo) y pass (viejo AES, solo para migrar). */
    public function buscar_por_mail($data)
    {
        $this->db->query("SELECT id, id_rol, nombre, email, avatar, pass_hash,
                                 aes_decrypt(pass, 'keyword') AS pass
                          FROM usuario
                          WHERE usuario.email = :email
                            AND deleted_at IS NULL");
        $this->db->bind('email', $data['email']);

        return $this->db->register();
    }

    /* Guarda el hash de un usuario viejo y borra su contraseña AES. */
    public function guardar_hash($id_usuario, $password)
    {
        $hash = password_hash(trim($password), PASSWORD_DEFAULT);

        $this->db->query("UPDATE usuario
                          SET pass_hash = :pass_hash, pass = ''
                          WHERE id = :id");
        $this->db->bind('pass_hash', $hash);
        $this->db->bind('id', $id_usuario);

        return $this->db->execute();
    }

    /* Cambio de contraseña (reset / update): también guarda hash. */
    public function change_pass($pass, $email)
    {
        $hash = password_hash(trim($pass), PASSWORD_DEFAULT);

        $this->db->query("UPDATE usuario
                          SET pass_hash = :pass_hash,
                              pass = '',
                              updated_at = CURRENT_TIMESTAMP
                          WHERE email = :mail");
        $this->db->bind('pass_hash', $hash);
        $this->db->bind('mail', $email);

        return $this->db->execute() ? true : false;
    }

    /* Devuelve la lista de códigos de permiso de un rol */
    public function permisos_por_rol($id_rol)
    {
        $this->db->query("SELECT p.codigo
                          FROM rol_permiso rp
                          INNER JOIN permiso p ON p.id = rp.id_permiso
                          WHERE rp.id_rol = :id_rol");
        $this->db->bind('id_rol', $id_rol);
        $filas = $this->db->registers();

        $codigos = [];
        foreach ($filas as $fila) {
            $codigos[] = $fila->codigo;
        }
        return $codigos;
    }
}
?>