"use client";

import { Search } from "lucide-react";
import { useEffect, useState } from "react";
import { Input } from "@/components/ui/input";
import { useDebounce } from "@/lib/hooks/use-debounce";
import { cn } from "@/lib/utils";

interface SearchToolbarProps {
  value?: string;
  defaultValue?: string;
  onValueChange?: (value: string) => void;
  onDebouncedSearch?: (value: string) => void;
  debounceMs?: number;
  placeholder?: string;
  className?: string;
  children?: React.ReactNode;
}

export function SearchToolbar({
  value: controlledValue,
  defaultValue = "",
  onValueChange,
  onDebouncedSearch,
  debounceMs = 350,
  placeholder = "Search…",
  className,
  children,
}: SearchToolbarProps) {
  const [internal, setInternal] = useState(defaultValue);
  const value = controlledValue ?? internal;
  const debounced = useDebounce(value, debounceMs);

  useEffect(() => {
    onDebouncedSearch?.(debounced);
  }, [debounced, onDebouncedSearch]);

  const setValue = (next: string) => {
    if (controlledValue === undefined) setInternal(next);
    onValueChange?.(next);
  };

  return (
    <div
      className={cn(
        "flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center",
        className
      )}
    >
      <div className="relative min-w-[200px] flex-1 sm:max-w-sm">
        <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
        <Input
          value={value}
          onChange={(e) => setValue(e.target.value)}
          placeholder={placeholder}
          className="pl-9 bg-card"
        />
      </div>
      {children ? (
        <div className="flex flex-wrap items-center gap-2">{children}</div>
      ) : null}
    </div>
  );
}