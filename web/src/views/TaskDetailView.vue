<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import {
  ArrowLeft,
  CalendarDays,
  CircleAlert,
  FileQuestion,
  Pencil,
  RotateCw,
  Trash2,
} from 'lucide-vue-next'
import BaseButton from '@/components/ui/BaseButton.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import UserAvatar from '@/components/ui/UserAvatar.vue'
import TaskComments from '@/components/tasks/TaskComments.vue'
import TaskFormPanel from '@/components/tasks/TaskFormPanel.vue'
import TaskPriorityLabel from '@/components/tasks/TaskPriorityLabel.vue'
import TaskStatusMenu from '@/components/tasks/TaskStatusMenu.vue'
import { tasksApi } from '@/api/tasks'
import { toApiError, type ApiError } from '@/api/errors'
import { statusMeta } from '@/constants/tasks'
import { useTasksStore } from '@/stores/tasks'
import { useToastStore } from '@/stores/toasts'
import { formatDateTime, formatDay, isOverdue } from '@/utils/format'
import type { Task, TaskComment, TaskStatus } from '@/types/api'

/**
 * Détail d'une tâche : informations, changement de statut, modification,
 * suppression et commentaires. Les boutons suivent les droits renvoyés par l'API.
 */
const props = defineProps<{ id: number }>()

const router = useRouter()
const tasks = useTasksStore()
const toasts = useToastStore()

const task = ref<Task | null>(null)
const loading = ref(false)
const error = ref<ApiError | null>(null)
const savingStatus = ref(false)

const formOpen = ref(false)
const confirmDeleteOpen = ref(false)
const deleting = ref(false)

/**
 * Retour à la liste avec ses filtres : on reprend l'adresse précédente
 * si elle vient de la liste (vue-router la garde dans history.state.back).
 */
const backTo = computed(() => {
  const back = window.history.state?.back
  return typeof back === 'string' && /^\/tasks(\?|$)/.test(back) ? back : '/tasks'
})

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    task.value = await tasksApi.get(props.id)
  } catch (e) {
    task.value = null
    error.value = toApiError(e)
  } finally {
    loading.value = false
  }
}

watch(() => props.id, load, { immediate: true })

/** Garde la liste (store partagé) à jour quand on y revient. */
function apply(updated: Task): void {
  // Les réponses de modification ne contiennent pas les commentaires : on garde ceux chargés.
  task.value = { ...updated, comments: updated.comments ?? task.value?.comments ?? [] }
  tasks.replace(updated)
}

/** La tâche a disparu ou n'est plus accessible : on recharge pour afficher l'état réel. */
function onStale(): void {
  load()
}

async function changeStatus(status: TaskStatus): Promise<void> {
  if (!task.value) return
  savingStatus.value = true
  try {
    apply(await tasksApi.changeStatus(task.value.id, status))
    toasts.success(`Statut : ${statusMeta(status).label.toLowerCase()}.`)
  } catch (e) {
    const apiError = toApiError(e)
    toasts.error(apiError.message)
    if (apiError.status === 403 || apiError.status === 404) load()
  } finally {
    savingStatus.value = false
  }
}

async function confirmDelete(): Promise<void> {
  if (!task.value) return
  const { id, title } = task.value
  deleting.value = true
  try {
    await tasksApi.remove(id)
    confirmDeleteOpen.value = false
    toasts.success(`« ${title} » a été supprimée.`)
    // La liste se recharge en s'affichant.
    router.push(backTo.value)
  } catch (e) {
    const apiError = toApiError(e)
    confirmDeleteOpen.value = false
    toasts.error(apiError.message)
    if (apiError.status === 403 || apiError.status === 404) load()
  } finally {
    deleting.value = false
  }
}

function onCommentAdded(comment: TaskComment): void {
  if (!task.value) return
  const comments = [...(task.value.comments ?? []), comment]
  task.value = { ...task.value, comments, comments_count: comments.length }
  tasks.replace({ ...task.value, comments: undefined })
}

const overdue = computed(
  () => !!task.value && task.value.status.value !== 'done' && isOverdue(task.value.due_date),
)
</script>

