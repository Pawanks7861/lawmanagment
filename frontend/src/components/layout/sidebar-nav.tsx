"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useState } from "react";
import {
  BarChart3,
  Bell,
  Briefcase,
  CalendarDays,
  ChevronDown,
  ClipboardList,
  FileText,
  Gavel,
  LayoutDashboard,
  Scale,
  Settings,
  Upload,
  UserPlus,
  Users,
  Wallet,
  Sunrise,
  Sparkles,
} from "lucide-react";
import { cn } from "@/lib/utils";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";

type NavChild = { href: string; label: string };

type NavItem = {
  href?: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  badge?: string;
  children?: NavChild[];
};

const navItems: NavItem[] = [
  { href: "/dashboard", label: "Dashboard", icon: LayoutDashboard },
  { href: "/my-legal-day", label: "My Legal Day", icon: Sunrise },
  {
    label: "AI Legal Assistant",
    icon: Sparkles,
    children: [
      { href: "/ai", label: "Assistant" },
      { href: "/ai/research", label: "Legal Research" },
      { href: "/documents/ai-drafting", label: "AI Drafting" },
    ],
  },
  { href: "/clients", label: "Clients", icon: Users },
  {
    label: "Matters / Cases",
    icon: Briefcase,
    children: [
      { href: "/matters", label: "All Matters" },
      { href: "/matters/court-cases", label: "Court Cases" },
    ],
  },
  {
    label: "Hearings & Calendar",
    icon: CalendarDays,
    children: [
      { href: "/hearings", label: "All Hearings" },
      { href: "/hearings/diary", label: "Daily Court Diary" },
      { href: "/hearings/calendar", label: "Calendar" },
      { href: "/hearings/new", label: "Schedule Hearing" },
    ],
  },
  { href: "/cause-lists", label: "Cause Lists", icon: ClipboardList },
  {
    label: "Documents",
    icon: FileText,
    children: [
      { href: "/documents", label: "File Room" },
      { href: "/documents/templates", label: "Templates" },
      { href: "/documents/generated", label: "Generated Drafts" },
      { href: "/documents/ai-drafting", label: "AI Drafting" },
    ],
  },
  {
    href: "/tasks",
    label: "Tasks & Deadlines",
    icon: Gavel,
    badge: "3",
  },
  {
    label: "Fees & Accounts",
    icon: Wallet,
    children: [
      { href: "/fees", label: "Fee Ledger" },
      { href: "/fees/invoices", label: "Invoices" },
      { href: "/fees/payments", label: "Payments" },
    ],
  },
  {
    label: "Team / Chamber",
    icon: Users,
    children: [
      { href: "/team", label: "Members" },
      { href: "/team/workload", label: "Workload" },
    ],
  },
  { href: "/reports", label: "Reports & Analytics", icon: BarChart3 },
  { href: "/notifications", label: "Notifications", icon: Bell },
  { href: "/settings", label: "Settings", icon: Settings },
];

function NavLink({
  href,
  label,
  icon: Icon,
  badge,
  active,
  onNavigate,
}: {
  href: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  badge?: string;
  active: boolean;
  onNavigate?: () => void;
}) {
  return (
    <Link
      href={href}
      onClick={onNavigate}
      className={cn(
        "flex items-center gap-3 rounded-md px-3 py-2.5 text-sm transition-colors",
        active
          ? "bg-sidebar-secondary text-premium-gold font-medium"
          : "text-[#C9C2B8] hover:bg-sidebar-secondary hover:text-white"
      )}
    >
      <Icon className={cn("h-4 w-4 shrink-0", active && "text-antique-gold")} />
      <span className="flex-1 truncate">{label}</span>
      {badge ? (
        <Badge className="h-5 min-w-5 justify-center bg-antique-gold px-1.5 text-[10px]">
          {badge}
        </Badge>
      ) : null}
    </Link>
  );
}

