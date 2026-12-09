<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery } from 'vue-router'
import { CircleAlert, Plus, RotateCw, SearchX } from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import TaskFilterMenu from '@/components/tasks/TaskFilterMenu.vue'
import TaskFormPanel from '@/components/tasks/TaskFormPanel.vue'
import TaskStatusTabs from '@/components/tasks/TaskStatusTabs.vue'
import TaskTable from '@/components/tasks/TaskTable.vue'
import { toApiError } from '@/api/errors'
import { PRIORITIES, STATUSES, statusMeta } from '@/constants/tasks'
import { useReferenceStore } from '@/stores/reference'
import { emptyFilters, useTasksStore } from '@/stores/tasks'
import { useToastStore } from '@/stores/toasts'
import type { Task, TaskPriority, TaskStatus } from '@/types/api'

const tasks = useTasksStore()
const reference = useReferenceStore()
const toasts = useToastStore()
const route = useRoute()
const router = useRouter()

const savingId = ref<number | null>(null)

// Panneau de création / modification : editedTask = null pour une création.
const formOpen = ref(false)
const editedTask = ref<Task | null>(null)

// Suppression : tâche en attente de confirmation.
const taskToDelete = ref<Task | null>(null)
const confirmDeleteOpen = ref(false)
const deleting = ref(false)

const hasActiveFilters = computed(
  () =>
    tasks.filters.status !== '' ||
    tasks.filters.priority !== '' ||
    tasks.filters.search !== '' ||
    tasks.filters.category_id !== '',
)

// --- Filtres <-> URL : la liste filtrée peut être rechargée ou partagée ---

function readQuery(query: LocationQuery): void {
  const text = (key: string) => (typeof query[key] === 'string' ? (query[key] as string) : '')
  const status = text('status') as TaskStatus
  const priority = text('priority') as TaskPriority
  const category = Number(text('category'))
  const page = Number(text('page'))

  Object.assign(tasks.filters, {
    status: STATUSES.some((s) => s.value === status) ? status : '',
    priority: PRIORITIES.some((p) => p.value === priority) ? priority : '',
    search: text('search'),
    category_id: Number.isInteger(category) && category > 0 ? category : '',
    sort: text('sort') || emptyFilters().sort,
  })
  tasks.page = Number.isInteger(page) && page > 0 ? page : 1
}

function writeQuery(): void {
  const { status, priority, search, category_id, sort } = tasks.filters
  const query: Record<string, string> = {}
  if (status) query.status = status
  if (priority) query.priority = priority
  if (search) query.search = search
  if (category_id) query.category = String(category_id)
  if (sort !== emptyFilters().sort) query.sort = sort
  if (tasks.page > 1) query.page = String(tasks.page)
  router.replace({ query })
}

// Un changement de filtre ramène à la première page…
watch(
  () => ({ ...tasks.filters }),
  () => (tasks.page = 1),
)

// …puis la liste est rechargée (une seule fois, même si filtre et page changent ensemble).
watch(
  () => [JSON.stringify(tasks.filters), tasks.page],
  () => {
    writeQuery()
    tasks.fetch()
  },
)

onMounted(() => {
  readQuery(route.query)
  tasks.fetch()
  reference.load().catch(() => toasts.error('Impossible de charger les catégories.'))
})

// --- Actions ---

async function changeStatus(task: Task, status: TaskStatus): Promise<void> {
  savingId.value = task.id
  try {
    await tasks.changeStatus(task, status)
    // Un onglet de statut est actif : la tâche n'y a plus sa place, on recharge.
    if (tasks.filters.status && tasks.filters.status !== status) tasks.fetch()
    toasts.success(`« ${task.title} » : ${statusMeta(status).label.toLowerCase()}.`)
  } catch (e) {
    const error = toApiError(e)
    toasts.error(error.message)
    // Tâche supprimée ou droits changés entre-temps : on rafraîchit la liste.
    if (error.status === 403 || error.status === 404) tasks.fetch()
  } finally {
    savingId.value = null
  }
}

function openCreate(): void {
  editedTask.value = null
  formOpen.value = true
}

function openEdit(task: Task): void {
  editedTask.value = task
  formOpen.value = true
}

function askDelete(task: Task): void {
  taskToDelete.value = task
  confirmDeleteOpen.value = true
}

async function confirmDelete(): Promise<void> {
  const task = taskToDelete.value
  if (!task) return

  deleting.value = true
  try {
    await tasks.remove(task.id)
    toasts.success(`« ${task.title} » a été supprimée.`)
  } catch (e) {
    const error = toApiError(e)
    toasts.error(error.message)
    if (error.status === 403 || error.status === 404) tasks.fetch()
  } finally {
    deleting.value = false
    confirmDeleteOpen.value = false
  }
}