<template>
  <div class="mx-auto max-w-6xl">
    <RouterLink
      :to="backTo"
      class="inline-flex items-center gap-2 rounded-lg text-sm font-medium text-muted transition hover:text-ink"
    >
      <ArrowLeft class="size-4" aria-hidden="true" />
      Retour aux tâches
    </RouterLink>

    <!-- Chargement -->
    <div v-if="loading && !task" class="mt-4 grid gap-4 xl:grid-cols-[1fr_20rem]" aria-busy="true">
      <div class="h-80 animate-pulse rounded-card bg-surface" />
      <div class="h-64 animate-pulse rounded-card bg-surface" />
    </div>

    <!-- Introuvable : inexistante ou invisible pour cet utilisateur (l'API répond 404 dans les deux cas) -->
    <section
      v-else-if="error?.status === 404"
      class="mt-4 flex flex-col items-center gap-3 rounded-card bg-surface px-6 py-16 text-center"
    >
      <span class="flex size-12 items-center justify-center rounded-full bg-canvas text-muted">
        <FileQuestion class="size-6" aria-hidden="true" />
      </span>
      <h1 class="text-lg font-semibold">Tâche introuvable</h1>
      <p class="max-w-sm text-sm text-muted">
        Elle a peut-être été supprimée, ou vous n'y avez pas accès.
      </p>
      <RouterLink
        :to="backTo"
        class="mt-2 inline-flex h-11 items-center rounded-xl border border-line px-5 text-sm font-semibold hover:bg-canvas"
      >
        Retour aux tâches
      </RouterLink>
    </section>

    <!-- Autre erreur -->
    <section
      v-else-if="error"
      class="mt-4 flex flex-col items-center gap-3 rounded-card bg-surface px-6 py-16 text-center"
      role="alert"
    >
      <span class="flex size-12 items-center justify-center rounded-full bg-red-50 text-red-600">
        <CircleAlert class="size-6" aria-hidden="true" />
      </span>
      <h1 class="text-lg font-semibold">La tâche n'a pas pu être chargée</h1>
      <p class="max-w-sm text-sm text-muted">{{ error.message }}</p>
      <BaseButton variant="secondary" class="mt-2" @click="load">
        <RotateCw class="size-4" aria-hidden="true" />
        Réessayer
      </BaseButton>
    </section>

    <template v-else-if="task">
      <!-- En-tête : titre et actions (selon les droits) -->
      <header class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
          <p class="flex items-center gap-2 text-xs font-medium text-muted">
            <span
              class="size-2 rounded-full"
              :style="{ backgroundColor: task.category.color ?? '#9ca3af' }"
              aria-hidden="true"
            ></span>
            {{ task.category.name }}
            <span aria-hidden="true">·</span>
            #{{ task.id }}
          </p>
          <h1 class="mt-1.5 text-2xl font-bold tracking-tight break-words sm:text-3xl">
            {{ task.title }}
          </h1>
        </div>

        <div v-if="task.can.update || task.can.delete" class="flex shrink-0 gap-2">
          <BaseButton v-if="task.can.update" variant="secondary" @click="formOpen = true">
            <Pencil class="size-4" aria-hidden="true" />
            Modifier
          </BaseButton>
          <BaseButton
            v-if="task.can.delete"
            variant="ghost"
            class="!text-red-600 hover:!bg-red-50"
            @click="confirmDeleteOpen = true"
          >
            <Trash2 class="size-4" aria-hidden="true" />
            Supprimer
          </BaseButton>
        </div>
      </header>

      <div class="mt-5 grid items-start gap-4 xl:grid-cols-[1fr_20rem]">
        <!-- Propriétés : au-dessus du contenu sous 1280 px, en colonne à droite au-delà -->
        <aside class="rounded-card bg-surface p-5 sm:p-6 xl:sticky xl:top-8 xl:order-2">
          <h2 class="text-sm font-semibold text-muted">Détails</h2>
          <dl
            class="mt-4 grid grid-cols-[7rem_1fr] items-center gap-x-3 gap-y-4 text-sm md:grid-cols-[7rem_1fr_7rem_1fr] xl:grid-cols-[7rem_1fr]"
          >
            <dt class="text-muted">Statut</dt>
            <dd>
              <TaskStatusMenu
                :status="task.status.value"
                :editable="task.can.change_status"
                :saving="savingStatus"
                @change="changeStatus"
              />
            </dd>

            <dt class="text-muted">Priorité</dt>
            <dd><TaskPriorityLabel :priority="task.priority.value" /></dd>

            <dt class="text-muted">Échéance</dt>
            <dd
              class="flex items-center gap-1.5"
              :class="overdue ? 'font-medium text-red-600' : ''"
            >
              <CalendarDays class="size-4 text-muted" aria-hidden="true" />
              {{ formatDay(task.due_date) }}
              <span v-if="overdue" class="text-xs">(en retard)</span>
            </dd>

            <dt class="text-muted">Assignée à</dt>
            <dd class="flex min-w-0 items-center gap-2">
              <template v-if="task.assignee">
                <UserAvatar :user="task.assignee" size="sm" />
                <span class="truncate">{{ task.assignee.name }}</span>
              </template>
              <span v-else class="text-muted">Personne</span>
            </dd>

            <dt class="text-muted">Créée par</dt>
            <dd class="flex min-w-0 items-center gap-2">
              <UserAvatar :user="task.creator" size="sm" />
              <span class="truncate">{{ task.creator.name }}</span>
            </dd>

            <dt class="text-muted">Créée le</dt>
            <dd>{{ formatDateTime(task.created_at) }}</dd>

            <dt class="text-muted">Modifiée le</dt>
            <dd>{{ formatDateTime(task.updated_at) }}</dd>
          </dl>
        </aside>

        <!-- Contenu : description et commentaires -->
        <article class="min-w-0 rounded-card bg-surface p-5 sm:p-8 xl:order-1">
          <div>
            <h2 class="text-sm font-semibold text-muted">Description</h2>
            <p
              v-if="task.description"
              class="mt-2 text-sm leading-relaxed break-words whitespace-pre-line"
            >
              {{ task.description }}
            </p>
            <p v-else class="mt-2 text-sm text-muted italic">Aucune description.</p>
          </div>

          <hr class="my-8 border-line" />

          <TaskComments
            :task-id="task.id"
            :comments="task.comments ?? []"
            :can-comment="task.can.comment"
            @added="onCommentAdded"
            @stale="onStale"
          />
        </article>
      </div>
    </template>

    <TaskFormPanel v-model:open="formOpen" :task="task" @saved="apply" @stale="onStale" />

    <ConfirmDialog
      v-model:open="confirmDeleteOpen"
      variant="danger"
      title="Supprimer cette tâche ?"
      :message="
        task ? `« ${task.title} » et ses commentaires seront définitivement supprimés.` : ''
      "
      confirm-label="Supprimer"
      :loading="deleting"
      @confirm="confirmDelete"
    />
  </div>
</template>
