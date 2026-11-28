"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import {
  Bell,
  Building2,
  CalendarDays,
  LogOut,
  Menu,
  Search,
  Settings,
  User,
} from "lucide-react";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Sheet, SheetContent, SheetTrigger } from "@/components/ui/sheet";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { SidebarBrand, SidebarNav } from "@/components/layout/sidebar-nav";
import { GlobalSearchDialog } from "@/components/search/GlobalSearchDialog";
import { fetchUnreadNotificationCount } from "@/lib/api/notifications";
import { logout } from "@/lib/api/auth";
import { ApiError } from "@/lib/api/client";
import { sessionQueryKey, useSession } from "@/lib/auth/session";

function chamberLabel(chamber: Record<string, unknown> | null | undefined) {
  if (!chamber) return null;
  const name = chamber.name ?? chamber.title ?? chamber.slug;
  return typeof name === "string" && name.trim() ? name : null;
}

export function AppHeader() {
  const [mobileOpen, setMobileOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const { data: session } = useSession();
  const router = useRouter();
  const queryClient = useQueryClient();
  const user = session?.user;
  const chamberName = chamberLabel(session?.current_chamber);

  const { data: unreadCount } = useQuery({
    queryKey: ["notifications-unread"],
    queryFn: fetchUnreadNotificationCount,
    staleTime: 60_000,
    retry: (count, err) => !(err instanceof ApiError && err.status === 401) && count < 1,
  });

  const badgeLabel =
    unreadCount != null && unreadCount > 0
      ? unreadCount > 99
        ? "99+"
        : String(unreadCount)
      : null;

  const initials =
    user?.name
      ?.split(" ")
      .map((n) => n[0])
      .join("")
      .slice(0, 2)
      .toUpperCase() ?? "AS";

  const handleLogout = async () => {
    try {
      await logout();
      queryClient.setQueryData(sessionQueryKey, null);
      await queryClient.clear();
      toast.success("Signed out");
      router.replace("/login");
    } catch {
      toast.error("Could not sign out");
    }
  };

  return (
    <header className="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-border bg-card/95 px-3 backdrop-blur supports-[backdrop-filter]:bg-card/80 sm:gap-3 sm:px-6">
      <Sheet open={mobileOpen} onOpenChange={setMobileOpen}>
        <SheetTrigger asChild>
          <Button variant="ghost" size="icon" className="h-9 w-9 lg:hidden">
            <Menu className="h-5 w-5" />
            <span className="sr-only">Open menu</span>
          </Button>
        </SheetTrigger>
        <SheetContent side="left" className="flex h-full w-72 flex-col border-0 bg-sidebar p-0 text-white">
          <SidebarBrand />
          <div className="sidebar-scroll min-h-0 flex-1 overflow-y-auto px-2">
            <SidebarNav onNavigate={() => setMobileOpen(false)} />
          </div>
        </SheetContent>
      </Sheet>

      <div className="min-w-0 flex-1">
        {chamberName ? (
          <div className="flex min-w-0 items-center gap-2 text-sm">
            <Building2 className="hidden h-4 w-4 shrink-0 text-muted sm:block" />
            <div className="min-w-0">
              <p className="truncate font-medium text-heading">{chamberName}</p>
              <p className="hidden truncate text-[11px] text-muted sm:block">Active chamber</p>
            </div>
          </div>
        ) : (
          <p className="truncate text-sm font-medium text-heading">Advocate Suite</p>
        )}
      </div>

      <button
        type="button"
        className="relative hidden max-w-md flex-1 md:block lg:max-w-lg"
        onClick={() => setSearchOpen(true)}
      >
        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
        <Input
          readOnly
          placeholder="Search clients, matters, documents… (Ctrl+K)"
          className="pointer-events-none h-9 border-border bg-warm-secondary/40 pl-9 text-sm focus-visible:bg-card"
        />
      </button>
      <Button
        variant="ghost"
        size="icon"
        className="h-9 w-9 md:hidden"
        onClick={() => setSearchOpen(true)}
        aria-label="Search"
      >
        <Search className="h-5 w-5" />
      </Button>
      <GlobalSearchDialog open={searchOpen} onOpenChange={setSearchOpen} />

      <div className="flex items-center gap-0.5 sm:gap-1">
        <Button variant="ghost" size="icon" className="relative h-9 w-9" asChild>
          <Link href="/notifications" aria-label="Notifications">
            <Bell className="h-5 w-5 text-muted" />
            {badgeLabel ? (
              <span className="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-antique-gold px-1 text-[10px] font-bold text-white">
                {badgeLabel}
              </span>
            ) : null}
          </Link>
        </Button>
        <Button variant="ghost" size="icon" className="hidden h-9 w-9 sm:inline-flex" asChild>
          <Link href="/hearings/calendar" aria-label="Calendar">
            <CalendarDays className="h-5 w-5 text-muted" />
          </Link>
        </Button>

        <DropdownMenu>
          <DropdownMenuTrigger asChild>
            <button
              type="button"
              className="ml-1 flex items-center gap-2 rounded-full p-0.5 hover:bg-warm-secondary sm:pr-2"
              aria-label="Account menu"
            >
              <Avatar className="h-8 w-8">
                <AvatarFallback className="bg-antique-gold text-xs font-semibold text-white">
                  {initials}
                </AvatarFallback>
              </Avatar>
              <span className="hidden max-w-32 truncate text-sm font-medium text-heading sm:block">
                {user?.name ?? "Account"}
              </span>
            </button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" className="w-60">
            <DropdownMenuLabel className="font-normal">
              <p className="truncate text-sm font-medium text-heading">{user?.name}</p>
              <p className="truncate text-xs text-muted">{user?.email}</p>
            </DropdownMenuLabel>
            <DropdownMenuSeparator />
            <DropdownMenuItem asChild>
              <Link href="/settings">
                <User className="h-4 w-4" />
                Profile & settings
              </Link>
            </DropdownMenuItem>
            <DropdownMenuItem asChild>
              <Link href="/settings/integrations">
                <Settings className="h-4 w-4" />
                Integrations
              </Link>
            </DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem onClick={handleLogout}>
              <LogOut className="h-4 w-4" />
              Log out
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </div>
    </header>
  );
}
