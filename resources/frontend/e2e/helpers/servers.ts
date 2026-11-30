import { API_BASE, WEB_BASE } from "./users";

export type ServerStatus = { web: boolean; api: boolean };

export async function checkServers(): Promise<ServerStatus> {
  const [web, api] = await Promise.all([
    fetch(`${WEB_BASE}/login`, { method: "GET" })
      .then((r) => r.ok)
      .catch(() => false),
    fetch(`${API_BASE}/api/v1/health`)
      .then((r) => r.ok)
      .catch(() => false),
  ]);
  return { web, api };
}

export function skipIfServersDown(status: ServerStatus): string | null {
  if (!status.web || !status.api) {
    return `Servers unavailable (web=${status.web}, api=${status.api}). Start backend on :8000 and frontend on :3000.`;
  }
  return null;
}