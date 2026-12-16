import { tareaService } from "../../services/tareaService.js";
import { equipoService } from "../../services/equipoService.js";
import { getTareas } from "./getTareas.js";
import { createTareaTemplate } from "../../templates/tareas/createTareaTemplate.js";
import { escapeHtml } from "../../utils/escapeHtml.js";

/* Muestra el selector de equipo y de asignado (solo equipos que lidera el usuario) */
const prepararBloqueEquipo = async (user) => {
    const bloque = document.getElementById("bloqueEquipo");
    const selectEquipo = document.getElementById("equipoTarea");
    const bloqueAsignado = document.getElementById("bloqueAsignado");
    const selectAsignado = document.getElementById("asignadoTarea");

    if (!bloque || !selectEquipo || !bloqueAsignado || !selectAsignado) return;

    const response = await equipoService.getAll();
    const misEquipos = (response.equipos || []).filter(
        (eq) => Number(eq.id_lider) === Number(user.id),
    );

    if (misEquipos.length === 0) return;

    selectEquipo.innerHTML =
        `<option value="">Tarea personal (sin equipo)</option>` +
        misEquipos
            .map((eq) => `<option value="${eq.id}">${escapeHtml(eq.nombre)}</option>`)
            .join("");

    bloque.classList.remove("d-none");

    selectEquipo.addEventListener("change", () => {
        const equipo = misEquipos.find((eq) => String(eq.id) === selectEquipo.value);

        if (!equipo) {
            selectAsignado.innerHTML = "";
            bloqueAsignado.classList.add("d-none");
            return;
        }

        selectAsignado.innerHTML = (equipo.miembros || [])
            .map(
                (m) =>
                    `<option value="${m.id}">${escapeHtml(m.nombre)} ${escapeHtml(m.apellido)}</option>`,
            )
            .join("");
        bloqueAsignado.classList.remove("d-none");
    });
};

export const initCreateTarea = (user) => {
    const btnNueva = document.getElementById("btnNuevaTarea");

    if (!btnNueva) return;

    const puedeAsignar = (user.permisos || []).includes("asignar_tareas");

    btnNueva.addEventListener("click", async () => {
        const components = document.getElementById("dashboardComponents");

        if (!components) return;

        components.innerHTML = createTareaTemplate();

        const modalEl = document.getElementById("modalNuevaTarea");
        const formTarea = document.getElementById("formNuevaTarea");
        const selectEstado = document.getElementById("estadoTarea");

        if (!modalEl || !formTarea || !selectEstado) return;

        try {
            const response = await tareaService.getEstados();

            if (response.ok && response.estados) {
                selectEstado.innerHTML = `
                    <option value="">Seleccione un estado</option>
                    ${response.estados
                        .map(
                            (estado) => `
                                <option value="${estado.id_estado}" style="color: ${estado.color};">
                                    ${estado.tipoEstado}
                                </option>`,
                        )
                        .join("")}
                `;
            }

            if (puedeAsignar) {
                await prepararBloqueEquipo(user);
            }

            const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
            modalInstance.show();

            formTarea.addEventListener("submit", async (e) => {
                e.preventDefault();

                const data = Object.fromEntries(new FormData(formTarea).entries());

                try {
                    const resp = await tareaService.create(data);

                    toastr.success(resp.mensaje || "Tarea creada");
                    modalInstance.hide();
                    formTarea.reset();

                    const selectFiltro = document.getElementById("selectFiltroEstado");
                    await getTareas(selectFiltro ? Number(selectFiltro.value) : 0);
                } catch (error) {
                    toastr.error(error.message || "No se pudo crear la tarea");
                }
            });
        } catch (error) {
            console.error("Error al abrir el formulario:", error);
        }
    });
};