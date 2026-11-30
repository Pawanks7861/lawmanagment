import { test as base, expect } from "@playwright/test";
import { loginUi } from "./helpers/auth";
import {
  checkServers,
  skipIfServersDown,
  type ServerStatus,
} from "./helpers/servers";
import { DEMO_OWNER } from "./helpers/users";

type Fixtures = {
  requireServers: ServerStatus;
};

export const test = base.extend<Fixtures>({
  requireServers: [
    async ({}, use, testInfo) => {
      const status = await checkServers();
      const reason = skipIfServersDown(status);
      if (reason) {
        testInfo.skip(true, reason);
      }
      await use(status);
    },
    { auto: true },
  ],
});

export async function chamberLogin(page: import("@playwright/test").Page) {
  await loginUi(page, DEMO_OWNER.email, DEMO_OWNER.password);
  await expect(page).toHaveURL(/\/dashboard/);
}

export { expect };
