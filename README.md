# Gestor de Equipos y Tareas

Evolución del gestor de tareas personal (PHP + MVC) hacia un sistema de gestión
de equipos con usuarios, roles, permisos y autorización del lado del servidor.

Trabajo Práctico Integrador - Aplicaciones Web (UNLZ).

## Tecnologías
- PHP 8 con arquitectura MVC y API REST (respuestas JSON)
- MySQL / MariaDB con PDO y consultas preparadas
- JavaScript modular (ES Modules), Bootstrap 5, SweetAlert2 y Toastr
- XAMPP (Apache + PHP + MySQL), Git y GitHub

## Instalación
1. Instalar XAMPP y encender Apache y MySQL.
2. Copiar el proyecto en `C:\xampp\htdocs\proyecto-tareas`
   (el nombre de la carpeta está configurado en `.htaccess` y en el router).
3. En phpMyAdmin crear la base `db_tareas` e importar `database/db_tareas.sql`.
4. Copiar `.env.template` a `.env` y completar los datos (correo, etc.).
5. Abrir http://localhost/proyecto-tareas/

## Roles y permisos
| Rol | Permisos |
|---|---|
| Líder | gestionar_roles, gestionar_equipos, asignar_tareas, ver_tareas_equipo, ver_mis_tareas, actualizar_estado_tarea |
| Miembro | ver_mis_tareas, actualizar_estado_tarea |

Los usuarios nuevos se registran como Miembro. Un Líder crea equipos, agrega
miembros por email y asigna tareas. Un Miembro ve sus tareas y cambia su estado.

## Estructura (MVC)
- `app/models`: acceso a datos (SQL con consultas preparadas).
- `app/controllers`: reglas de negocio y autorización.
- `app/core`: base de controladores, router y conexión a la base.
- `public/js`: vistas dinámicas (templates, módulos y servicios).

## Endpoints principales
| Método | Ruta | Descripción | Requiere |
|---|---|---|---|
| POST | /api/auth/login | Iniciar sesión | - |
| GET | /api/equipos | Mis equipos con miembros | Sesión |
| POST | /api/equipos | Crear equipo | gestionar_equipos |
| POST | /api/equipos/miembros | Agregar miembro | gestionar_equipos y ser líder del equipo |
| GET | /api/tareas | Tareas visibles para mí | Sesión |
| POST | /api/tareas | Crear tarea (personal o de equipo) | asignar_tareas para tareas de equipo |
| PATCH | /api/tareas/{id} | Editar (Líder) o cambiar estado (asignado) | Según la tarea |
| DELETE | /api/tareas/{id} | Eliminar (borrado lógico) | Líder del equipo o dueño |

## Seguridad
- Contraseñas con `password_hash` (bcrypt). Los usuarios antiguos se migran
  automáticamente en su primer inicio de sesión.
- Consultas preparadas (PDO) en todos los modelos.
- Autorización validada en el servidor (respuestas 401 y 403), nunca solo en el navegador.
- Escape de HTML en las plantillas para evitar XSS.

## DRY
- Guardias reutilizables en `BaseController`: `requireLogin`, `soloLider`,
  `tienePermiso` y `requierePermiso`.
- `permisosSobre()` en `TareaController` decide los permisos de una tarea y se
  reutiliza en listar, ver, editar y eliminar.
- `escapeHtml()` y `httpClient` compartidos por todos los módulos JS.

## Flujo de Git
Ramas `main` (estable), `develop` (integración) y `feature/*` (cada funcionalidad).

## Pendiente
- Recordatorio por email al Líder al iniciar sesión.
- Pantalla para administrar roles y permisos (hoy se gestionan por base de datos y API).