export function SidebarNav({ onNavigate }: { onNavigate?: () => void }) {
  const pathname = usePathname();
  const [expanded, setExpanded] = useState<Record<string, boolean>>({
    "Matters / Cases": pathname.startsWith("/matters"),
    "Fees & Accounts": pathname.startsWith("/fees"),
  });

  const toggle = (label: string) => {
    setExpanded((prev) => ({ ...prev, [label]: !prev[label] }));
  };

  return (
    <div className="pb-4">
      <nav className="space-y-0.5 py-2">
        {navItems.map((item) => {
          if (item.children) {
            const open = expanded[item.label];
            const childActive = item.children.some((c) =>
              pathname.startsWith(c.href)
            );
            return (
              <div key={item.label}>
                <button
                  type="button"
                  onClick={() => toggle(item.label)}
                  className={cn(
                    "flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-sm transition-colors",
                    childActive
                      ? "text-premium-gold"
                      : "text-[#C9C2B8] hover:bg-sidebar-secondary hover:text-white"
                  )}
                >
                  <item.icon className="h-4 w-4 shrink-0" />
                  <span className="flex-1 text-left truncate">{item.label}</span>
                  <ChevronDown
                    className={cn(
                      "h-4 w-4 transition-transform",
                      open && "rotate-180"
                    )}
                  />
                </button>
                {open ? (
                  <div className="ml-4 border-l border-sidebar-secondary pl-2 space-y-0.5 pb-1">
                    {item.children.map((child) => (
                      <Link
                        key={child.href}
                        href={child.href}
                        onClick={onNavigate}
                        className={cn(
                          "block rounded-md px-3 py-2 text-sm",
                          pathname === child.href ||
                            (child.href !== "/matters" &&
                              pathname.startsWith(child.href))
                            ? "text-premium-gold bg-sidebar-secondary/60"
                            : "text-[#A89F93] hover:text-white hover:bg-sidebar-secondary/40"
                        )}
                      >
                        {child.label}
                      </Link>
                    ))}
                  </div>
                ) : null}
              </div>
            );
          }

          const active =
            item.href === "/dashboard"
              ? pathname === "/dashboard"
              : pathname.startsWith(item.href ?? "");

          return (
            <NavLink
              key={item.label}
              href={item.href!}
              label={item.label}
              icon={item.icon}
              badge={item.badge}
              active={active}
              onNavigate={onNavigate}
            />
          );
        })}
      </nav>

      <div className="mt-4 border-t border-sidebar-secondary pt-4">
        <p className="px-3 text-[10px] font-semibold uppercase tracking-wider text-[#80796F]">
          Quick Access
        </p>
        <div className="mt-2 space-y-1">
          <Link
            href="/clients"
            onClick={onNavigate}
            className="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-[#C9C2B8] hover:bg-sidebar-secondary hover:text-white"
          >
            <UserPlus className="h-4 w-4 text-antique-gold" />
            Add Client
          </Link>
          <Link
            href="/matters"
            onClick={onNavigate}
            className="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-[#C9C2B8] hover:bg-sidebar-secondary hover:text-white"
          >
            <Briefcase className="h-4 w-4 text-antique-gold" />
            Create Matter
          </Link>
          <Link
            href="/documents"
            onClick={onNavigate}
            className="flex items-center gap-2 rounded-md px-3 py-2 text-sm text-[#C9C2B8] hover:bg-sidebar-secondary hover:text-white"
          >
            <Upload className="h-4 w-4 text-antique-gold" />
            Upload Document
          </Link>
        </div>
      </div>

      <div className="mx-1 my-4 rounded-lg border border-sidebar-secondary bg-sidebar-secondary/40 p-4">
        <p className="font-serif text-sm text-premium-gold leading-snug">
          Modern Legal Practice Made Simple
        </p>
        <p className="mt-1 text-xs text-[#A89F93]">
          Streamline clients, matters, and court dates in one chamber.
        </p>
        <Button
          variant="goldOutline"
          size="sm"
          className="mt-3 w-full text-xs"
          asChild
        >
          <Link href="/settings" onClick={onNavigate}>
            Get Started Guide
          </Link>
        </Button>
      </div>
    </div>
  );
}

export function SidebarBrand({ collapsed }: { collapsed?: boolean }) {
  return (
    <div className="flex items-center gap-3 border-b border-sidebar-secondary px-4 py-5">
      <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
        <Scale className="h-5 w-5 text-premium-gold" />
      </div>
      {!collapsed ? (
        <div className="min-w-0">
          <p className="font-serif text-base font-semibold text-white truncate">
            Advocate Suite
          </p>
          <p className="text-[11px] text-[#A89F93]">Practice • Manage • Grow</p>
        </div>
      ) : null}
    </div>
  );
}