import { test, expect, chamberLogin } from "./fixtures";

test.describe("Core workflows", () => {
  test("court cases page and cause list import UI load", async ({ page }) => {
    await chamberLogin(page);

    await page.goto("/matters/court-cases");
    await expect(page.getByRole("heading", { level: 1, name: /court cases/i })).toBeVisible();

    await page.goto("/cause-lists");
    await expect(page.getByRole("heading", { level: 1 })).toBeVisible({ timeout: 15000 });
    await page.goto("/cause-lists/new");
    await expect(page.getByText(/Import cause list/i)).toBeVisible();
  });

  test("client details documents and fees tabs", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/clients");
    const firstClient = page.locator('a[href*="/clients/"]').filter({ hasNotText: /new/i }).first();
    await expect(firstClient).toBeVisible({ timeout: 20000 });
    await firstClient.click();
    await page.waitForURL(/\/clients\/\d+/);

    await page.getByRole("tab", { name: "Documents" }).click();
    await expect(page.getByText(/No documents|Upload|Documents/i).first()).toBeVisible();

    await page.getByRole("tab", { name: "Fees" }).click();
    await expect(page.getByText("Total billed")).toBeVisible();
    await expect(page.getByRole("link", { name: /Create invoice/i })).toBeVisible();
  });
});
