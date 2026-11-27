"use client";

import { LogOut } from "lucide-react";
import { useRouter } from "next/navigation";
import { toast } from "sonner";
import { logout } from "@/lib/api/auth";
import { useSession } from "@/lib/auth/session";
import { Avatar, AvatarFallback } from "@/components/ui/avatar";
import { Button } from "@/components/ui/button";
import { SidebarBrand, SidebarNav } from "@/components/layout/sidebar-nav";
import { cn } from "@/lib/utils";

export function AppSidebar({
  collapsed = false,
  className,
}: {
  collapsed?: boolean;
  className?: string;
}) {
  const { data: session } = useSession();
  const router = useRouter();
  const user = session?.user;
  const initials = user?.name
    ?.split(" ")
    .map((n) => n[0])
    .join("")
    .slice(0, 2)
    .toUpperCase() ?? "AS";

  const handleLogout = async () => {
    try {
      await logout();
      toast.success("Signed out");
      router.push("/login");
      router.refresh();
    } catch {
      toast.error("Could not sign out");
    }
  };

  return (
    <aside
      className={cn(
        "hidden lg:flex sticky top-0 h-screen flex-col bg-sidebar text-white shrink-0 transition-[width]",
        collapsed ? "w-[72px]" : "w-[280px]",
        className
      )}
    >
      <div className="shrink-0">
        <SidebarBrand collapsed={collapsed} />
      </div>

      {!collapsed ? (
        <div className="min-h-0 flex-1 overflow-y-auto overscroll-contain px-3">
          <SidebarNav />
        </div>
      ) : (
        <div className="min-h-0 flex-1" />
      )}

      <div className="shrink-0 border-t border-sidebar-secondary bg-sidebar p-4">
        <div className="flex items-center gap-3">
          <Avatar className="h-9 w-9">
            <AvatarFallback>{initials}</AvatarFallback>
          </Avatar>
          {!collapsed ? (
            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-medium text-white">
                {user?.name ?? "Advocate"}
              </p>
              <p className="truncate text-xs text-[#A89F93]">
                {user?.designation ?? "Senior Advocate"}
              </p>
            </div>
          ) : null}
          {!collapsed ? (
            <Button
              variant="ghost"
              size="icon"
              className="text-[#C9C2B8] hover:text-white hover:bg-sidebar-secondary shrink-0"
              onClick={handleLogout}
              aria-label="Logout"
            >
              <LogOut className="h-4 w-4" />
            </Button>
          ) : null}
        </div>
      </div>
    </aside>
  );
}