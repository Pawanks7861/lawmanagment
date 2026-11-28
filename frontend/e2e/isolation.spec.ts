import { test, expect } from "./fixtures";
import { loginUi } from "./helpers/auth";
import { DEMO_CLIENT } from "./helpers/users";

test.describe("Portal isolation", () => {
  test("client dashboard redirect from chamber dashboard", async ({ page }) => {
    await loginUi(page, DEMO_CLIENT.email, DEMO_CLIENT.password);
    await page.goto("/dashboard");
    await expect(page).toHaveURL(/\/portal/);
  });
});