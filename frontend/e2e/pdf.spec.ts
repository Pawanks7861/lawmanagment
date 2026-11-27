import { test, expect, chamberLogin } from "./fixtures";
import { API_BASE } from "./helpers/users";

test.describe("PDF exports", () => {
  test("invoice pdf returns application/pdf", async ({ page }) => {
    await chamberLogin(page);

    // Ensure at least one invoice exists (list may be empty after seed drift).
    await page.goto("/fees/invoices/new");
    await page.getByLabel(/^rate/i).first().fill("15000");
    await page.getByRole("button", { name: /save as draft/i }).click();
    await expect(page).toHaveURL(/\/fees\/invoices\/\d+/, { timeout: 15000 });
    const invoiceId = page.url().match(/\/fees\/invoices\/(\d+)/)?.[1];
    expect(invoiceId).toBeTruthy();

    const contentType = await page.evaluate(
      async ({ base, id }) => {
        const res = await fetch(`${base}/api/v1/exports/pdf/invoice?invoice_id=${id}`, {
          credentials: "include",
          headers: { Accept: "application/pdf" },
        });
        return { ok: res.ok, type: res.headers.get("content-type") };
      },
      { base: API_BASE, id: Number(invoiceId) }
    );

    expect(contentType.ok).toBeTruthy();
    expect(contentType.type ?? "").toContain("application/pdf");
  });
});
