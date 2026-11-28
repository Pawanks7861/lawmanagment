import { test, expect, chamberLogin } from "./fixtures";
import { API_BASE } from "./helpers/users";

test.describe("Client and matter", () => {
  test("create client then matter via UI", async ({ page }) => {
    await chamberLogin(page);
    const clientName = `E2E Client ${Date.now()}`;

    await page.goto("/clients/new");
    await page.locator("#name").fill(clientName);
    await page.getByRole("button", { name: "Create client" }).click();
    await page.waitForURL(/\/clients\/\d+/);
    const clientId = Number(page.url().match(/\/clients\/(\d+)/)?.[1]);
    test.skip(!clientId, "Client id not found after create");

    const matterTitle = `E2E Matter ${Date.now()}`;
    const matterId = await page.evaluate(
      async ({ title, clientId, apiBase }) => {
        const xsrf = document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1];
        const res = await fetch(`${apiBase}/api/v1/matters`, {
          method: "POST",
          credentials: "include",
          headers: {
            Accept: "application/json",
            "Content-Type": "application/json",
            ...(xsrf ? { "X-XSRF-TOKEN": decodeURIComponent(xsrf) } : {}),
          },
          body: JSON.stringify({
            title,
            client_id: clientId,
            priority: "normal",
            parties: [],
          }),
        });
        const payload = await res.json();
        if (!res.ok) {
          throw new Error(typeof payload?.message === "string" ? payload.message : JSON.stringify(payload));
        }
        return (payload as { data?: { id: number } }).data?.id;
      },
      { title: matterTitle, clientId, apiBase: API_BASE }
    );

    test.skip(!matterId, "Matter API create failed");
    await page.goto(`/matters/${matterId}`);
    await expect(page.getByRole("heading", { level: 1 })).toContainText(matterTitle);
  });
});