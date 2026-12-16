import { API_BASE_URL } from "../config.js";

export const httpClient = async (endpoint, options = {}) => {
  const defaultHeaders = {
    "X-Requested-With": "XMLHttpRequest",
    "Content-Type": "application/json",
  };

  const url = `${API_BASE_URL}${endpoint}`;

  const config = {
    ...options,
    headers: {
      ...defaultHeaders,
      ...options.headers,
    },
  };

  try {
    const response = await fetch(url, config);
    const rawText = await response.text();

    let json = null;
    try {
      json = JSON.parse(rawText);
    } catch (e) {
      json = null;
    }

    if (!response.ok) {
      const mensaje = json && (json.mensaje || json.message);
      throw new Error(mensaje || `Error ${response.status}: ${response.statusText}`);
    }

    if (json === null) {
      throw new Error("El servidor no devolvió un JSON válido");
    }

    return json;
  } catch (error) {
    console.error("HTTP Client Error:", error);
    throw error;
  }
};