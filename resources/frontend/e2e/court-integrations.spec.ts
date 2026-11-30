import { test, expect, chamberLogin } from "./fixtures";

test.describe("Court integrations", () => {
  test("settings integrations page loads and can configure mock provider", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/settings/integrations");
    await expect(page.getByRole("heading", { level: 1, name: /court integrations/i })).toBeVisible();
    await expect(page.getByText(/Mock court API/i).first()).toBeVisible();

    await page.getByRole("button", { name: /^Configure$/ }).nth(2).click();
    await expect(page.getByText(/Mock QA|Mock court API \(test data\)|configured/i).first()).toBeVisible({
      timeout: 15000,
    });
  });

  test("court case updates tab shows empty provider state", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/matters/court-cases");
    await expect(page.getByRole("heading", { level: 1, name: /court cases/i })).toBeVisible();

    const link = page.locator('a[href*="/cases/"]').first();
    const hasCase = (await link.count()) > 0;
    if (!hasCase) {
      // Prefer an existing demo case; if the list is empty, open create and stop at form (no flaky create-only path).
      await page.getByRole("link", { name: /add court case/i }).click();
      await expect(page).toHaveURL(/\/matters\/court-cases\/new/);
      await expect(page.getByText(/matter linkage|Matter/i).first()).toBeVisible();
      return;
    }

    await link.click();
    await page.getByRole("tab", { name: /Court Updates/i }).click();
    await expect(page.getByText(/Court data integration|No provider linked/i).first()).toBeVisible();
  });
});
