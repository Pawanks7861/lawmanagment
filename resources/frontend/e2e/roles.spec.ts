import { test, expect, chamberLogin } from "./fixtures";

test.describe("Roles settings", () => {
  test("settings roles page loads for owner", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/settings/roles");
    await expect(page.getByRole("heading", { level: 1, name: /roles/i })).toBeVisible();
    await expect(page.getByText("Create custom role")).toBeVisible();
  });
});