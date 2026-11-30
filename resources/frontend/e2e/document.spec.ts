import path from "node:path";
import { test, expect, chamberLogin } from "./fixtures";

test.describe("Documents", () => {
  test("upload a small text file", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/documents");

    await page.getByRole("button", { name: "Upload" }).first().click();
    await page.locator("#doc-title").fill(`E2E Doc ${Date.now()}`);

    const filePath = path.join(__dirname, "fixtures", "sample.txt");
    await page.locator('input[type="file"]').setInputFiles(filePath);

    await page.getByRole("button", { name: "Upload", exact: true }).click();
    await expect(page.getByText("Document uploaded")).toBeVisible({ timeout: 20_000 });
  });
});