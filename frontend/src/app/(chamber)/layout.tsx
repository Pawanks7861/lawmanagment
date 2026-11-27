import { AppHeader } from "@/components/layout/AppHeader";
import { AppSidebar } from "@/components/layout/AppSidebar";
import { ChamberAuthGuard } from "@/components/layout/ChamberAuthGuard";
import { MobileBottomNav } from "@/components/layout/MobileBottomNav";
import { PwaRegister } from "@/components/pwa/PwaRegister";

export default function ChamberLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return (
    <ChamberAuthGuard>
      <div className="flex min-h-screen bg-page-bg">
        <AppSidebar />
        <div className="flex min-h-screen flex-1 flex-col min-w-0">
          <AppHeader />
          <main className="flex-1 overflow-x-hidden p-4 pb-24 md:p-6 lg:p-8 lg:pb-8">
            {children}
          </main>
          <MobileBottomNav />
          <PwaRegister />
        </div>
      </div>
    </ChamberAuthGuard>
  );
}