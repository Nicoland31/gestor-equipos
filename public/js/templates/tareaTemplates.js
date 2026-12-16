import { escapeHtml } from "../../utils/escapeHtml.js";

const CLASE_PRIORIDAD = {
    alta: "danger",
    media: "warning",
    baja: "success",
};

export const tableTareaTemplate = (tareas) => {
    if (!tareas || tareas.length === 0) {
        return `
            <tr>
                <td colspan="9" class="text-center py-4 text-muted">
                    <i class="fas fa-inbox fa-2x mb-2 d-block text-gray-300"></i>
                    No se encontraron tareas registradas
                </td>
            </tr>
        `;
    }

    return tareas
        .map((tarea, index) => {
            const clasePrioridad = CLASE_PRIORIDAD[tarea.prioridad] || "secondary";
            const vencimiento = tarea.expired_at
                ? String(tarea.expired_at).substring(0, 10)
                : "Sin fecha";

            const botonEditar =
                tarea.puede_editar || tarea.puede_estado
                    ? `<button
                            type="button"
                            class="btn btn-sm btn-outline-primary me-1 btn-editar-tarea"
                            data-id="${tarea.id_tarea}"
                            data-solo-estado="${tarea.puede_editar ? "false" : "true"}"
                            title="${tarea.puede_editar ? "Editar tarea" : "Cambiar estado"}"
                        >
                            <i class="fas fa-edit"></i>
                        </button>`
                    : "";

            const botonEliminar = tarea.puede_editar
                ? `<button
                        type="button"
                        class="btn btn-sm btn-outline-danger btn-eliminar-tarea"
                        data-id="${tarea.id_tarea}"
                        title="Eliminar tarea"
                    >
                        <i class="fas fa-trash"></i>
                    </button>`
                : "";

            return `
                <tr>
                    <td class="ps-4 fw-bold text-muted">${index + 1}</td>

                    <td class="fw-bold text-dark">${escapeHtml(tarea.titulo)}</td>

                    <td class="text-muted small">
                        ${
                            tarea.descripcion
                                ? escapeHtml(tarea.descripcion)
                                : '<em class="text-black-50">Sin descripción</em>'
                        }
                    </td>

                    <td>
                        ${
                            tarea.equipo
                                ? `<span class="badge text-bg-info">${escapeHtml(tarea.equipo)}</span>`
                                : '<span class="badge text-bg-light border text-muted">Personal</span>'
                        }
                    </td>

                    <td class="small">${tarea.asignado ? escapeHtml(tarea.asignado) : "-"}</td>

                    <td>
                        <span class="badge text-bg-${clasePrioridad}">
                            ${escapeHtml(tarea.prioridad || "media")}
                        </span>
                    </td>

                    <td><small class="text-muted">${escapeHtml(vencimiento)}</small></td>

                    <td>
                        <span
                            class="badge rounded-pill px-2 py-1"
                            style="background-color: ${escapeHtml(tarea.color || "#6c757d")}"
                        >
                            ${escapeHtml(tarea.tipoEstado || "Pendiente")}
                        </span>
                    </td>

                    <td class="text-center pe-4">
                        ${botonEditar}
                        ${botonEliminar}
                    </td>
                </tr>
            `;
        })
        .join("");
};