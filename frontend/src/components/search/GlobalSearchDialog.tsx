"use client";

import { useQuery } from "@tanstack/react-query";
import { useRouter } from "next/navigation";
import { useEffect, useMemo, useState } from "react";
import { Search } from "lucide-react";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { useDebounce } from "@/lib/hooks/use-debounce";
import { fallbackSearchSuggestions, globalSearch } from "@/lib/api/search";

interface GlobalSearchDialogProps {
  open: boolean;
  onOpenChange: (open: boolean) => void;
}

type RecentItem = { type: string; id: number; label: string; href: string };

const RECENT_KEY = "advocate-suite-recent-search";

function readRecent(): RecentItem[] {
  if (typeof window === "undefined") return [];
  try {
    const raw = window.sessionStorage.getItem(RECENT_KEY);
    return raw ? (JSON.parse(raw) as RecentItem[]) : [];
  } catch {
    return [];
  }
}

function pushRecent(item: RecentItem) {
  if (typeof window === "undefined") return;
  const next = [item, ...readRecent().filter((r) => !(r.type === item.type && r.id === item.id))].slice(0, 8);
  window.sessionStorage.setItem(RECENT_KEY, JSON.stringify(next));
}

export function GlobalSearchDialog({ open, onOpenChange }: GlobalSearchDialogProps) {
  const router = useRouter();
  const [query, setQuery] = useState("");
  const [recent, setRecent] = useState<RecentItem[]>([]);
  const debounced = useDebounce(query, 300);

  const { data: results, isFetching } = useQuery({
    queryKey: ["global-search", debounced],
    queryFn: async () => {
      if (!debounced.trim()) return [];
      const api = await globalSearch(debounced);
      if (api === null) return fallbackSearchSuggestions(debounced);
      return api;
    },
    enabled: open && debounced.trim().length > 0,
  });

  useEffect(() => {
    if (!open) setQuery("");
    else setRecent(readRecent());
  }, [open]);

  useEffect(() => {
    const handler = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        onOpenChange(true);
      }
    };
    window.addEventListener("keydown", handler);
    return () => window.removeEventListener("keydown", handler);
  }, [onOpenChange]);

  const items = debounced.trim() ? (results ?? []) : [];
  const categories = useMemo(() => {
    const map = new Map<string, typeof items>();
    for (const item of items) {
      const list = map.get(item.type) ?? [];
      list.push(item);
      map.set(item.type, list);
    }
    return Array.from(map.entries());
  }, [items]);

  const go = (href: string, item?: RecentItem) => {
    if (item) {
      pushRecent(item);
      setRecent(readRecent());
    }
    onOpenChange(false);
    router.push(href);
  };

  return (
    <Dialog open={open} onOpenChange={onOpenChange}>
      <DialogContent className="gap-4 sm:max-w-lg">
        <DialogHeader>
          <DialogTitle>Search</DialogTitle>
          <DialogDescription>
            Authorized clients, matters, court cases, CNR, documents, tasks, and hearings
          </DialogDescription>
        </DialogHeader>
        <div className="relative">
          <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
          <Input
            autoFocus
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Type to search… (Ctrl+K)"
            className="pl-9"
          />
        </div>
        <ul className="max-h-72 space-y-1 overflow-y-auto">
          {!debounced.trim() && recent.length > 0 ? (
            <>
              <li className="px-2 py-1 text-[11px] uppercase tracking-wide text-muted">Recent</li>
              {recent.map((item) => (
                <li key={`recent-${item.type}-${item.id}`}>
                  <button
                    type="button"
                    className="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-warm-secondary"
                    onClick={() => go(item.href, item)}
                  >
                    <span className="font-medium text-heading">{item.label}</span>
                    <span className="ml-2 text-xs capitalize text-muted">{item.type}</span>
                  </button>
                </li>
              ))}
            </>
          ) : null}

          {isFetching ? <li className="px-2 py-2 text-sm text-muted">Searching…</li> : null}

          {categories.map(([type, list]) => (
            <li key={type} className="space-y-1">
              <div className="px-2 py-1 text-[11px] uppercase tracking-wide text-muted">{type}</div>
              <ul>
                {list.map((item, index) => {
                  const href =
                    item.href ??
                    (item.type === "clients"
                      ? `/clients/${item.id}`
                      : item.type === "matters"
                        ? `/matters/${item.id}`
                        : item.type === "documents"
                          ? `/documents/${item.id}`
                          : item.type === "hearings"
                            ? `/hearings/${item.id}`
                            : item.type === "tasks"
                              ? `/tasks/${item.id}`
                              : "/dashboard");
                  return (
                    <li key={`${item.type}-${item.id}-${index}`}>
                      <button
                        type="button"
                        className="w-full rounded-md px-3 py-2 text-left text-sm hover:bg-warm-secondary"
                        onClick={() =>
                          go(href, {
                            type: item.type,
                            id: item.id,
                            label: item.label,
                            href,
                          })
                        }
                      >
                        <span className="font-medium text-heading">{item.label}</span>
                      </button>
                    </li>
                  );
                })}
              </ul>
            </li>
          ))}

          {!isFetching && debounced.trim() && items.length === 0 ? (
            <li className="px-2 py-6 text-center text-sm text-muted">
              No authorized matches. Try another number, CNR, or client name.
            </li>
          ) : null}

          {!debounced.trim() && recent.length === 0 ? (
            <li className="px-2 py-6 text-center text-sm text-muted">
              Start typing to search authorized chamber records.
            </li>
          ) : null}
        </ul>
      </DialogContent>
    </Dialog>
  );
}
