"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import { toast } from "sonner";
import { PageHeader } from "@/components/layout/PageHeader";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Label } from "@/components/ui/label";
import { fetchMe } from "@/lib/api/auth";
import {
  fetchChamberSecuritySettings,
  updateChamberSecuritySettings,
} from "@/lib/api/two-factor";
import { ApiError } from "@/lib/api/client";

export default function SettingsPage() {
  const [canManage, setCanManage] = useState(false);
  const [requireTwoFactor, setRequireTwoFactor] = useState(false);
  const [saving, setSaving] = useState(false);

  useEffect(() => {
    (async () => {
      try {
        const me = await fetchMe();
        setCanManage(me.permissions.includes("settings.manage"));
        if (me.permissions.includes("settings.manage")) {
          const security = await fetchChamberSecuritySettings();
          setRequireTwoFactor(security.data.require_two_factor);
        }
      } catch {
        /* not signed in or missing chamber */
      }
    })();
  }, []);

  const handleToggle = async (checked: boolean) => {
    setSaving(true);
    try {
      const result = await updateChamberSecuritySettings(checked);
      setRequireTwoFactor(result.data.require_two_factor);
      toast.success("Chamber security setting updated.");
    } catch (error) {
      toast.error(error instanceof ApiError ? error.message : "Could not update setting.");
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <PageHeader
        title="Settings"
        description="Chamber profile, courts, integrations, and preferences."
      />
      <div className="grid gap-4 md:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Court directory</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm text-muted">
            <p>Maintain courts your chamber appears before for matters and cause lists.</p>
            <Button asChild variant="outline" size="sm">
              <Link href="/settings/courts">Manage courts</Link>
            </Button>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Security</CardTitle>
          </CardHeader>
          <CardContent className="space-y-4 text-sm text-muted">
            <p>Two-factor authentication for your account and chamber-wide policy.</p>
            <Button asChild variant="outline" size="sm">
              <Link href="/settings/security">Account 2FA</Link>
            </Button>
            {canManage ? (
              <div className="flex items-start gap-3 rounded-lg border border-border bg-warm-secondary/30 p-3">
                <Checkbox
                  id="require-2fa"
                  checked={requireTwoFactor}
                  disabled={saving}
                  onCheckedChange={(v) => void handleToggle(v === true)}
                />
                <div className="space-y-1">
                  <Label htmlFor="require-2fa" className="text-heading">
                    Require two-factor for all members
                  </Label>
                  <p className="text-xs text-muted">
                    Users without 2FA can still sign in but are prompted to enroll.
                  </p>
                </div>
              </div>
            ) : null}
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Roles & permissions</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm text-muted">
            <p>Create custom chamber roles and manage the permission matrix.</p>
            <Button asChild variant="outline" size="sm">
              <Link href="/settings/roles">Manage roles</Link>
            </Button>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Court Integrations</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm text-muted">
            <p>
              Link authorized court-data providers, mock fixtures, or keep using manual entry and
              cause-list file import. Credentials never leave the Laravel backend.
            </p>
            <Button asChild variant="outline" size="sm">
              <Link href="/settings/integrations">Manage integrations</Link>
            </Button>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">AI Configuration</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3 text-sm text-muted">
            <p>
              Optional AI assistant for summaries, drafting and research. Disabled by default. Secrets stay
              encrypted on the server.
            </p>
            <Button asChild variant="outline" size="sm">
              <Link href="/settings/ai">Manage AI</Link>
            </Button>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}