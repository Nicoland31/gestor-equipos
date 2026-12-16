import { tareaService } from "../../services/tareaService.js";
import { tableTareaTemplate } from "../../templates/tareas/tableTareaTemplate.js";
import { escapeHtml } from "../../utils/escapeHtml.js";

const tarjetaResumen = (nombre, cantidad, color) => `
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-4"
             style="border-color: ${escapeHtml(color)} !important;">
            <div class="card-body py-2">
                <div class="small text-muted">${escapeHtml(nombre)}</div>
                <div class="h4 mb-0 fw-bold">${cantidad}</div>
            </div>
        </div>
    </div>
`;

const renderResumen = (tareas) => {
    const contenedor = document.getElementById("resumenTareas");
    if (!contenedor) return;

    const porEstado = {};
    tareas.forEach((t) => {
        if (!porEstado[t.tipoEstado]) {
            porEstado[t.tipoEstado] = { color: t.color, cantidad: 0 };
        }
        porEstado[t.tipoEstado].cantidad++;
    });

    contenedor.innerHTML =
        tarjetaResumen("Total", tareas.length, "#4e73df") +
        Object.entries(porEstado)
            .map(([nombre, d]) => tarjetaResumen(nombre, d.cantidad, d.color))
            .join("");
};

export const getTareas = async (idEstado = 0) => {
    const tablaBody = document.getElementById("tablaTareasBody");

    if (!tablaBody) return;

    try {
        const response = await tareaService.getAll(idEstado);

        if (!response.ok) {
            throw new Error("No se pudieron obtener las tareas.");
        }

        const tareas = response.tareas || [];

        // El resumen siempre cuenta todas las tareas, no solo las filtradas
        if (Number(idEstado) === 0) {
            renderResumen(tareas);
        }

        tablaBody.innerHTML = tableTareaTemplate(tareas);
    } catch (error) {
        console.error("Error al obtener tareas:", error);

        tablaBody.innerHTML = `
            <tr>
                <td colspan="9" class="text-center py-4 text-danger">
                    Error al cargar las tareas.
                </td>
            </tr>
        `;
    }
};