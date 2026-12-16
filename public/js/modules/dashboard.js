import { dashboardTemplate } from "../templates/dashboardTemplate.js";
import { authService } from "../services/authService.js";
import { RUTA_AVATAR } from "../config.js";
import { initCreateTarea } from "./tareas/createTarea.js";
import { getTareas } from "./tareas/getTareas.js";
import { initFilterTarea } from "./tareas/filterTareas.js";
import { initUpdateTarea } from "./tareas/updateTarea.js";
import { initDeleteTarea } from "./tareas/deleteTarea.js";
import { initEquipos } from "./equipos/equipos.js";

const ID_ROL_LIDER = 1;

export const renderDashboard = async (container) => {
    container.innerHTML = dashboardTemplate();

    let response;
    try {
        response = await authService.checkSession();
    } catch (error) {
        window.location.href = "/proyecto-tareas/login";
        return;
    }

    if (!response.success || !response.user) {
        window.location.href = "/proyecto-tareas/login";
        return;
    }

    try {
        const user = response.user;
        const esLider = Number(user.id_rol) === ID_ROL_LIDER;

        const userName = document.getElementById("dashboardUserName");
        const userRol = document.getElementById("dashboardUserRol");
        const userAvatar = document.getElementById("dashboardUserAvatar");
        const btnCerrarSesion = document.getElementById("btnCerrarSesion");
        const titulo = document.getElementById("dashboardTitulo");
        const subtitulo = document.getElementById("dashboardSubtitulo");

        if (userName) userName.textContent = user.nombre;

        // Dashboard distinto según el rol
        if (userRol) {
            userRol.textContent = esLider ? "Líder" : "Miembro";
            userRol.className = `badge me-2 ${esLider ? "text-bg-primary" : "text-bg-secondary"}`;
        }
        if (titulo) {
            titulo.textContent = esLider ? "Panel del Líder" : "Panel del Miembro";
        }
        if (subtitulo) {
            subtitulo.textContent = esLider
                ? "Gestioná tus equipos y asigná tareas a tus miembros"
                : "Tus tareas asignadas y personales";
        }

        if (userAvatar) {
            userAvatar.src = user.avatar
                ? RUTA_AVATAR + user.avatar
                : RUTA_AVATAR + "img_default.png";
        }

        if (btnCerrarSesion) {
            btnCerrarSesion.addEventListener("click", async () => {
                try {
                    const logoutResponse = await authService.logout();

                    if (logoutResponse.success) {
                        window.location.href = "/proyecto-tareas/login";
                    }
                } catch (error) {
                    console.error("Error al cerrar sesión:", error);
                }
            });
        }

        initCreateTarea(user);
        initUpdateTarea();
        initDeleteTarea();
        initFilterTarea();

        await initEquipos(user);
        await getTareas();
    } catch (error) {
        console.error("Error al cargar el dashboard:", error);
    }
};