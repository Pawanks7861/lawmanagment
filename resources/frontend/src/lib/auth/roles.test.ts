import assert from "node:assert/strict";
import { describe, it } from "node:test";
import {
  chamberHome,
  clientPortalHome,
  hasChamberWorkspace,
  homePathForUser,
  normalizeRoleNames,
  platformAdminHome,
} from "./roles.ts";
import type { AuthMeResponse } from "../../types/auth";

function me(
  partial: Partial<AuthMeResponse> & {
    user: AuthMeResponse["user"];
  }
): AuthMeResponse {
  return {
    roles: partial.roles ?? [],
    permissions: partial.permissions ?? [],
    has_chamber_workspace: partial.has_chamber_workspace,
    current_chamber: partial.current_chamber ?? null,
    user: partial.user,
  };
}

const baseUser = {
  id: 1,
  name: "Test",
  email: "t@example.com",
  designation: null,
  phone: null,
  avatar_path: null,
  status: "active",
};

describe("homePathForUser", () => {
  it("lands dual-hat platform + chamber owner on chamber dashboard", () => {
    const path = homePathForUser(
      me({
        user: {
          ...baseUser,
          is_platform_admin: true,
          current_chamber_id: 10,
        },
        roles: ["platform_super_admin", "chamber_owner"],
      })
    );
    assert.equal(path, chamberHome());
    assert.equal(path, "/dashboard");
  });

  it("lands platform-only admin on /platform", () => {
    const path = homePathForUser(
      me({
        user: {
          ...baseUser,
          is_platform_admin: true,
          current_chamber_id: null,
        },
        roles: ["platform_super_admin"],
      })
    );
    assert.equal(path, platformAdminHome());
  });

  it("lands chamber owner on /dashboard", () => {
    const path = homePathForUser(
      me({
        user: {
          ...baseUser,
          is_platform_admin: false,
          current_chamber_id: 3,
        },
        roles: ["chamber_owner"],
      })
    );
    assert.equal(path, "/dashboard");
  });

  it("lands chamber staff (advocate) on /dashboard", () => {
    const path = homePathForUser(
      me({
        user: {
          ...baseUser,
          is_platform_admin: false,
          current_chamber_id: 3,
        },
        roles: ["advocate"],
      })
    );
    assert.equal(path, "/dashboard");
  });

  it("lands client portal users on portal dashboard", () => {
    const path = homePathForUser(
      me({
        user: {
          ...baseUser,
          is_platform_admin: false,
          current_chamber_id: 3,
        },
        roles: ["client"],
      })
    );
    assert.equal(path, clientPortalHome());
  });

  it("is stable on repeated calls (page refresh / re-entry)", () => {
    const session = me({
      user: {
        ...baseUser,
        is_platform_admin: true,
        current_chamber_id: 10,
      },
      roles: ["platform_super_admin", "chamber_owner"],
    });
    assert.equal(homePathForUser(session), homePathForUser(session));
    assert.equal(homePathForUser(session), "/dashboard");
  });

  it("treats chamber role without current_chamber_id as chamber workspace", () => {
    assert.equal(
      hasChamberWorkspace({
        user: { current_chamber_id: null },
        roles: ["chamber_owner"],
      }),
      true
    );
    assert.equal(
      homePathForUser(
        me({
          user: {
            ...baseUser,
            is_platform_admin: true,
            current_chamber_id: null,
          },
          roles: ["platform_super_admin", "chamber_owner"],
        })
      ),
      "/dashboard"
    );
  });

  it("sends unauthenticated shape to login", () => {
    assert.equal(homePathForUser(null), "/login");
  });

  it("honors backend has_chamber_workspace for dual-hat without chamber id", () => {
    assert.equal(
      homePathForUser(
        me({
          user: {
            ...baseUser,
            is_platform_admin: true,
            current_chamber_id: null,
          },
          roles: ["platform_super_admin"],
          has_chamber_workspace: true,
        })
      ),
      "/dashboard"
    );
  });

  it("normalizes object-shaped roles from API", () => {
    assert.deepEqual(normalizeRoleNames({ 0: "chamber_owner", 1: "platform_super_admin" }), [
      "chamber_owner",
      "platform_super_admin",
    ]);
    assert.equal(
      homePathForUser(
        me({
          user: {
            ...baseUser,
            is_platform_admin: true,
            current_chamber_id: null,
          },
          roles: { 0: "chamber_owner", 1: "platform_super_admin" } as unknown as string[],
        })
      ),
      "/dashboard"
    );
  });
});
