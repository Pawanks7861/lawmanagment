import Link from "next/link";
import { Sparkles } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";

export function PracticeOverviewCard() {
  return (
    <Card className="h-full border-antique-gold/20 bg-gradient-to-br from-warm-secondary to-card">
      <CardContent className="flex h-full flex-col justify-between p-6">
        <div>
          <div className="flex items-center gap-2 text-antique-gold">
            <Sparkles className="h-4 w-4" />
            <span className="text-xs font-semibold uppercase tracking-wide">
              Practice Overview
            </span>
          </div>
          <h3 className="mt-3 font-serif text-xl font-semibold text-heading">
            Grow your chamber with insights
          </h3>
          <p className="mt-2 text-sm text-muted leading-relaxed">
            Unlock advanced analytics, cause-list sync, and team workflows with
            Advocate Suite Pro.
          </p>
          <ul className="mt-4 space-y-2 text-sm text-body">
            <li>• Automated hearing reminders</li>
            <li>• Fee aging & invoice tracking</li>
            <li>• Role-based team permissions</li>
          </ul>
        </div>
        <Button className="mt-6 w-full" asChild>
          <Link href="/settings">Upgrade &amp; Explore</Link>
        </Button>
      </CardContent>
    </Card>
  );
}