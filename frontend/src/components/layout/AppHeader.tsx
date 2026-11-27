"use client";

import { useState } from "react";
import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import { Bell, CalendarDays, Menu, Search, Settings } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Sheet, SheetContent, SheetTrigger } from "@/components/ui/sheet";
import { SidebarBrand, SidebarNav } from "@/components/layout/sidebar-nav";
import { GlobalSearchDialog } from "@/components/search/GlobalSearchDialog";
import { fetchUnreadNotificationCount } from "@/lib/api/notifications";
import { ApiError } from "@/lib/api/client";

export function AppHeader() {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);

  const { data: unreadCount } = useQuery({
    queryKey: ["notifications-unread"],
    queryFn: fetchUnreadNotificationCount,
    staleTime: 60_000,
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const showDot = unreadCount === undefined ? true : unreadCount > 0;
  const badgeLabel =
    unreadCount != null && unreadCount > 0 ? String(unreadCount) : null;

  return (
    <header className="sticky top-0 z-40 flex h-16 items-center gap-3 border-b border-border bg-card/95 px-4 backdrop-blur supports-[backdrop-filter]:bg-card/80 lg:px-6">
      <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
        <SheetTrigger asChild>
          <Button variant="ghost" size="icon" className="lg:hidden">
            <Menu className="h-5 w-5" />
            <span className="sr-only">Open menu</span>
          </Button>
        </SheetTrigger>
        <SheetContent side="left" className="flex h-full flex-col p-0 text-white">
          <div className="shrink-0">
            <SidebarBrand />
          </div>
          <div className="min-h-0 flex-1 overflow-y-auto px-3">
            <SidebarNav onNavigate={() => setMobileOpen(false)} />
          </div>
        </SheetContent>
      </Sheet>

      <button
        type="button"
        className="relative hidden max-w-xl flex-1 md:block"
        onClick={() => setSearchOpen(true)}
      >
        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
        <Input
          readOnly
          placeholder="Search clients, matters, documents… (Ctrl+K)"
          className="pointer-events-none pl-9 bg-warm-secondary/50 border-transparent focus-visible:bg-card"
        />
      </button>
      <Button
        variant="ghost"
        size="icon"
        className="md:hidden"
        onClick={() => setSearchOpen(true)}
        aria-label="Search"
      >
        <Search className="h-5 w-5" />
      </Button>
      <GlobalSearchDialog open={searchOpen} onOpenChange={setSearchOpen} />

      <div className="flex items-center gap-1 sm:gap-2 ml-auto">
        <Button variant="ghost" size="icon" className="relative" asChild>
          <Link href="/notifications" aria-label="Notifications">
            <Bell className="h-5 w-5" />
            {showDot ? (
              badgeLabel ? (
                <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-antique-gold px-1 text-[10px] font-medium text-card">
                  {badgeLabel}
                </span>
              ) : (
                <span className="absolute right-1.5 top-1.5 h-2 w-2 rounded-full bg-antique-gold" />
              )
            ) : null}
          </Link>
        </Button>
        <Button variant="ghost" size="icon" className="hidden sm:inline-flex" asChild>
          <Link href="/hearings/calendar" aria-label="Calendar">
            <CalendarDays className="h-5 w-5" />
          </Link>
        </Button>
        <Badge
          variant="secondary"
          className="hidden sm:flex items-center gap-1 px-3 py-1.5 text-xs font-normal border border-border"
        >
          Delhi High Court
        </Badge>
        <Button variant="ghost" size="icon" asChild>
          <a href="/settings" aria-label="Settings">
            <Settings className="h-5 w-5" />
          </a>
        </Button>
      </div>
    </header>
  );
}