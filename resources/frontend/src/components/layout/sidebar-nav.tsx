"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import {
  BarChart3,
  Bell,
  Briefcase,
  CalendarDays,
  ChevronDown,
  FileText,
  Gavel,
  LayoutDashboard,
  Scale,
  Settings,
  Sunrise,
  Sparkles,
  Users,
  Wallet,
} from "lucide-react";
import { cn } from "@/lib/utils";

type NavChild = { href: string; label: string };

type NavItem = {
  href?: string;
  label: string;
  icon: React.ComponentType<{ className?: string }>;
  children?: NavChild[];
};

/** Existing routes only — no placeholders / no duplicate destinations. */
const navItems: NavItem[] = [
  { href: "/dashboard", label: "Dashboard", icon: LayoutDashboard },
  { href: "/clients", label: "Clients", icon: Users },
  {
    label: "Matters / Cases",
    icon: Briefcase,
    children: [
      { href: "/matters", label: "Matters" },
      { href: "/matters/court-cases", label: "Court Cases" },
    ],
  },
  {
    label: "Hearings & Calendar",
    icon: CalendarDays,
    children: [
      { href: "/hearings", label: "All Hearings" },
      { href: "/hearings/calendar", label: "Hearing Calendar" },
      { href: "/my-legal-day", label: "My Legal Day" },
      { href: "/hearings/diary", label: "Daily Court Diary" },
      { href: "/cause-lists", label: "Cause Lists" },
    ],
  },
  {
    label: "Documents",
    icon: FileText,
    children: [
      { href: "/documents", label: "Document Library" },
      { href: "/documents/templates", label: "Templates" },
      { href: "/documents/generated", label: "Generated Drafts" },
      { href: "/documents/ai-drafting", label: "AI Drafting" },
    ],
  },
  {
    label: "Tasks & Deadlines",
    icon: Gavel,
    children: [
      { href: "/tasks", label: "Tasks" },
      { href: "/deadlines", label: "Deadlines" },
    ],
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
      { href: "/team", label: "Team Members" },
      { href: "/team/workload", label: "Workload" },
      { href: "/settings/roles", label: "Roles & Permissions" },
    ],
  },
  { href: "/reports", label: "Reports & Analytics", icon: BarChart3 },
  {
    label: "AI Legal Assistant",
    icon: Sparkles,
    children: [
      { href: "/ai", label: "Assistant" },
      { href: "/ai/research", label: "Legal Research" },
    ],
  },
  { href: "/notifications", label: "Notifications", icon: Bell },
  {
    label: "Settings",
    icon: Settings,
    children: [
      { href: "/settings", label: "General" },
      { href: "/settings/integrations", label: "Integrations" },
      { href: "/settings/courts", label: "Courts" },
      { href: "/settings/ai", label: "AI Configuration" },
    ],
  },
];

function isChildActive(pathname: string, href: string) {
  if (pathname === href) return true;
  if (href === "/matters") {
    return pathname.startsWith("/matters/") && !pathname.startsWith("/matters/court-cases");
  }
  if (href === "/settings") {
    return pathname === "/settings";
  }
  return href !== "/" && pathname.startsWith(`${href}/`);
}

function isGroupActive(pathname: string, children: NavChild[]) {
  return children.some((c) => isChildActive(pathname, c.href) || pathname === c.href || pathname.startsWith(c.href + "/"));
}

