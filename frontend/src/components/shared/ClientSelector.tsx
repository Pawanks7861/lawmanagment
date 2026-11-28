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
import { fetchClients } from "@/lib/api/clients";
import { useDebounce } from "@/lib/hooks/use-debounce";
import { cn } from "@/lib/utils";
import type { Client } from "@/types/api";

interface ClientSelectorProps {
  value?: number | null;
  onChange: (clientId: number | null, client?: Client) => void;
  disabled?: boolean;
  placeholder?: string;
}

export function ClientSelector({
  value,
  onChange,
  disabled,
  placeholder = "Select client…",
}: ClientSelectorProps) {
  const [open, setOpen] = useState(false);
  const [search, setSearch] = useState("");
  const debouncedSearch = useDebounce(search, 300);

  const { data, isLoading } = useQuery({
    queryKey: ["clients", "selector", debouncedSearch],
    queryFn: () =>
      fetchClients({ search: debouncedSearch, per_page: 20, page: 1 }),
    enabled: open,
  });

  const options = data?.data ?? [];
  const selected = options.find((c) => c.id === value);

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
            {selected?.name ?? (value ? `Client #${value}` : placeholder)}
          </span>
          <ChevronsUpDown className="h-4 w-4 shrink-0 opacity-50" />
        </Button>
      </PopoverTrigger>
      <PopoverContent className="w-[var(--radix-popover-trigger-width)] p-2" align="start">
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Search clients…"
          className="mb-2"
        />
        <ul className="max-h-56 overflow-y-auto space-y-0.5">
          {isLoading ? (
            <li className="px-2 py-2 text-sm text-muted">Loading…</li>
          ) : options.length === 0 ? (
            <li className="px-2 py-2 text-sm text-muted">No clients found</li>
          ) : (
            options.map((client) => (
              <li key={client.id}>
                <button
                  type="button"
                  className={cn(
                    "flex w-full items-center gap-2 rounded-md px-2 py-2 text-left text-sm hover:bg-warm-secondary",
                    value === client.id && "bg-warm-secondary"
                  )}
                  onClick={() => {
                    onChange(client.id, client);
                    setOpen(false);
                  }}
                >
                  <Check
                    className={cn(
                      "h-4 w-4 text-antique-gold",
                      value === client.id ? "opacity-100" : "opacity-0"
                    )}
                  />
                  <span className="truncate">
                    {client.name}
                    {client.client_number ? (
                      <span className="text-muted"> · {client.client_number}</span>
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