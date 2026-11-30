import type { APIRequestContext, Page } from "@playwright/test";
import { request as playwrightRequest } from "@playwright/test";
import { API_BASE, DEMO_OWNER } from "./users";

function xsrfHeader(cookies: { name: string; value: string }[]): Record<string, string> {
  const raw = cookies.find((c) => c.name === "XSRF-TOKEN")?.value;
  if (!raw) return {};
  return { "X-XSRF-TOKEN": decodeURIComponent(raw) };
}

export async function createApiContext(): Promise<APIRequestContext> {
  const ctx = await playwrightRequest.newContext({ baseURL: API_BASE });
  await ctx.get("/sanctum/csrf-cookie");
  return ctx;
}

export async function loginApi(
  email: string,
  password: string,
  ctx?: APIRequestContext
): Promise<APIRequestContext> {
  const api = ctx ?? (await createApiContext());
  const state = await api.storageState();
  const headers = {
    Accept: "application/json",
    "Content-Type": "application/json",
    ...xsrfHeader(state.cookies),
  };
  const response = await api.post("/api/v1/auth/login", {
    headers,
    data: { email, password },
  });
  if (!response.ok()) {
    throw new Error(`API login failed: ${response.status()} ${await response.text()}`);
  }
  return api;
}

export async function loginUi(page: Page, email: string, password: string) {
  await page.goto("/login");
  await page.locator("#email").fill(email);
  await page.locator("#password").fill(password);
  await page.getByRole("button", { name: "Sign in" }).click();
  await page.waitForURL(/\/(dashboard|portal\/dashboard|platform)(\/|$|\?)/, {
    timeout: 30_000,
  });
}

export async function loginOwnerApi() {
  return loginApi(DEMO_OWNER.email, DEMO_OWNER.password);
}