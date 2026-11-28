import { test, expect, chamberLogin } from "./fixtures";

test.describe("Document templates", () => {
  test("generate legal notice draft and open editor", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/documents/templates");
    await expect(page.getByRole("heading", { level: 1, name: /document templates/i })).toBeVisible();

    await page.getByRole("button", { name: /use template/i }).first().click();

    await page.getByRole("combobox").click();
    await expect(page.getByText(/loading|no matters|mat-/i).first()).toBeVisible({
      timeout: 15000,
    });
    await page.locator('[role="listbox"] button, ul button').first().click();

    const generate = page.getByRole("button", { name: /generate draft/i });
    await expect(generate).toBeEnabled({ timeout: 15000 });
    await generate.click();

    await expect(page).toHaveURL(/\/documents\/generated\/\d+/, { timeout: 20000 });
    await expect(page.getByRole("button", { name: /save draft/i })).toBeVisible();
    await expect(page.getByLabel(/content/i)).not.toHaveValue("");

    const body = page.getByLabel(/content/i);
    await body.fill("Edited legal notice body for e2e persistence check.");
    await page.getByRole("button", { name: /save draft/i }).click();
    await expect(page.getByText(/draft saved/i)).toBeVisible({ timeout: 10000 });

    await page.reload();
    await expect(page.getByLabel(/content/i)).toHaveValue(
      "Edited legal notice body for e2e persistence check."
    );

    await page.goto("/documents/generated");
    await expect(page.getByRole("heading", { level: 1, name: /generated drafts/i })).toBeVisible();
    await expect(page.getByText(/legal notice|exportable|edited/i).first()).toBeVisible();
  });
});
