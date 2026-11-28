import { test, expect } from "./fixtures";
import { loginUi } from "./helpers/auth";
import { DEMO_CLIENT } from "./helpers/users";

test.describe("Client portal", () => {
  test("client lands on portal and cannot open chamber matters", async ({ page }) => {
    await loginUi(page, DEMO_CLIENT.email, DEMO_CLIENT.password);
    await expect(page).toHaveURL(/\/portal/);

    await page.goto("/matters");
    await expect(page).toHaveURL(/\/portal/);
  });
});