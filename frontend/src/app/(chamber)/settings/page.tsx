"use client";

import Link from "next/link";
import { PageHeader } from "@/components/layout/PageHeader";
import { ModuleTabs } from "@/components/layout/ModuleTabs";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";

export default function SettingsPage() {
  return (
    <div className="space-y-5">
      <PageHeader
        title="Settings"
        description="Chamber profile, courts, integrations, and preferences."
        tabs={
          <ModuleTabs
            active="general"
            items={[
              { key: "general", label: "General", href: "/settings" },
              { key: "roles", label: "Roles", href: "/settings/roles" },
              { key: "integrations", label: "Integrations", href: "/settings/integrations" },
              { key: "courts", label: "Courts", href: "/settings/courts" },
              { key: "ai", label: "AI", href: "/settings/ai" },
            ]}
          />
        }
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
