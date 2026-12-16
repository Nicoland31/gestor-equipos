import { httpClient } from "../utils/httpClient.js";

export const equipoService = {
  async getAll() {
    return await httpClient("/api/equipos");
  },

  async create(data) {
    return await httpClient("/api/equipos", {
      method: "POST",
      body: JSON.stringify(data),
    });
  },

  async addMember(data) {
    return await httpClient("/api/equipos/miembros", {
      method: "POST",
      body: JSON.stringify(data),
    });
  },
};