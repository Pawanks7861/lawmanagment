"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import {
  FileText,
  LayoutDashboard,
  MessageSquare,
  Receipt,
  Scale,
  User,
  CalendarDays,
  Briefcase,
} from "lucide-react";
import { cn } from "@/lib/utils";
import { ScrollArea } from "@/components/ui/scroll-area";

const items = [
  { href: "/portal/dashboard", label: "Dashboard", icon: LayoutDashboard },
  { href: "/portal/matters", label: "My Matters", icon: Briefcase },
  { href: "/portal/hearings", label: "Hearings", icon: CalendarDays },
  { href: "/portal/documents", label: "Documents", icon: FileText },
  { href: "/portal/messages", label: "Messages", icon: MessageSquare },
  { href: "/portal/invoices", label: "Invoices", icon: Receipt },
  { href: "/portal/profile", label: "Profile", icon: User },
];

export function PortalSidebarBrand() {
  return (
    <div className="flex items-center gap-2 border-b border-white/10 px-5 py-5">
      <Scale className="h-6 w-6 text-antique-gold" />
      <div>
        <p className="font-serif text-lg font-semibold">Client Portal</p>
        <p className="text-xs text-white/70">Advocate Suite</p>
      </div>
    </div>
  );
}

export function PortalSidebar() {
  const pathname = usePathname();

  return (
    <aside className="hidden w-60 shrink-0 flex-col bg-sidebar/95 text-white lg:flex">
      <PortalSidebarBrand />
      <ScrollArea className="flex-1 px-3 py-4">
        <nav className="space-y-1">
          {items.map(({ href, label, icon: Icon }) => {
            const active = pathname === href || pathname.startsWith(`${href}/`);
            return (
              <Link
                key={href}
                href={href}
                className={cn(
                  "flex items-center gap-2 rounded-md px-3 py-2 text-sm transition-colors",
                  active
                    ? "bg-antique-gold/20 text-antique-gold"
                    : "text-white/85 hover:bg-white/10 hover:text-white"
                )}
              >
                <Icon className="h-4 w-4 shrink-0" />
                {label}
              </Link>
            );
          })}
        </nav>
      </ScrollArea>
    </aside>
  );
}