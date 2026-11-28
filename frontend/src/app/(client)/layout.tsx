import { ClientPortalAuthGuard } from "@/components/layout/ClientPortalAuthGuard";
import { PortalSidebar } from "@/components/layout/PortalSidebar";

export default function ClientPortalLayout({ children }: { children: React.ReactNode }) {
  return (
    <ClientPortalAuthGuard>
      <div className="min-h-screen bg-page-bg">
        <PortalSidebar />
        <div className="lg:pl-64">
          <main className="mx-auto w-full max-w-7xl overflow-x-hidden px-3 py-5 sm:px-6 sm:py-6">
            {children}
          </main>
        </div>
      </div>
    </ClientPortalAuthGuard>
  );
}
