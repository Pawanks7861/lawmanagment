import Link from "next/link";
import {
  CalendarPlus,
  FileUp,
  Receipt,
  UserPlus,
  Briefcase,
  ListTodo,
  Gavel,
  FileText,
  Banknote,
  Scale,
} from "lucide-react";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

const actions = [
  { href: "/clients/new", label: "Add Client", icon: UserPlus },
  { href: "/matters/new", label: "Create Matter", icon: Briefcase },
  { href: "/matters/court-cases/new", label: "Add Court Case", icon: Scale },
  { href: "/hearings/new", label: "Schedule Hearing", icon: CalendarPlus },
  { href: "/hearings/diary", label: "Record Outcome", icon: Gavel },
  { href: "/tasks/new", label: "Create Task", icon: ListTodo },
  { href: "/documents", label: "Upload Document", icon: FileUp },
  { href: "/documents/ai-drafting", label: "Generate Draft", icon: FileText },
  { href: "/fees/invoices/new", label: "Create Invoice", icon: Receipt },
  { href: "/fees/payments", label: "Record Payment", icon: Banknote },
];

export function QuickActions() {
  return (
    <Card className="h-full">
      <CardHeader>
        <CardTitle className="text-base">Quick Actions</CardTitle>
      </CardHeader>
      <CardContent>
        <div className="grid grid-cols-2 gap-2 sm:gap-3">
          {actions.map(({ href, label, icon: Icon }) => (
            <Link
              key={href + label}
              href={href}
              className="flex flex-col items-center justify-center gap-2 rounded-lg border border-border bg-warm-secondary/40 px-3 py-3 text-center text-xs font-medium text-heading transition-colors hover:border-antique-gold/40 hover:bg-warm-secondary"
            >
              <Icon className="h-5 w-5 text-antique-gold" />
              {label}
            </Link>
          ))}
        </div>
      </CardContent>
    </Card>
  );
}
