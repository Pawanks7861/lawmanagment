"use client";

import { AppHeader } from "@/components/layout/AppHeader";
import { AppSidebar } from "@/components/layout/AppSidebar";
import { ChamberAuthGuard } from "@/components/layout/ChamberAuthGuard";
import { MobileBottomNav } from "@/components/layout/MobileBottomNav";
import { ShellProvider, useShell } from "@/components/layout/shell-context";
import { PwaRegister } from "@/components/pwa/PwaRegister";
import { cn } from "@/lib/utils";

function ChamberShell({ children }: { children: React.ReactNode }) {
  const { collapsed } = useShell();

  return (
    <div className="min-h-screen bg-page-bg">
      <AppSidebar />
      <div
        className={cn(
          "flex min-h-screen flex-col transition-[padding] duration-200 ease-out",
          collapsed ? "lg:pl-[4.5rem]" : "lg:pl-64"
        )}
      >
        <AppHeader />
        <main
          data-tour="main-content"
          className="relative mx-auto w-full max-w-7xl flex-1 overflow-x-hidden px-3 py-5 pb-24 sm:px-6 sm:py-6 lg:pb-6"
        >
          {children}
        </main>
        <MobileBottomNav />
        <PwaRegister />
      </div>
    </div>
  );
}

export default function ChamberLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <ChamberAuthGuard>
      <ShellProvider>
        <ChamberShell>{children}</ChamberShell>
      </ShellProvider>
    </ChamberAuthGuard>
  );
}
