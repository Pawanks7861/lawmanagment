import Link from "next/link";
import { cn } from "@/lib/utils";

type Tone = "info" | "warning" | "danger" | "success";

const tones: Record<Tone, string> = {
  info: "border-border bg-warm-secondary/60 text-body",
  warning: "border-amber-200 bg-amber-50 text-amber-950",
  danger: "border-red-200 bg-red-50 text-red-900",
  success: "border-emerald-200 bg-emerald-50 text-emerald-900",
};

type AlertBannerProps = {
  children: React.ReactNode;
  tone?: Tone;
  actionHref?: string;
  actionLabel?: string;
  className?: string;
};

/** Compact inline operational banner (Tiwana 2FA-style presentation). */
export function AlertBanner({
  children,
  tone = "warning",
  actionHref,
  actionLabel,
  className,
}: AlertBannerProps) {
  return (
    <div
      role="status"
      className={cn(
        "mb-4 rounded-lg border px-4 py-3 text-sm",
        tones[tone],
        className
      )}
    >
      <span>{children}</span>
      {actionHref && actionLabel ? (
        <>
          {" "}
          <Link href={actionHref} className="font-semibold underline underline-offset-2">
            {actionLabel}
          </Link>
        </>
      ) : null}
    </div>
  );
}
