/** Compact welcome strip — enterprise density (replaces large decorative hero). */
export function HeroBanner({ userName }: { userName?: string }) {
  const name = userName?.split(" ")[0] ?? "Counsel";

  return (
    <div className="rounded-lg border border-border bg-card px-4 py-3 sm:px-5">
      <p className="text-xs font-medium uppercase tracking-wide text-muted">Dashboard</p>
      <h2 className="mt-0.5 text-lg font-semibold text-heading sm:text-xl">
        Good day, {name}
      </h2>
      <p className="mt-0.5 text-sm text-muted">
        Hearings, tasks, and chamber activity at a glance.
      </p>
    </div>
  );
}
