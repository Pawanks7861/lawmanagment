import { test, expect } from "./fixtures";
import { DEMO_OWNER } from "./helpers/users";
import { loginUi } from "./helpers/auth";

test.describe("Auth", () => {
  test("login and logout as chamber owner", async ({ page }) => {
    await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole("heading", { name: /Good day/i })).toBeVisible();

    await page.getByRole("button", { name: "Account menu" }).click();
    await page.getByRole("menuitem", { name: "Log out" }).click();
    await page.waitForURL(/\/login/);
  });
});
