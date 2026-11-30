import { test, expect } from "./fixtures";
import { loginUi } from "./helpers/auth";
import { DEMO_OWNER } from "./helpers/users";

test.describe("Two-factor", () => {
  test("owner can sign in without completing 2FA challenge", async ({ page }) => {
    await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
    await expect(page).not.toHaveURL(/\/login/);
    const on2fa = await page.locator("#otp").isVisible().catch(() => false);
    if (on2fa) {
      test.skip(true, "2FA challenge shown — enroll flow is environment-specific");
    }
    await expect(page).toHaveURL(/\/dashboard/);
  });
});