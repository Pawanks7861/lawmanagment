import Link from "next/link";
import { cn } from "@/lib/utils";

export type BreadcrumbItem = {
  label: string;
  href?: string;
};

interface PageHeaderProps {
  title: string;
  description?: React.ReactNode;
  /** Meta line under title (reference · court · etc.) */
  meta?: React.ReactNode;
  breadcrumbs?: BreadcrumbItem[];
  status?: React.ReactNode;
  action?: React.ReactNode;
  tabs?: React.ReactNode;
  className?: string;
  /** When true, renders as a bordered white block like Tiwana project header */
  elevated?: boolean;
}

export function PageHeader({
  title,
  description,
  meta,
  breadcrumbs,
  status,
  action,
  tabs,
  className,
  elevated = false,
}: PageHeaderProps) {
  const body = (
    <>
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          {breadcrumbs?.length ? (
            <nav aria-label="Breadcrumb" className="flex flex-wrap items-center gap-1.5 text-xs font-medium text-muted">
              {breadcrumbs.map((crumb, index) => (
                <span key={`${crumb.label}-${index}`} className="inline-flex items-center gap-1.5">
                  {index > 0 ? <span className="text-border">/</span> : null}
                  {crumb.href ? (
                    <Link href={crumb.href} className="hover:text-heading">
                      {crumb.label}
                    </Link>
                  ) : (
                    <span className="text-heading">{crumb.label}</span>
                  )}
                </span>
              ))}
            </nav>
          ) : null}

          <div className={cn("flex flex-wrap items-center gap-2", breadcrumbs?.length ? "mt-0.5" : null)}>
            <h1 className="truncate text-lg font-semibold tracking-tight text-heading sm:text-xl">
              {title}
            </h1>
            {status}
          </div>

          {meta ? <p className="mt-0.5 text-xs text-muted">{meta}</p> : null}
          {!meta && description ? (
            <div className="mt-0.5 text-sm text-muted">{description}</div>
          ) : null}
          {meta && description ? (
            <div className="mt-1 text-sm text-muted">{description}</div>
          ) : null}
        </div>

        {action ? <div className="flex shrink-0 flex-wrap items-center gap-2">{action}</div> : null}
      </div>

      {tabs ? <div className="mt-3">{tabs}</div> : null}
    </>
  );

  if (elevated) {
    return (
      <div className={cn("-mx-3 border-b border-border bg-card sm:-mx-6", className)}>
        <div className="px-3 pt-4 sm:px-6">{body}</div>
      </div>
    );
  }

  return <div className={cn("mb-5", className)}>{body}</div>;
}
