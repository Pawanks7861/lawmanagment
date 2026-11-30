import { test, expect } from "./fixtures";
import { DEMO_CLIENT, DEMO_OWNER } from "./helpers/users";
import { loginUi } from "./helpers/auth";

/**
 * Landing redirects after login / root entry.
 * Dual-hat and platform-only depend on seeded data; demo owner is chamber workspace.
 */
test.describe("Landing redirects", () => {
  test("chamber owner lands on /dashboard after login", async ({ page }) => {
    await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
    await expect(page).toHaveURL(/\/dashboard/);
  });

  test("chamber owner refresh on /dashboard stays authenticated", async ({ page }) => {
    await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
    await page.reload();
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole("heading", { name: /Good day/i })).toBeVisible({
      timeout: 30_000,
    });
  });

  test("root / sends authenticated chamber user to /dashboard", async ({ page }) => {
    await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
    await page.goto("/");
    await page.waitForURL(/\/dashboard/, { timeout: 30_000 });
    await expect(page).toHaveURL(/\/dashboard/);
  });

  test("client portal user lands on portal dashboard", async ({ page }) => {
    await loginUi(page, DEMO_CLIENT.email, DEMO_CLIENT.password);
    await expect(page).toHaveURL(/\/portal\/dashboard/);
  });
});
