import { apiClient, getApiBaseUrl } from "./client";
import type { AuthMeResponse, LoginCredentials } from "@/types/auth";

export async function fetchCsrfCookie(): Promise<void> {
  await fetch(`${getApiBaseUrl()}/sanctum/csrf-cookie`, {
    credentials: "include",
  });
}

export interface LoginResponse {
  message: string;
  two_factor_required?: boolean;
  two_factor_enrollment_required?: boolean;
}

export async function login(credentials: LoginCredentials): Promise<LoginResponse> {
  await fetchCsrfCookie();
  return apiClient<LoginResponse>("/api/v1/auth/login", {
    method: "POST",
    body: JSON.stringify(credentials),
  });
}

export async function logout(): Promise<void> {
  await apiClient("/api/v1/auth/logout", { method: "POST" });
}

export async function fetchMe(): Promise<AuthMeResponse> {
  return apiClient<AuthMeResponse>("/api/v1/auth/me");
}