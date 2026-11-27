import { ApiError } from "./client";

type TransitionPayload = {
  message?: string;
  allowed_next?: string[];
};

export function toastTransitionError(error: unknown): string {
  if (!(error instanceof ApiError)) {
    return error instanceof Error ? error.message : "Request failed";
  }

  const body = error.transition as TransitionPayload | undefined;
  const base = error.message;
  if (error.status === 409 && body?.allowed_next?.length) {
    const next = body.allowed_next.map((s) => s.replace(/_/g, " ")).join(", ");
    return `${base} Allowed: ${next}.`;
  }
  return base;
}