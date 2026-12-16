import { escapeHtml } from "../../utils/escapeHtml.js";

const badgePrioridad = (prioridad) => {
    const colores = { alta: "danger", media: "warning", baja: "success" };
    const clase = colores[prioridad] || "secondary";
    const texto = prioridad || "media";
    return `<span class="badge text-bg-${clase}">${escapeHtml(texto)}</span>`;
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
            const puedeEditar = !!tarea.puede_editar;
            const puedeEstado = !!tarea.puede_estado;

            // Botón editar: el Líder edita todo; el Miembro asignado solo cambia el estado
            const botonEditar =
                puedeEditar || puedeEstado
                    ? `
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary me-1 btn-editar-tarea"
                            data-id="${tarea.id_tarea}"
                            data-solo-estado="${puedeEditar ? "0" : "1"}"
                            title="${puedeEditar ? "Editar tarea" : "Cambiar estado"}"
                        >
                            <i class="fas fa-edit"></i>
                        </button>`
                    : "";

            // Botón eliminar: solo si puede editar (Líder del equipo o dueño de tarea personal)
            const botonEliminar = puedeEditar
                ? `
                        <button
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
                                ? `<span class="badge text-bg-light border">${escapeHtml(tarea.equipo)}</span>`
                                : '<small class="text-muted">Personal</small>'
                        }
                    </td>

                    <td>
                        <small class="text-muted">
                            ${tarea.asignado ? escapeHtml(tarea.asignado) : "-"}
                        </small>
                    </td>

                    <td>${badgePrioridad(tarea.prioridad)}</td>

                    <td>
                        <small class="text-muted">
                            ${escapeHtml(tarea.expired_at || "Sin fecha")}
                        </small>
                    </td>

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