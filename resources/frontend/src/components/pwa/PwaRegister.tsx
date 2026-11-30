"use client";

import { useEffect, useState } from "react";

export function PwaRegister() {
  const [online, setOnline] = useState(true);

  useEffect(() => {
    const sync = () => setOnline(navigator.onLine);
    sync();
    window.addEventListener("online", sync);
    window.addEventListener("offline", sync);

    if ("serviceWorker" in navigator) {
      navigator.serviceWorker.register("/sw.js").catch(() => {
        /* installable shell is optional */
      });
    }

    return () => {
      window.removeEventListener("online", sync);
      window.removeEventListener("offline", sync);
    };
  }, []);

  if (online) return null;

  return (
    <div
      role="status"
      data-testid="offline-banner"
      className="fixed bottom-16 left-1/2 z-50 -translate-x-1/2 rounded-full border border-border bg-card px-4 py-2 text-xs text-heading shadow-md lg:bottom-4"
    >
      Offline — sensitive case actions stay online-only until you reconnect.
    </div>
  );
}
