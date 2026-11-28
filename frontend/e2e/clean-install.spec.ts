import { test, expect } from "./fixtures";

/**
 * Clean-install journeys require a dedicated empty DB + bootstrapped admin.
 * Skipped unless CLEAN_INSTALL_E2E=1 and credentials are provided.
 */
const enabled = process.env.CLEAN_INSTALL_E2E === "1";
const adminEmail = process.env.CLEAN_ADMIN_EMAIL ?? "";
const adminPassword = process.env.CLEAN_ADMIN_PASSWORD ?? "";

test.describe("Clean install / platform empty states", () => {
  test.skip(!enabled || !adminEmail || !adminPassword, "Set CLEAN_INSTALL_E2E=1 and CLEAN_ADMIN_* credentials");

  test("super admin can open empty platform chambers registry", async ({ page }) => {
    await page.goto("/login");
    await page.getByLabel(/email/i).fill(adminEmail);
    await page.getByLabel(/password/i).fill(adminPassword);
    await page.getByRole("button", { name: /sign in/i }).click();
    await page.goto("/platform/chambers");
    await expect(page.getByText(/No chambers registered yet/i)).toBeVisible();
  });
});
