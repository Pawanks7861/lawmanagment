import { test, expect, chamberLogin } from "./fixtures";

test.describe("Hearings", () => {
  test("schedule hearing and view detail", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/hearings/new");

    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 4);
    const date = tomorrow.toISOString().slice(0, 10);
    const title = `E2E Hearing ${Date.now()}`;

    await page.getByRole("combobox").first().click();
    await page.getByPlaceholder("Search matters…").fill("Recovery");
    await page.getByRole("button", { name: /Recovery/ }).first().click();

    await page.getByPlaceholder("e.g. Arguments / Final hearing").fill(title);
    await page.locator('input[type="date"]').fill(date);
    await page.getByRole("button", { name: "Create hearing" }).click();
    await page.waitForURL(/\/hearings\/\d+/);
    await expect(page.getByRole("tab", { name: /Prepare Hearing/i })).toBeVisible();
    await expect(page.getByRole("tab", { name: /Record Outcome/i })).toBeVisible();
    await expect(page.getByRole("heading", { level: 1 })).toContainText(title);
  });
});
