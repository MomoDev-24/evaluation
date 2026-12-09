import { api } from './client'
import type { Paginated, Resource, Task, TaskComment, TaskPriority, TaskStatus } from '@/types/api'

/** Paramètres de GET /api/tasks (voir docs/03-endpoints.md). */
export interface TaskQuery {
  page?: number
  status?: TaskStatus | ''
  priority?: TaskPriority | ''
  search?: string
  category_id?: number | ''
  sort?: string
}

/** Corps de POST /api/tasks et PUT /api/tasks/{id}. */
export interface TaskPayload {
  title: string
  description: string | null
  due_date: string | null
  priority: TaskPriority
  status?: TaskStatus
  category_id: number | null
  assignee_id: number | null
}

/** Retire les paramètres vides pour garder des URL propres. */
function clean(query: TaskQuery): Record<string, string | number> {
  return Object.fromEntries(
    Object.entries(query).filter(
      ([, value]) => value !== '' && value !== undefined && value !== null,
    ),
  )
}

export const tasksApi = {
  async list(query: TaskQuery, signal?: AbortSignal): Promise<Paginated<Task>> {
    const { data } = await api.get<Paginated<Task>>('/tasks', { params: clean(query), signal })
    return data
  },

  /** Détail d'une tâche, commentaires compris (du plus ancien au plus récent). */
  async get(id: number): Promise<Task> {
    const { data } = await api.get<Resource<Task>>(`/tasks/${id}`)
    return data.data
  },

  async create(payload: TaskPayload): Promise<Task> {
    const { data } = await api.post<Resource<Task>>('/tasks', payload)
    return data.data
  },

  async update(id: number, payload: TaskPayload): Promise<Task> {
    const { data } = await api.put<Resource<Task>>(`/tasks/${id}`, payload)
    return data.data
  },

  async remove(id: number): Promise<void> {
    await api.delete(`/tasks/${id}`)
  },

  async changeStatus(id: number, status: TaskStatus): Promise<Task> {
    const { data } = await api.patch<Resource<Task>>(`/tasks/${id}/status`, { status })
    return data.data
  },

  async addComment(taskId: number, body: string): Promise<TaskComment> {
    const { data } = await api.post<Resource<TaskComment>>(`/tasks/${taskId}/comments`, { body })
    return data.data
  },
}
