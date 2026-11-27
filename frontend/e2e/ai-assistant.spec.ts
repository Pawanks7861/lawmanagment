import { test, expect, chamberLogin } from "./fixtures";
import { API_BASE, WEB_BASE } from "./helpers/users";

async function enableMockAi(page: import("@playwright/test").Page) {
  await page.goto("/settings/ai");
  await expect(page.getByRole("heading", { level: 1, name: /AI Configuration/i })).toBeVisible();

  const enable = page.getByRole("checkbox").first();
  if (!(await enable.isChecked())) {
    await enable.check();
  }

  await page.getByRole("combobox").first().click();
  await page.getByRole("option", { name: /Mock \(test data only\)/i }).click();
  await page.getByRole("button", { name: /^Save$/i }).click();
  await expect(page.getByText(/AI settings saved/i)).toBeVisible({ timeout: 15000 });

  // Confirm via authenticated browser cookie jar
  const settings = await page.request.get(`${API_BASE}/api/v1/ai/settings`, {
    headers: {
      Accept: "application/json",
      Origin: WEB_BASE,
      Referer: `${WEB_BASE}/`,
      "X-Requested-With": "XMLHttpRequest",
    },
  });
  expect(settings.ok()).toBeTruthy();
  const body = await settings.json();
  expect(body.data.enabled).toBeTruthy();
  expect(body.data.provider).toBe("mock");
}

test.describe("AI Legal Assistant", () => {
  test("open assistant and show disabled or configured state", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/ai");
    await expect(page.getByRole("heading", { level: 1, name: /AI Legal Assistant/i })).toBeVisible();
    await expect(
      page.getByText(/AI is disabled|Conversations|Optional drafting/i).first()
    ).toBeVisible();
  });

  test("configure mock provider in settings", async ({ page }) => {
    await chamberLogin(page);
    await enableMockAi(page);
    await page.getByRole("button", { name: /Test connection/i }).click();
    await expect(page.getByText(/Mock AI provider ready|test data/i).first()).toBeVisible({
      timeout: 15000,
    });
  });

  test("assistant conversation with mock provider", async ({ page }) => {
    await chamberLogin(page);
    await enableMockAi(page);

    await page.goto("/ai");
    await expect(page.getByText(/AI is disabled/i)).toHaveCount(0);
    await page.getByRole("button", { name: /^New$/i }).click();
    await expect(page.getByPlaceholder(/Ask about an authorized matter/i)).toBeEnabled({
      timeout: 10000,
    });
    await page.getByPlaceholder(/Ask about an authorized matter/i).fill("Summarize preparation steps");
    await page.getByRole("button", { name: /^Send$/i }).click();
    await expect(page.getByText(/MOCK AI|TEST DATA|advocate review/i).first()).toBeVisible({
      timeout: 20000,
    });
  });
});
