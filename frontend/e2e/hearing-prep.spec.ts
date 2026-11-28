import { test, expect, chamberLogin } from "./fixtures";
import { API_BASE, WEB_BASE } from "./helpers/users";

test.describe("Hearing preparation & My Legal Day", () => {
  test("open My Legal Day workspace", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/my-legal-day");
    await expect(page.getByRole("heading", { level: 1 })).toContainText(/Good (Morning|Afternoon|Evening)/i);
    await expect(page.getByText(/Today's Hearings|Requiring Preparation/i).first()).toBeVisible();
  });

  test("prepare hearing checklist and confirm readiness", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/hearings/new");

    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 3);
    const date = tomorrow.toISOString().slice(0, 10);
    const title = `Prep Hearing ${Date.now()}`;

    await page.getByRole("combobox").first().click();
    await page.getByPlaceholder("Search matters…").fill("Recovery");
    await page.getByRole("button", { name: /Recovery/ }).first().click();
    await page.getByPlaceholder("e.g. Arguments / Final hearing").fill(title);
    await page.locator('input[type="date"]').fill(date);
    await page.getByRole("button", { name: "Create hearing" }).click();
    await page.waitForURL(/\/hearings\/\d+/);

    const hearingId = page.url().match(/\/hearings\/(\d+)/)?.[1];
    expect(hearingId).toBeTruthy();

    await page.getByRole("tab", { name: /Prepare Hearing/i }).click();
    await expect(page.getByText(/Preparation:/i)).toBeVisible();

    const loadChecklist = page.getByRole("button", { name: /Load checklist/i });
    if (await loadChecklist.isVisible()) {
      await loadChecklist.click();
      await expect(page.getByText(/Previous court order reviewed|Case documents reviewed/i).first()).toBeVisible({
        timeout: 15000,
      });
    }

    const stateful = {
      Accept: "application/json",
      "Content-Type": "application/json",
      "X-Requested-With": "XMLHttpRequest",
      Origin: WEB_BASE,
      Referer: `${WEB_BASE}/`,
    };
    const xsrf = (await page.context().cookies()).find((c) => c.name === "XSRF-TOKEN")?.value;
    if (xsrf) {
      Object.assign(stateful, { "X-XSRF-TOKEN": decodeURIComponent(xsrf) });
    }

    const workspace = await page.request.get(`${API_BASE}/api/v1/hearings/${hearingId}/preparation`, {
      headers: stateful,
    });
    expect(workspace.ok(), `workspace ${workspace.status()}`).toBeTruthy();
    const items = (await workspace.json()).data.preparation_items as Array<{ id: number; status: string }>;
    expect(items.length).toBeGreaterThan(0);

    for (const item of items.filter((i) => i.status !== "completed")) {
      const res = await page.request.patch(
        `${API_BASE}/api/v1/hearings/${hearingId}/preparation/items/${item.id}`,
        {
          headers: stateful,
          data: { status: "completed" },
        }
      );
      expect(res.ok(), `item ${item.id} ${res.status()}`).toBeTruthy();
    }

    await page.reload();
    await page.getByRole("tab", { name: /Prepare Hearing/i }).click();
    await expect(page.getByText(/Preparation:/i)).toBeVisible();

    const confirm = page.getByRole("button", { name: /Confirm Ready/i });
    await expect(confirm).toBeEnabled({ timeout: 15000 });
    await confirm.click();
    await expect(page.getByText(/Hearing marked Ready|Ready/i).first()).toBeVisible({ timeout: 10000 });

    await page.getByRole("tab", { name: /Record Outcome/i }).click();
    await page.getByPlaceholder(/Adjourned/i).fill("Adjourned");
    await page.getByRole("button", { name: /Save outcome/i }).click();
    await expect(page.getByText(/Hearing outcome saved|Client update draft/i).first()).toBeVisible({
      timeout: 15000,
    });
  });

  test("mobile viewport My Legal Day", async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await chamberLogin(page);
    await page.goto("/my-legal-day");
    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(page.getByText(/My Pending Tasks|Filing Deadlines/i).first()).toBeVisible();
  });
});
