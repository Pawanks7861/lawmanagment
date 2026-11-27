"use client";

import { useQuery } from "@tanstack/react-query";
import { Check, ChevronsUpDown } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/ui/button";
import {
  Popover,
  PopoverContent,
  PopoverTrigger,
} from "@/components/ui/popover";
import { Input } from "@/components/ui/input";
import { fetchMatters } from "@/lib/api/matters";
import { useDebounce } from "@/lib/hooks/use-debounce";
import { cn } from "@/lib/utils";
import type { Matter } from "@/types/api";

interface MatterSelectorProps {
  value?: number | null;
  onChange: (matterId: number | null, matter?: Matter) => void;
  disabled?: boolean;
  clientId?: number;
  placeholder?: string;
}

export function MatterSelector({
  value,
  onChange,
  disabled,
  clientId,
  placeholder = "Select matter…",
}: MatterSelectorProps) {
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState("");
  const debouncedSearch = useDebounce(search, 300);

  const { data, isLoading } = useQuery({
    queryKey: ["matters", "selector", debouncedSearch, clientId],
    queryFn: () =>
      fetchMatters({
        search: debouncedSearch,
        per_page: 20,
        page: 1,
        ...(clientId ? { client_id: clientId } : {}),
      }),
    enabled: open,
  });

  const options = data?.data ?? [];
  const selected = options.find((m) => m.id === value);

  return (
    <Popover open={open} onOpenChange={setOpen}>
      <PopoverTrigger asChild>
        <Button
          type="button"
          variant="outline"
          role="combobox"
          disabled={disabled}
          className="w-full justify-between font-normal"
        >
          <span className="truncate">
            {selected?.title ?? (value ? `Matter #${value}` : placeholder)}
          </span>
          <ChevronsUpDown className="h-4 w-4 shrink-0 opacity-50" />
        </Button>
      </PopoverTrigger>
      <PopoverContent className="w-[var(--radix-popover-trigger-width)] p-2" align="start">
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search matters…"
          className="mb-2"
        />
        <ul className="max-h-56 overflow-y-auto space-y-0.5">
          {isLoading ? (
            <li className="px-2 py-2 text-sm text-muted">Loading…</li>
          ) : options.length === 0 ? (
            <li className="px-2 py-2 text-sm text-muted">No matters found</li>
          ) : (
            options.map((matter) => (
              <li key={matter.id}>
                <button
                  type="button"
                  className={cn(
                    "flex w-full items-center gap-2 rounded-md px-2 py-2 text-left text-sm hover:bg-warm-secondary",
                    value === matter.id && "bg-warm-secondary"
                  )}
                  onClick={() => {
                    onChange(matter.id, matter);
                    setOpen(false);
                  }}
                >
                  <Check
                    className={cn(
                      "h-4 w-4 text-antique-gold",
                      value === matter.id ? "opacity-100" : "opacity-0"
                    )}
                  />
                  <span className="truncate">
                    {matter.title}
                    {matter.matter_number ? (
                      <span className="text-muted"> · {matter.matter_number}</span>
                    ) : null}
                  </span>
                </button>
              </li>
            ))
          )}
        </ul>
      </PopoverContent>
    </Popover>
  );
}