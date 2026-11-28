"use client";

import * as SheetPrimitive from "@radix-ui/react-dialog";
import { X } from "lucide-react";
import { cn } from "@/lib/utils";

interface FormDrawerProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  title: string;
  description?: string;
  children: React.ReactNode;
  footer?: React.ReactNode;
  className?: string;
}

export function FormDrawer({
  open,
  onOpenChange,
  title,
  description,
  children,
  footer,
  className,
}: FormDrawerProps) {
  return (
    <SheetPrimitive.Root open={open} onOpenChange={onOpenChange}>
      <SheetPrimitive.Portal>
        <SheetPrimitive.Overlay className="fixed inset-0 z-50 bg-black/50" />
        <SheetPrimitive.Content
          className={cn(
            "fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col border-l border-border bg-card shadow-lg sm:max-w-lg",
            className
          )}
        >
          <div className="flex items-start justify-between border-b border-border px-6 py-4">
            <div>
              <SheetPrimitive.Title className="text-lg font-semibold text-heading">
                {title}
              </SheetPrimitive.Title>
              {description ? (
                <SheetPrimitive.Description className="mt-1 text-sm text-muted">
                  {description}
                </SheetPrimitive.Description>
              ) : null}
            </div>
            <SheetPrimitive.Close className="rounded-md p-1 text-muted hover:bg-warm-secondary hover:text-heading">
              <X className="h-4 w-4" />
              <span className="sr-only">Close</span>
            </SheetPrimitive.Close>
          </div>
          <div className="flex-1 overflow-y-auto px-6 py-4">{children}</div>
          {footer ? (
            <div className="border-t border-border px-6 py-4">{footer}</div>
          ) : null}
        </SheetPrimitive.Content>
      </SheetPrimitive.Portal>
    </SheetPrimitive.Root>
  );
}