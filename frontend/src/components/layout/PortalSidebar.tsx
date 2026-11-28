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
    <div className="flex h-14 items-center gap-2 border-b border-white/10 px-4">
      <div className="flex h-8 w-8 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
        <Scale className="h-4 w-4 text-premium-gold" />
      </div>
      <div className="min-w-0">
        <p className="truncate text-[13px] font-bold leading-tight text-white">Client Portal</p>
        <p className="truncate text-[10px] text-white/55">Advocate Suite</p>
      </div>
    </div>
  );
}

export function PortalSidebar() {
  const pathname = usePathname();

  return (
    <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-sidebar text-white lg:flex">
      <PortalSidebarBrand />
      <nav className="sidebar-scroll flex-1 space-y-0.5 overflow-y-auto px-2 py-3" aria-label="Portal">
        {items.map(({ href, label, icon: Icon }) => {
          const active = pathname === href || pathname.startsWith(`${href}/`);
          return (
            <Link
              key={href}
              href={href}
              className={cn(
                "flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors",
                active
                  ? "bg-white/10 text-white"
                  : "text-white/70 hover:bg-white/5 hover:text-white"
              )}
              aria-current={active ? "page" : undefined}
            >
              <Icon className={cn("h-[18px] w-[18px] shrink-0", active && "text-premium-gold")} />
              <span className="truncate">{label}</span>
            </Link>
          );
        })}
      </nav>
    </aside>
  );
}
