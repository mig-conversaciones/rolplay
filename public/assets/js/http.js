export class RequestError extends Error {
  constructor(message, status) {
    super(message);
    this.status = status;
  }
}

const token = () => document.querySelector('meta[name="csrf-token"]').content;

/** Envía datos y devuelve JSON. `data` puede ser un objeto de campos o, con `json`, un cuerpo JSON. */
export async function post(url, data = {}, { json = false } = {}) {
  let response;
  try {
    response = await fetch(url, {
      method: 'POST',
      headers: { Accept: 'application/json', 'X-CSRF-Token': token(), ...(json ? { 'Content-Type': 'application/json' } : {}) },
      body: json ? JSON.stringify(data) : new URLSearchParams(Object.entries(data).filter(([, value]) => value !== null && value !== undefined)),
    });
  } catch {
    throw new RequestError('No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo.', 0);
  }
  const payload = await response.json().catch(() => null);
  if (!response.ok || payload === null) {
    throw new RequestError(payload?.message ?? 'No pudimos completar la acción. Inténtalo de nuevo.', response.status);
  }
  return payload;
}
