"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import { SidebarBrand, SidebarNav } from "@/components/layout/sidebar-nav";
import { useShell } from "@/components/layout/shell-context";
import { cn } from "@/lib/utils";

export function AppSidebar({ className }: { className?: string }) {
  const { collapsed, toggleCollapsed } = useShell();

  return (
    <aside
      data-tour="sidebar"
      className={cn(
        "fixed inset-y-0 left-0 z-50 hidden flex-col bg-sidebar text-white transition-[width] duration-200 ease-out lg:flex",
        collapsed ? "w-[4.5rem]" : "w-64",
        className
      )}
    >
      <SidebarBrand collapsed={collapsed} />

      <div className="sidebar-scroll min-h-0 flex-1 overflow-x-hidden overflow-y-auto px-2">
        <SidebarNav collapsed={collapsed} />
      </div>

      <div className="hidden shrink-0 border-t border-white/10 p-2 lg:block">
        <button
          type="button"
          onClick={toggleCollapsed}
          className={cn(
            "flex w-full items-center rounded-lg px-3 py-2 text-sm font-medium text-white/70 transition hover:bg-white/5 hover:text-white",
            collapsed ? "justify-center px-2" : "gap-3"
          )}
          aria-label={collapsed ? "Expand sidebar" : "Collapse sidebar"}
          aria-expanded={!collapsed}
          title={collapsed ? "Expand sidebar" : "Collapse sidebar"}
        >
          {collapsed ? (
            <ChevronRight className="h-[18px] w-[18px]" />
          ) : (
            <ChevronLeft className="h-[18px] w-[18px]" />
          )}
          {!collapsed ? <span>Collapse</span> : <span className="sr-only">Expand</span>}
        </button>
      </div>
    </aside>
  );
}
