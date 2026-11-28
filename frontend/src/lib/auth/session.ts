import { useQuery } from "@tanstack/react-query";
import { fetchMe } from "@/lib/api/auth";
import { ApiError } from "@/lib/api/client";
import type { AuthMeResponse } from "@/types/auth";

export const sessionQueryKey = ["auth", "me"] as const;

export function useSession() {
  return useQuery<AuthMeResponse | null, Error>({
    queryKey: sessionQueryKey,
    queryFn: async () => {
      try {
        return await fetchMe();
      } catch (error) {
        if (error instanceof ApiError && error.status === 401) {
          return null;
        }
        throw error;
      }
    },
    retry: false,
    staleTime: 5 * 60 * 1000,
  });
}