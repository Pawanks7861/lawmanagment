import { test, expect, chamberLogin } from "./fixtures";

test.describe("Court Cases", () => {
  test("listing is no longer coming soon and opens create form", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/matters/court-cases");
    await expect(page.getByRole("heading", { level: 1, name: /court cases/i })).toBeVisible();
    await expect(page.getByText(/coming soon/i)).toHaveCount(0);
    await page.getByRole("link", { name: /add court case/i }).click();
    await expect(page).toHaveURL(/\/matters\/court-cases\/new/);
    await expect(page.getByRole("heading", { level: 1, name: /add court case/i })).toBeVisible();
    await expect(page.getByText(/matter linkage/i)).toBeVisible();
  });
});
