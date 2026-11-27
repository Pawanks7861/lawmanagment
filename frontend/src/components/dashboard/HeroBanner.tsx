import { Gavel, Scale } from "lucide-react";

export function HeroBanner({ userName }: { userName?: string }) {
  const name = userName?.split(" ")[0] ?? "Counsel";

  return (
    <div className="relative overflow-hidden rounded-xl border border-[#3D342C] bg-gradient-to-br from-[#211C19] via-[#302720] to-[#211C19] px-6 py-8 md:px-10 md:py-10">
      <div className="pointer-events-none absolute -right-8 top-1/2 -translate-y-1/2 opacity-20">
        <Scale className="h-40 w-40 text-premium-gold md:h-56 md:w-56" />
      </div>
      <div className="pointer-events-none absolute right-24 top-6 opacity-15 hidden md:block">
        <Gavel className="h-24 w-24 text-antique-gold rotate-12" />
      </div>
      <div className="relative z-10 max-w-2xl">
        <p className="text-sm font-medium text-premium-gold">Welcome back</p>
        <h2 className="mt-1 font-serif text-2xl font-semibold text-white md:text-3xl">
          Good day, {name}
        </h2>
        <p className="mt-3 text-sm text-[#C9C2B8] leading-relaxed">
          Your chamber at a glance — hearings, tasks, and matters aligned for
          Delhi High Court and district benches.
        </p>
      </div>
      <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,_rgba(215,174,106,0.15),_transparent_50%)]" />
    </div>
  );
}