export function SidebarNav({
  onNavigate,
  collapsed = false,
}: {
  onNavigate?: () => void;
  collapsed?: boolean;
}) {
  const pathname = usePathname();
  const [expanded, setExpanded] = useState<Record<string, boolean>>({});

  useEffect(() => {
    const next: Record<string, boolean> = {};
    for (const item of navItems) {
      if (item.children && isGroupActive(pathname, item.children)) {
        next[item.label] = true;
      }
    }
    setExpanded((prev) => ({ ...prev, ...next }));
  }, [pathname]);

  const toggle = (label: string) => {
    setExpanded((prev) => ({ ...prev, [label]: !prev[label] }));
  };

  return (
    <nav className="sidebar-scroll space-y-0.5 py-3" aria-label="Main">
      {navItems.map((item) => {
        if (item.children) {
          const open = !!expanded[item.label];
          const childActive = isGroupActive(pathname, item.children);
          return (
            <div key={item.label}>
              <button
                type="button"
                onClick={() => (collapsed ? undefined : toggle(item.label))}
                title={collapsed ? item.label : undefined}
                className={cn(
                  "relative flex w-full items-center rounded-lg py-2 text-sm font-semibold transition-colors",
                  childActive
                    ? "bg-white/10 text-white"
                    : "text-white/80 hover:bg-white/5 hover:text-white",
                  collapsed ? "justify-center px-2" : "gap-3 px-3"
                )}
                aria-expanded={collapsed ? undefined : open}
              >
                <item.icon
                  className={cn("h-[18px] w-[18px] shrink-0", childActive && "text-premium-gold")}
                />
                {!collapsed ? (
                  <>
                    <span className="flex-1 truncate text-left">{item.label}</span>
                    <ChevronDown
                      className={cn(
                        "h-3.5 w-3.5 shrink-0 text-white/50 transition-transform",
                        open && "rotate-180"
                      )}
                    />
                  </>
                ) : null}
              </button>
              {open && !collapsed ? (
                <ul className="mt-0.5 space-y-0.5 pb-1 pl-3">
                  {item.children.map((child) => {
                    const active =
                      pathname === child.href || isChildActive(pathname, child.href);
                    return (
                      <li key={child.href}>
                        <Link
                          href={child.href}
                          onClick={onNavigate}
                          className={cn(
                            "flex items-center rounded-lg px-3 py-1.5 text-sm font-medium transition-colors",
                            active
                              ? "bg-white/10 text-white"
                              : "text-white/65 hover:bg-white/5 hover:text-white"
                          )}
                          aria-current={active ? "page" : undefined}
                        >
                          <span className="truncate">{child.label}</span>
                        </Link>
                      </li>
                    );
                  })}
                </ul>
              ) : null}
            </div>
          );
        }

        const active =
          item.href === "/dashboard"
            ? pathname === "/dashboard"
            : !!item.href &&
              (pathname === item.href || pathname.startsWith(`${item.href}/`));

        return (
          <Link
            key={item.label}
            href={item.href!}
            onClick={onNavigate}
            title={collapsed ? item.label : undefined}
            className={cn(
              "relative flex items-center rounded-lg py-2 text-sm font-medium transition-colors",
              active
                ? "bg-white/10 text-white"
                : "text-white/70 hover:bg-white/5 hover:text-white",
              collapsed ? "justify-center px-2" : "gap-3 px-3"
            )}
            aria-current={active ? "page" : undefined}
          >
            <item.icon
              className={cn("h-[18px] w-[18px] shrink-0", active && "text-premium-gold")}
            />
            {!collapsed ? <span className="truncate">{item.label}</span> : null}
          </Link>
        );
      })}
    </nav>
  );
}

export function SidebarBrand({ collapsed }: { collapsed?: boolean }) {
  return (
    <div
      className={cn(
        "flex h-14 shrink-0 items-center gap-2 border-b border-white/10 px-4",
        collapsed && "justify-center px-2"
      )}
    >
      <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-antique-gold/20 ring-1 ring-antique-gold/40">
        <Scale className="h-4 w-4 text-premium-gold" />
      </div>
      {!collapsed ? (
        <div className="min-w-0">
          <p className="truncate text-[13px] font-bold leading-tight tracking-tight text-white">
            Advocate Suite
          </p>
          <p className="truncate text-[10px] text-white/55">Practice · Manage · Grow</p>
        </div>
      ) : null}
    </div>
  );
}

/** @deprecated Quick access promo removed for enterprise density — kept export for safety */
export function SidebarQuickAccess() {
  return null;
}
