import { apiClient } from "./client";
import {
  buildQueryString,
  DEFAULT_PAGE_SIZE,
  emptyPage,
  normalizePaginated,
} from "./query";
import { isNotFound, unwrapData } from "./response";
import type {
  ListParams,
  PaginatedResponse,
  Task,
  TaskInput,
} from "@/types/api";

export { isNotFound as isTasksNotFound };

type TaskApi = Task & { due_date?: string | null };

function normalizeTask(raw: TaskApi): Task {
  return {
    ...raw,
    due_at: raw.due_at ?? raw.due_date ?? null,
  };
}

function toApiPayload(input: TaskInput | Partial<TaskInput>) {
  const { due_at, assignee_id, ...rest } = input;
  return {
    ...rest,
    ...(due_at !== undefined ? { due_date: due_at } : {}),
    ...(assignee_id !== undefined ? { assigned_to: assignee_id } : {}),
  };
}

export async function fetchTasks(
  params: ListParams = {}
): Promise<PaginatedResponse<Task>> {
  const qs = buildQueryString({
    per_page: DEFAULT_PAGE_SIZE,
    ...params,
  });
  try {
    const data = await apiClient<PaginatedResponse<TaskApi> | TaskApi[]>(
      `/api/v1/tasks${qs}`
    );
    const page = normalizePaginated(data);
    return { ...page, data: page.data.map(normalizeTask) };
  } catch (error) {
    if (isNotFound(error)) return emptyPage<Task>();
    throw error;
  }
}

export async function fetchTask(id: number | string): Promise<Task | null> {
  try {
    const payload = await apiClient<TaskApi | { data: TaskApi }>(`/api/v1/tasks/${id}`);
    return normalizeTask(unwrapData(payload));
  } catch (error) {
    if (isNotFound(error)) return null;
    throw error;
  }
}

export async function createTask(input: TaskInput): Promise<Task> {
  const payload = await apiClient<TaskApi | { data: TaskApi }>("/api/v1/tasks", {
    method: "POST",
    body: JSON.stringify(toApiPayload(input)),
  });
  return normalizeTask(unwrapData(payload));
}

export async function updateTask(
  id: number | string,
  input: Partial<TaskInput>
): Promise<Task> {
  const payload = await apiClient<TaskApi | { data: TaskApi }>(`/api/v1/tasks/${id}`, {
    method: "PUT",
    body: JSON.stringify(toApiPayload(input)),
  });
  return normalizeTask(unwrapData(payload));
}

export async function reassignTask(
  id: number | string,
  assignedTo: number
): Promise<Task> {
  const payload = await apiClient<TaskApi | { data: TaskApi }>(`/api/v1/tasks/${id}/reassign`, {
    method: "POST",
    body: JSON.stringify({ assigned_to: assignedTo }),
  });
  return normalizeTask(unwrapData(payload));
}