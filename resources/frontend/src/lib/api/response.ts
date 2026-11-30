import { ApiError } from "./client";

export function isNotFound(error: unknown): boolean {
  return error instanceof ApiError && error.status === 404;
}

export function unwrapData<T>(payload: T | { data: T }): T {
  if (payload && typeof payload === "object" && "data" in payload) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}