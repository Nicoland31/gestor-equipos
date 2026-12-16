import { equipoService } from "../../services/equipoService.js";
import { escapeHtml } from "../../utils/escapeHtml.js";

const tienePermiso = (user, codigo) =>
  (user.permisos || []).includes(codigo);

/* Dibuja la lista de equipos del usuario con sus miembros */
export const cargarEquipos = async (user) => {
  const lista = document.getElementById("listaEquipos");
  if (!lista) return;

  try {
    const response = await equipoService.getAll();
    const equipos = response.equipos || [];

    if (equipos.length === 0) {
      lista.innerHTML = `<p class="text-muted mb-0">Todavía no pertenecés a ningún equipo.</p>`;
      return;
    }

    lista.innerHTML = equipos
      .map((eq) => {
        const esLiderDeEste = Number(eq.id_lider) === Number(user.id);

        const miembros = (eq.miembros || [])
          .map(
            (m) => `
              <span class="badge text-bg-light border me-1 mb-1">
                ${escapeHtml(m.nombre)} ${escapeHtml(m.apellido)}
                <small class="text-muted">(${escapeHtml(m.email)})</small>
              </span>`,
          )
          .join("");

        const botonAgregar =
          esLiderDeEste && tienePermiso(user, "gestionar_equipos")
            ? `<button type="button"
                       class="btn btn-outline-secondary btn-sm btn-agregar-miembro"
                       data-id="${eq.id}"
                       data-nombre="${escapeHtml(eq.nombre)}">
                   <i class="bi bi-person-plus me-1"></i>Agregar miembro
               </button>`
            : "";

        return `
          <div class="border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-start">
              <div>
                <h3 class="h6 fw-bold mb-1">
                  ${escapeHtml(eq.nombre)}
                  ${esLiderDeEste ? '<span class="badge text-bg-primary ms-1">Líder</span>' : ""}
                </h3>
                <p class="small text-muted mb-2">${escapeHtml(eq.descripcion || "Sin descripción")}</p>
              </div>
              ${botonAgregar}
            </div>
            <div>${miembros}</div>
          </div>`;
      })
      .join("");
  } catch (error) {
    console.error("Error al cargar equipos:", error);
    lista.innerHTML = `<p class="text-danger mb-0">No se pudieron cargar los equipos.</p>`;
  }
};

const crearEquipo = async (user) => {
  const result = await Swal.fire({
    title: "Nuevo equipo",
    html: `
      <input id="swalNombre" class="swal2-input" placeholder="Nombre del equipo" maxlength="100">
      <input id="swalDescripcion" class="swal2-input" placeholder="Descripción (opcional)" maxlength="255">`,
    showCancelButton: true,
    confirmButtonText: "Crear",
    cancelButtonText: "Cancelar",
    focusConfirm: false,
    preConfirm: () => {
      const nombre = document.getElementById("swalNombre").value.trim();
      if (!nombre) {
        Swal.showValidationMessage("El nombre es obligatorio");
        return false;
      }
      return {
        nombre,
        descripcion: document.getElementById("swalDescripcion").value.trim(),
      };
    },
  });

  if (!result.isConfirmed) return;

  try {
    const response = await equipoService.create(result.value);
    toastr.success(response.message || "Equipo creado");
    await cargarEquipos(user);
  } catch (error) {
    toastr.error(error.message || "No se pudo crear el equipo");
  }
};

const agregarMiembro = async (user, idEquipo, nombreEquipo) => {
  const result = await Swal.fire({
    title: `Agregar miembro a ${escapeHtml(nombreEquipo)}`,
    input: "email",
    inputLabel: "Email de un usuario ya registrado",
    inputPlaceholder: "usuario@correo.com",
    showCancelButton: true,
    confirmButtonText: "Agregar",
    cancelButtonText: "Cancelar",
  });

  if (!result.isConfirmed || !result.value) return;

  try {
    const response = await equipoService.addMember({
      id_equipo: Number(idEquipo),
      email: result.value.trim(),
    });
    toastr.success(response.message || "Miembro agregado");
    await cargarEquipos(user);
  } catch (error) {
    toastr.error(error.message || "No se pudo agregar al miembro");
  }
};

export const initEquipos = async (user) => {
  const btnNuevo = document.getElementById("btnNuevoEquipo");
  const lista = document.getElementById("listaEquipos");

  // El botón solo aparece si el usuario tiene el permiso
  if (btnNuevo && tienePermiso(user, "gestionar_equipos")) {
    btnNuevo.classList.remove("d-none");
    btnNuevo.addEventListener("click", () => crearEquipo(user));
  }

  if (lista) {
    lista.addEventListener("click", (e) => {
      const btn = e.target.closest(".btn-agregar-miembro");
      if (!btn) return;
      agregarMiembro(user, btn.dataset.id, btn.dataset.nombre);
    });
  }

  await cargarEquipos(user);
};