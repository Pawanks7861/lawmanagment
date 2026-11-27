import { test, expect, chamberLogin } from "./fixtures";

test.describe("Phase 6D — analytics, diary, mobile", () => {
  test("dashboard analytics filters and links", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/dashboard");
    await expect(page.getByText("Practice analytics")).toBeVisible();
    await expect(page.getByText("Today's hearings").first()).toBeVisible();
    await expect(page.getByText(/not statutory accounting/i)).toBeVisible();
  });

  test("daily court diary list and PDF export trigger", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/hearings/diary");
    await expect(page.getByRole("heading", { name: /Daily Court Diary/i })).toBeVisible();
    await expect(page.getByLabel(/Hearing date/i)).toBeVisible();
    await page.getByRole("button", { name: "Cards" }).click();
    await page.getByRole("button", { name: "List" }).click();
  });

  test("mobile navigation and my legal day quick actions", async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await chamberLogin(page);
    await page.goto("/my-legal-day");
    await expect(page.getByRole("navigation", { name: /Mobile quick navigation/i })).toBeVisible();
    await expect(page.getByText("Quick actions")).toBeVisible();
    await page.getByRole("navigation", { name: /Mobile quick navigation/i }).getByText("Hearings").click();
    await expect(page).toHaveURL(/\/hearings\/diary/);
  });

  test("team workload screen", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/team/workload");
    await expect(page.getByRole("heading", { name: /Chamber team workload/i })).toBeVisible();
    await expect(page.getByText(/not competence rankings/i)).toBeVisible();
  });

  test("reports hub and invoice register", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/reports");
    await expect(page.getByRole("heading", { name: /Reports & analytics/i })).toBeVisible();
    await page.getByRole("button", { name: "Invoice register", exact: true }).click();
    await expect(page.getByText(/invoice register/i).first()).toBeVisible();
    await expect(page.getByRole("button", { name: /Court diary PDF/i })).toBeVisible();
  });

  test("responsive layouts at common widths", async ({ page }) => {
    await chamberLogin(page);
    for (const width of [360, 390, 768, 1366]) {
      await page.setViewportSize({ width, height: 800 });
      await page.goto("/hearings/diary");
      await expect(page.getByRole("heading", { name: /Daily Court Diary/i })).toBeVisible();
      const overflow = await page.evaluate(() => {
        const el = document.documentElement;
        return el.scrollWidth > el.clientWidth + 2;
      });
      expect(overflow, `horizontal overflow at ${width}px`).toBeFalsy();
    }
  });

  test("offline indicator messaging when navigator offline", async ({ page }) => {
    await chamberLogin(page);
    await page.goto("/my-legal-day");
    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(page.getByTestId("offline-banner")).toHaveCount(0);

    await page.evaluate(() => {
      Object.defineProperty(navigator, "onLine", {
        configurable: true,
        get: () => false,
      });
      window.dispatchEvent(new Event("offline"));
    });
    await expect(page.getByTestId("offline-banner")).toBeVisible();

    await page.evaluate(() => {
      Object.defineProperty(navigator, "onLine", {
        configurable: true,
        get: () => true,
      });
      window.dispatchEvent(new Event("online"));
    });
    await expect(page.getByTestId("offline-banner")).toHaveCount(0);
  });
});
