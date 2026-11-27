import { test, expect, chamberLogin } from "./fixtures";
import { DEMO_OWNER } from "./helpers/users";
import { loginUi } from "./helpers/auth";

test.describe("Auth", () => {
  test("login and logout as chamber owner", async ({ page }) => {
    await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByText("Welcome back")).toBeVisible();

    await page.getByRole("button", { name: "Logout" }).click();
    await page.waitForURL(/\/login/);
  });
});