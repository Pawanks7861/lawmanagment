import { apiClient } from "./client";
import { fetchCsrfCookie } from "./auth";

export interface TwoFactorSetupResponse {
  message: string;
  otpauth_url: string;
  qr_code_svg: string;
  secret: string;
}

export interface TwoFactorStatusResponse {
  enabled: boolean;
  confirmed_at: string | null;
  has_pending_setup: boolean;
}

export interface RecoveryCodesResponse {
  message: string;
  recovery_codes: string[];
}

export async function fetchTwoFactorStatus(): Promise<TwoFactorStatusResponse> {
  return apiClient<TwoFactorStatusResponse>("/api/v1/auth/two-factor/status");
}

export async function startTwoFactorSetup(): Promise<TwoFactorSetupResponse> {
  return apiClient<TwoFactorSetupResponse>("/api/v1/auth/two-factor/setup", {
    method: "POST",
  });
}

export async function confirmTwoFactorSetup(
  code: string
): Promise<RecoveryCodesResponse> {
  return apiClient<RecoveryCodesResponse>("/api/v1/auth/two-factor/confirm", {
    method: "POST",
    body: JSON.stringify({ code }),
  });
}

export async function disableTwoFactor(payload: {
  password?: string;
  code?: string;
}): Promise<{ message: string }> {
  return apiClient("/api/v1/auth/two-factor", {
    method: "DELETE",
    body: JSON.stringify(payload),
  });
}

export async function regenerateRecoveryCodes(
  password: string
): Promise<RecoveryCodesResponse> {
  return apiClient<RecoveryCodesResponse>(
    "/api/v1/auth/two-factor/recovery-codes",
    {
      method: "POST",
      body: JSON.stringify({ password }),
    }
  );
}

export async function challengeTwoFactor(payload: {
  code?: string;
  recovery_code?: string;
}): Promise<{ message: string }> {
  await fetchCsrfCookie();
  return apiClient("/api/v1/auth/two-factor/challenge", {
    method: "POST",
    body: JSON.stringify(payload),
  });
}

export interface ChamberSecuritySettings {
  require_two_factor: boolean;
}

export async function fetchChamberSecuritySettings(): Promise<{
  data: ChamberSecuritySettings;
}> {
  return apiClient("/api/v1/settings/security");
}

export async function updateChamberSecuritySettings(
  require_two_factor: boolean
): Promise<{ message: string; data: ChamberSecuritySettings }> {
  return apiClient("/api/v1/settings/security", {
    method: "PATCH",
    body: JSON.stringify({ require_two_factor }),
  });
}