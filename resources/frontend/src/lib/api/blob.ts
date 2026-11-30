import { ApiError, getApiBaseUrl, getCsrfTokenFromCookie } from "./client";

export async function authorizedBlobFetch(path: string): Promise<Blob> {
  const headers = new Headers({ Accept: "application/octet-stream" });
  const csrf = getCsrfTokenFromCookie();
  if (csrf) headers.set("X-XSRF-TOKEN", csrf);

  const url = path.startsWith("http") ? path : `${getApiBaseUrl()}${path}`;
  const response = await fetch(url, { credentials: "include", headers });

  if (!response.ok) {
    const contentType = response.headers.get("content-type");
    if (contentType?.includes("application/json")) {
      const payload = await response.json();
      const message =
        payload && typeof payload === "object" && "message" in payload
          ? String((payload as { message: string }).message)
          : response.statusText;
      throw new ApiError(response.status, message);
    }
    throw new ApiError(response.status, response.statusText || "Download failed");
  }

  return response.blob();
}

export function triggerBrowserDownload(blob: Blob, filename: string) {
  const objectUrl = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = objectUrl;
  anchor.download = filename;
  anchor.click();
  URL.revokeObjectURL(objectUrl);
}