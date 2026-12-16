// Convierte caracteres peligrosos en texto inofensivo (evita XSS).
// Una sola función reutilizada por todas las plantillas (DRY).
export const escapeHtml = (valor) =>
  String(valor ?? "").replace(/[&<>"']/g, (c) => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;",
  }[c]));