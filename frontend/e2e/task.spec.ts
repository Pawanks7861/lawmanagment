import { test, expect, chamberLogin } from "./fixtures";

test.describe("Tasks", () => {
  test("create task from UI", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/matters");
    const matterLink = page.locator('table a[href^="/matters/"]').first();
    await expect(matterLink).toBeVisible({ timeout: 15_000 });
    const href = await matterLink.getAttribute("href");
    const matterId = href?.match(/\/matters\/(\d+)/)?.[1];
    test.skip(!matterId, "No matters available");

    const title = `E2E Task ${Date.now()}`;
    await page.goto(`/tasks/new?matter_id=${matterId}`);
    await page.locator("form input").first().fill(title);
    await page.getByRole("button", { name: "Create task" }).click();
    await page.waitForURL(/\/tasks\/\d+/);
    await expect(page.getByRole("heading", { level: 1 })).toContainText(title);
  });
});