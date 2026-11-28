"use client";

import Link from "next/link";
import { PageHeader } from "@/components/layout/PageHeader";
import { AlertBanner } from "@/components/layout/AlertBanner";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

/**
 * Two-factor authentication is disabled for this Advocate Suite deployment
 * (TWO_FACTOR_ENABLED=false). Re-enable via backend env when required.
 */
export default function SecuritySettingsPage() {
  return (
    <div className="space-y-5">
      <PageHeader
        breadcrumbs={[
          { label: "Settings", href: "/settings" },
          { label: "Security" },
        ]}
        title="Security"
        description="Authenticator two-factor authentication is turned off for this system."
      />

      <AlertBanner tone="info">
        Two-factor authentication is disabled for this Advocate Suite deployment. Password sign-in
        remains active. Set <span className="font-mono text-xs">TWO_FACTOR_ENABLED=true</span> in
        the Laravel environment to restore 2FA.
      </AlertBanner>

      <Card>
        <CardHeader>
          <CardTitle className="text-base">Account security</CardTitle>
        </CardHeader>
        <CardContent className="space-y-3 text-sm text-muted">
          <p>Use a strong password and sign out on shared devices.</p>
          <Button asChild variant="outline" size="sm">
            <Link href="/settings">Back to settings</Link>
          </Button>
        </CardContent>
      </Card>
    </div>
  );
}
