import { test, expect, chamberLogin } from "./fixtures";

test.describe("Invoices", () => {
  test("invoices list shows create button and opens form", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/fees/invoices");
    await expect(page.getByRole("heading", { level: 1, name: /invoice/i })).toBeVisible();
    await page.getByRole("link", { name: /create invoice/i }).click();
    await expect(page).toHaveURL(/\/fees\/invoices\/new/);
    await expect(page.getByRole("heading", { level: 1, name: /create invoice/i })).toBeVisible();
    await expect(page.getByText(/invoice items/i)).toBeVisible();
  });

  test("create draft invoice from UI", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/fees/invoices/new");

    await page.getByLabel(/^rate/i).first().fill("15000");
    await page.getByRole("button", { name: /save as draft/i }).click();

    await expect(page).toHaveURL(/\/fees\/invoices\/\d+/, { timeout: 15000 });
    await expect(page.getByText(/draft/i).first()).toBeVisible();
    await expect(page.getByRole("button", { name: /finalize invoice/i })).toBeVisible();
  });
});
