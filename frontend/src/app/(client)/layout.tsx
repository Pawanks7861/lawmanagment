import { ClientPortalAuthGuard } from "@/components/layout/ClientPortalAuthGuard";
import { PortalSidebar } from "@/components/layout/PortalSidebar";

export default function ClientPortalLayout({ children }: { children: React.ReactNode }) {
  return (
    <ClientPortalAuthGuard>
      <div className="flex min-h-screen bg-page-bg">
        <PortalSidebar />
        <main className="flex-1 overflow-x-hidden p-4 md:p-6 lg:p-8">{children}</main>
      </div>
    </ClientPortalAuthGuard>
  );
}