function resetFilters(): void {
  Object.assign(tasks.filters, emptyFilters())
}
</script>

<template>
  <section class="rounded-card bg-surface p-4 sm:p-6">
    <!-- En-tête : titre + onglets de statut -->
    <header class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <h1 class="text-2xl font-bold tracking-tight">Tâches</h1>
        <p class="mt-0.5 text-sm text-muted">
          {{ tasks.meta ? `${tasks.meta.total} tâche${tasks.meta.total > 1 ? 's' : ''}` : ' ' }}
        </p>
      </div>
      <TaskStatusTabs
        v-model="tasks.filters.status"
        class="self-start overflow-x-auto lg:self-auto"
      />
    </header>

    <!-- Barre d'outils : recherche + filtres -->
    <div class="mt-5 flex items-center gap-3">
      <SearchInput
        v-model="tasks.filters.search"
        placeholder="Rechercher par titre"
        class="w-full max-w-xs"
      />
      <div class="ml-auto flex items-center gap-2">
        <TaskFilterMenu
          v-model:priority="tasks.filters.priority"
          v-model:category-id="tasks.filters.category_id"
          v-model:sort="tasks.filters.sort"
          :categories="reference.categories"
        />
        <BaseButton @click="openCreate">
          <Plus class="size-4" aria-hidden="true" />
          <span class="hidden sm:inline">Nouvelle tâche</span>
          <span class="sr-only sm:hidden">Nouvelle tâche</span>
        </BaseButton>
      </div>
    </div>

    <!-- Erreur alors que des tâches sont déjà affichées : simple bandeau -->
    <div
      v-if="tasks.error && tasks.items.length"
      class="mt-5 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
      role="alert"
    >
      <CircleAlert class="size-4 shrink-0" aria-hidden="true" />
      <span class="flex-1">{{ tasks.error.message }}</span>
      <button type="button" class="font-semibold underline" @click="tasks.fetch()">
        Réessayer
      </button>
    </div>

    <div class="mt-5">
      <!-- Erreur sans données -->
      <div
        v-if="tasks.error && !tasks.items.length"
        class="flex flex-col items-center gap-3 py-16 text-center"
        role="alert"
      >
        <span class="flex size-12 items-center justify-center rounded-full bg-red-50 text-red-600">
          <CircleAlert class="size-6" aria-hidden="true" />
        </span>
        <p class="font-semibold">Les tâches n'ont pas pu être chargées</p>
        <p class="max-w-sm text-sm text-muted">{{ tasks.error.message }}</p>
        <BaseButton variant="secondary" class="mt-2" @click="tasks.fetch()">
          <RotateCw class="size-4" aria-hidden="true" />
          Réessayer
        </BaseButton>
      </div>

      <!-- Aucune tâche -->
      <div
        v-else-if="!tasks.loading && !tasks.items.length"
        class="flex flex-col items-center gap-3 py-16 text-center"
      >
        <span class="flex size-12 items-center justify-center rounded-full bg-canvas text-muted">
          <SearchX class="size-6" aria-hidden="true" />
        </span>
        <template v-if="hasActiveFilters">
          <p class="font-semibold">Aucune tâche ne correspond à ces critères</p>
          <BaseButton variant="secondary" class="mt-2" @click="resetFilters">
            Effacer les filtres
          </BaseButton>
        </template>
        <p v-else class="font-semibold">Aucune tâche pour le moment</p>
      </div>

      <TaskTable
        v-else
        :tasks="tasks.items"
        :loading="tasks.loading"
        :saving-id="savingId"
        @status-change="changeStatus"
        @edit="openEdit"
        @delete="askDelete"
      />
    </div>

    <PaginationBar
      v-if="tasks.meta && tasks.items.length"
      class="mt-5"
      :current-page="tasks.meta.current_page"
      :last-page="tasks.meta.last_page"
      :total="tasks.meta.total"
      :from="tasks.meta.from"
      :to="tasks.meta.to"
      :disabled="tasks.loading"
      @change="(page) => (tasks.page = page)"
    />
  </section>

  <TaskFormPanel v-model:open="formOpen" :task="editedTask" />

  <ConfirmDialog
    v-model:open="confirmDeleteOpen"
    variant="danger"
    title="Supprimer cette tâche ?"
    :message="
      taskToDelete
        ? `« ${taskToDelete.title} » et ses commentaires seront définitivement supprimés.`
        : ''
    "
    confirm-label="Supprimer"
    :loading="deleting"
    @confirm="confirmDelete"
  />
</template>
