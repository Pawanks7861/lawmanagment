const API_URL =
  process.env.NEXT_PUBLIC_API_URL?.replace(/\/$/, "") ??
  "http://localhost:8000";

export type StateTransitionErrorBody = {
  message?: string;
  code?: string;
  entity?: string;
  current?: string;
  target?: string;
  allowed_next?: string[];
};

export class ApiError extends Error {
  constructor(
    public status: number,
    message: string,
    public errors?: Record<string, string[]>,
    public transition?: StateTransitionErrorBody
  ) {
    super(message);
    this.name = "ApiError";
  }
}

export function getApiBaseUrl(): string {
  return API_URL;
}

export function getCsrfTokenFromCookie(): string | null {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
  if (!match) return null;
  return decodeURIComponent(match[1]);
}

export async function apiClient<T>(
  path: string,
  options: RequestInit = {}
): Promise<T> {
  const headers = new Headers(options.headers);
  if (!headers.has("Accept")) {
    headers.set("Accept", "application/json");
  }
  if (
    options.body &&
    !headers.has("Content-Type") &&
    !(options.body instanceof FormData)
  ) {
    headers.set("Content-Type", "application/json");
  }
  const csrf = getCsrfTokenFromCookie();
  if (csrf) {
    headers.set("X-XSRF-TOKEN", csrf);
  }

  const url = path.startsWith("http") ? path : `${API_URL}${path}`;

  const response = await fetch(url, {
    ...options,
    headers,
    credentials: "include",
  });

  if (response.status === 204) {
    return undefined as T;
  }

  const contentType = response.headers.get("content-type");
  const isJson = contentType?.includes("application/json");
  const payload = isJson ? await response.json() : await response.text();

  if (!response.ok) {
    const message =
      isJson && payload && typeof payload === "object" && "message" in payload
        ? String((payload as { message: string }).message)
        : response.statusText || "Request failed";
    const errors =
      isJson && payload && typeof payload === "object" && "errors" in payload
        ? (payload as { errors: Record<string, string[]> }).errors
        : undefined;
  const transition =
    response.status === 409 &&
    isJson &&
    payload &&
    typeof payload === "object" &&
    "code" in payload &&
    (payload as { code?: string }).code === "invalid_state_transition"
      ? (payload as StateTransitionErrorBody)
      : undefined;
    throw new ApiError(response.status, message, errors, transition);
  }

  return payload as T;
}