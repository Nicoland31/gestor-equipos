export const createTareaTemplate = () => {
  return `
        <div class="modal fade" id="modalNuevaTarea" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-plus-circle me-2"></i>
                            Nueva Tarea
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Cerrar"
                        ></button>
                    </div>

                    <form id="formNuevaTarea">

                        <div class="modal-body">

                            <div class="mb-3">
                                <label for="tituloTarea" class="form-label fw-semibold">
                                    Título
                                </label>
                                <input
                                    type="text"
                                    class="form-control"
                                    id="tituloTarea"
                                    name="titulo"
                                    placeholder="Ingrese el título de la tarea"
                                    required
                                    maxlength="150"
                                >
                            </div>

                            <div class="mb-3">
                                <label for="descripcionTarea" class="form-label fw-semibold">
                                    Descripción
                                </label>
                                <textarea
                                    class="form-control"
                                    id="descripcionTarea"
                                    name="descripcion"
                                    rows="3"
                                    placeholder="Ingrese una descripción"
                                ></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="fechaVencimientoTarea" class="form-label fw-semibold">
                                        Vencimiento
                                    </label>
                                    <input
                                        type="date"
                                        class="form-control"
                                        id="fechaVencimientoTarea"
                                        name="expired_at"
                                        required
                                    >
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="prioridadTarea" class="form-label fw-semibold">
                                        Prioridad
                                    </label>
                                    <select class="form-select" id="prioridadTarea" name="prioridad">
                                        <option value="baja">Baja</option>
                                        <option value="media" selected>Media</option>
                                        <option value="alta">Alta</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="estadoTarea" class="form-label fw-semibold">
                                    Estado
                                </label>
                                <select
                                    class="form-select"
                                    id="estadoTarea"
                                    name="id_estado"
                                    required
                                >
                                    <option value="">Seleccione un estado</option>
                                </select>
                            </div>

                            <!-- Solo visible para quien tiene permiso de asignar tareas -->
                            <div id="bloqueEquipo" class="d-none">
                                <div class="mb-3">
                                    <label for="equipoTarea" class="form-label fw-semibold">
                                        Equipo
                                    </label>
                                    <select class="form-select" id="equipoTarea" name="id_equipo">
                                        <option value="">Tarea personal (sin equipo)</option>
                                    </select>
                                </div>

                                <div id="bloqueAsignado" class="mb-3 d-none">
                                    <label for="asignadoTarea" class="form-label fw-semibold">
                                        Asignar a
                                    </label>
                                    <select class="form-select" id="asignadoTarea" name="id_asignado"></select>
                                </div>
                            </div>

                        </div>

                        <div class="modal-footer">
                            <button
                                type="button"
                                class="btn btn-secondary"
                                data-bs-dismiss="modal"
                            >
                                Cancelar
                            </button>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle me-1"></i>
                                Crear tarea
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    `;
};