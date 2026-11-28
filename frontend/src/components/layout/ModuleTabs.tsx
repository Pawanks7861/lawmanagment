"use client";

import Link from "next/link";
import { useEffect, useRef } from "react";
import { cn } from "@/lib/utils";

export type ModuleTabItem = {
  key: string;
  label: string;
  href?: string;
  count?: number | null;
};

type ModuleTabsProps = {
  items: ModuleTabItem[];
  active: string;
  onChange?: (key: string) => void;
  className?: string;
  "aria-label"?: string;
};

/**
 * Horizontally scrollable underline tabs (Tiwana AppTabs structure; Advocate gold accent).
 */
export function ModuleTabs({
  items,
  active,
  onChange,
  className,
  "aria-label": ariaLabel = "Module sections",
}: ModuleTabsProps) {
  const navRef = useRef<HTMLElement>(null);

  useEffect(() => {
    const nav = navRef.current;
    if (!nav) return;
    const el = nav.querySelector<HTMLElement>('[aria-current="page"]');
    el?.scrollIntoView({ inline: "nearest", block: "nearest", behavior: "smooth" });
  }, [active, items]);

  return (
    <nav
      ref={navRef}
      aria-label={ariaLabel}
      className={cn(
        "module-tabs-scroll -mb-px flex gap-1 overflow-x-auto border-b border-border",
        className
      )}
    >
      {items.map((item) => {
        const isActive = item.key === active;
        const classNames = cn(
          "inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap transition-colors",
          isActive
            ? "border-antique-gold text-heading"
            : "border-transparent text-muted hover:border-border hover:text-heading"
        );

        const content = (
          <>
            {item.label}
            {item.count != null ? (
              <span className="rounded-full bg-warm-secondary px-1.5 py-0.5 text-xs tabular-nums text-muted">
                {item.count}
              </span>
            ) : null}
          </>
        );

        if (item.href) {
          return (
            <Link
              key={item.key}
              href={item.href}
              className={classNames}
              aria-current={isActive ? "page" : undefined}
            >
              {content}
            </Link>
          );
        }

        return (
          <button
            key={item.key}
            type="button"
            className={classNames}
            aria-current={isActive ? "page" : undefined}
            onClick={() => onChange?.(item.key)}
          >
            {content}
          </button>
        );
      })}
    </nav>
  );
}
