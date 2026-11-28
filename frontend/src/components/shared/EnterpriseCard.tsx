import { cn } from "@/lib/utils";

type EnterpriseCardProps = {
  title?: React.ReactNode;
  subtitle?: React.ReactNode;
  actions?: React.ReactNode;
  footer?: React.ReactNode;
  children: React.ReactNode;
  className?: string;
  contentClassName?: string;
};

/** Compact white card with header actions — enterprise density. */
export function EnterpriseCard({
  title,
  subtitle,
  actions,
  footer,
  children,
  className,
  contentClassName,
}: EnterpriseCardProps) {
  return (
    <section
      className={cn(
        "rounded-lg border border-border bg-card text-body shadow-none",
        className
      )}
    >
      {title || actions || subtitle ? (
        <header className="flex flex-wrap items-start justify-between gap-3 border-b border-border px-4 py-3 sm:px-5">
          <div className="min-w-0">
            {title ? (
              <h2 className="text-sm font-semibold text-heading sm:text-base">{title}</h2>
            ) : null}
            {subtitle ? <p className="mt-0.5 text-xs text-muted">{subtitle}</p> : null}
          </div>
          {actions ? <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div> : null}
        </header>
      ) : null}
      <div className={cn("px-4 py-4 sm:px-5", contentClassName)}>{children}</div>
      {footer ? (
        <footer className="border-t border-border px-4 py-3 sm:px-5">{footer}</footer>
      ) : null}
    </section>
  );
}
