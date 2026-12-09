import { reactive, ref } from 'vue'
import axios from 'axios'
import { defineStore } from 'pinia'
import { tasksApi, type TaskPayload, type TaskQuery } from '@/api/tasks'
import { toApiError, type ApiError } from '@/api/errors'
import type { Paginated, Task, TaskStatus } from '@/types/api'

export type TaskFilters = Required<Omit<TaskQuery, 'page'>>

export const emptyFilters = (): TaskFilters => ({
  status: '',
  priority: '',
  search: '',
  category_id: '',
  sort: '-created_at',
})

/**
 * Liste des tâches : filtres, page courante et résultats.
 * Partagée entre la liste, le panneau de création / modification et le détail,
 * qui la mettent à jour après chaque changement.
 */
export const useTasksStore = defineStore('tasks', () => {
  const filters = reactive<TaskFilters>(emptyFilters())
  const page = ref(1)
  const items = ref<Task[]>([])
  const meta = ref<Paginated<Task>['meta'] | null>(null)
  const loading = ref(false)
  const error = ref<ApiError | null>(null)

  let controller: AbortController | null = null

  async function fetch(): Promise<void> {
    // Une recherche tapée vite lance plusieurs requêtes : seule la dernière compte.
    controller?.abort()
    controller = new AbortController()

    loading.value = true
    error.value = null

    try {
      const result = await tasksApi.list({ ...filters, page: page.value }, controller.signal)
      items.value = result.data
      meta.value = result.meta

      // Page devenue vide (ex. dernière tâche supprimée) : on recule d'une page.
      if (result.data.length === 0 && page.value > 1 && page.value > result.meta.last_page) {
        page.value = result.meta.last_page
        return fetch()
      }
    } catch (e) {
      if (axios.isCancel(e)) return
      error.value = toApiError(e)
    } finally {
      loading.value = false
    }
  }

  /** Remplace une tâche de la liste par sa nouvelle version renvoyée par l'API. */
  function replace(task: Task): void {
    items.value = items.value.map((item) => (item.id === task.id ? task : item))
  }

  async function changeStatus(task: Task, status: TaskStatus): Promise<Task> {
    const updated = await tasksApi.changeStatus(task.id, status)
    replace(updated)
    return updated
  }

  /** Création : la nouvelle tâche apparaît en tête (tri par défaut), on recharge. */
  async function create(payload: TaskPayload): Promise<Task> {
    const task = await tasksApi.create(payload)
    await fetch()
    return task
  }

  async function update(id: number, payload: TaskPayload): Promise<Task> {
    const task = await tasksApi.update(id, payload)
    replace(task)
    return task
  }

  async function remove(id: number): Promise<void> {
    await tasksApi.remove(id)
    await fetch()
  }

  function reset(): void {
    Object.assign(filters, emptyFilters())
    page.value = 1
    items.value = []
    meta.value = null
    error.value = null
  }

  return {
    filters,
    page,
    items,
    meta,
    loading,
    error,
    fetch,
    replace,
    changeStatus,
    create,
    update,
    remove,
    reset,
  }
})
