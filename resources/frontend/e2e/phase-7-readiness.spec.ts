import { test, expect, chamberLogin } from "./fixtures";
import { API_BASE } from "./helpers/users";

test.describe("Phase 7 readiness smoke", () => {
  test("public health reports phase7 version and security headers", async ({ request }) => {
    const res = await request.get(`${API_BASE}/api/v1/health`);
    expect(res.ok()).toBeTruthy();
    const json = await res.json();
    expect(json.version).toContain("phase7");
    const xcto = res.headers()["x-content-type-options"];
    expect(xcto).toBe("nosniff");
  });

  test("offline shell page is public and non-confidential", async ({ page }) => {
    await page.goto("/offline.html");
    await expect(page.getByRole("heading", { name: /Advocate Suite/i })).toBeVisible();
    await expect(page.getByText(/online-only/i)).toBeVisible();
  });

  test("authenticated ops health is available to chamber owner", async ({ page }) => {
    await chamberLogin(page);
    const { WEB_BASE } = await import("./helpers/users");
    const headers: Record<string, string> = {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
      Origin: WEB_BASE,
      Referer: `${WEB_BASE}/`,
    };
    const xsrf = (await page.context().cookies()).find((c) => c.name === "XSRF-TOKEN")?.value;
    if (xsrf) headers["X-XSRF-TOKEN"] = decodeURIComponent(xsrf);

    const res = await page.request.get(`${API_BASE}/api/v1/ops/health`, { headers });
    expect(res.ok(), `ops health ${res.status()}`).toBeTruthy();
    const body = await res.json();
    expect(body.data.note).toMatch(/Operational metrics/i);
    expect(JSON.stringify(body)).not.toMatch(/password|api_key|recovery/i);
  });
});
