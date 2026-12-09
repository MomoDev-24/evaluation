<script setup lang="ts">
import { CalendarDays } from 'lucide-vue-next'
import UserAvatar from '@/components/ui/UserAvatar.vue'
import TaskPriorityLabel from './TaskPriorityLabel.vue'
import TaskRowActions from './TaskRowActions.vue'
import TaskStatusMenu from './TaskStatusMenu.vue'
import { formatDay, isOverdue } from '@/utils/format'
import type { Task, TaskStatus } from '@/types/api'

/**
 * Tableau des tâches (maquette 2). Colonnes secondaires masquées sur tablette ;
 * sur très petit écran, les tâches passent en cartes.
 */
defineProps<{
  tasks: Task[]
  loading: boolean
  /** Identifiant de la tâche dont le statut est en cours d'enregistrement. */
  savingId: number | null
}>()

const emit = defineEmits<{
  statusChange: [task: Task, status: TaskStatus]
  edit: [task: Task]
  delete: [task: Task]
}>()

const overdue = (task: Task) => task.status.value !== 'done' && isOverdue(task.due_date)

const th = 'px-4 py-3 text-left text-xs font-semibold tracking-wide text-muted uppercase'
</script>

<template>
  <!-- Tableau : tablette et ordinateur -->
  <table class="hidden w-full border-separate border-spacing-0 md:table">
    <thead>
      <tr class="bg-canvas">
        <th :class="[th, 'hidden rounded-l-xl xl:table-cell']" scope="col">N°</th>
        <th :class="[th, 'rounded-l-xl xl:rounded-none']" scope="col">Tâche</th>
        <th :class="th" scope="col">Statut</th>
        <th :class="th" scope="col">Assigné</th>
        <th :class="[th, 'hidden xl:table-cell']" scope="col">Échéance</th>
        <th :class="th" scope="col">Priorité</th>
        <th :class="[th, 'w-12 rounded-r-xl']" scope="col"><span class="sr-only">Actions</span></th>
      </tr>
    </thead>

    <!-- Premier chargement : lignes squelettes -->
    <tbody v-if="loading && !tasks.length" aria-busy="true">
      <tr v-for="row in 6" :key="row">
        <td v-for="cell in 7" :key="cell" class="border-b border-line px-4 py-4">
          <div class="h-4 animate-pulse rounded bg-canvas" :class="cell === 2 ? 'w-48' : 'w-16'" />
        </td>
      </tr>
    </tbody>

    <tbody v-else class="transition-opacity" :class="{ 'opacity-50': loading }">
      <tr v-for="task in tasks" :key="task.id" class="group">
        <td class="hidden border-b border-line px-4 py-3.5 text-sm text-muted xl:table-cell">
          #{{ task.id }}
        </td>
        <td class="w-full min-w-48 border-b border-line px-4 py-3.5">
          <p class="line-clamp-2 text-sm font-semibold text-ink">{{ task.title }}</p>
          <p class="mt-0.5 flex items-center gap-1.5 text-xs text-muted">
            <span
              class="size-2 rounded-full"
              :style="{ backgroundColor: task.category.color ?? '#9ca3af' }"
              aria-hidden="true"
            ></span>
            {{ task.category.name }}
            <!-- En dessous de 1280 px, l'échéance passe sous le titre -->
            <span
              v-if="task.due_date"
              class="ml-2 inline-flex items-center gap-1 whitespace-nowrap xl:hidden"
              :class="{ 'text-red-600': overdue(task) }"
            >
              <CalendarDays class="size-3.5" aria-hidden="true" />
              {{ formatDay(task.due_date) }}
            </span>
          </p>
        </td>
        <td class="border-b border-line px-4 py-3.5">
          <TaskStatusMenu
            :status="task.status.value"
            :editable="task.can.change_status"
            :saving="savingId === task.id"
            @change="(status) => emit('statusChange', task, status)"
          />
        </td>
        <td class="border-b border-line px-4 py-3.5">
          <div v-if="task.assignee" class="flex items-center gap-2">
            <UserAvatar :user="task.assignee" size="sm" />
            <span class="hidden truncate text-sm xl:inline">{{ task.assignee.name }}</span>
          </div>
          <span v-else class="text-sm whitespace-nowrap text-muted">Non assignée</span>
        </td>
        <td
          class="hidden border-b border-line px-4 py-3.5 text-sm whitespace-nowrap xl:table-cell"
          :class="overdue(task) ? 'font-medium text-red-600' : 'text-ink'"
        >
          {{ formatDay(task.due_date) }}
          <span v-if="overdue(task)" class="sr-only">(en retard)</span>
        </td>
        <td class="border-b border-line px-4 py-3.5">
          <TaskPriorityLabel :priority="task.priority.value" />
        </td>
        <td class="border-b border-line px-2 py-3.5 text-right">
          <TaskRowActions :task="task" @edit="emit('edit', task)" @delete="emit('delete', task)" />
        </td>
      </tr>
    </tbody>
  </table>

  <!-- Cartes : petit écran -->
  <ul class="flex flex-col gap-3 md:hidden" :class="{ 'opacity-50': loading }">
    <li v-for="task in tasks" :key="task.id" class="rounded-2xl border border-line p-4">
      <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-semibold">{{ task.title }}</p>
        <div class="flex items-center gap-1">
          <TaskStatusMenu
            :status="task.status.value"
            :editable="task.can.change_status"
            :saving="savingId === task.id"
            @change="(status) => emit('statusChange', task, status)"
          />
          <TaskRowActions :task="task" @edit="emit('edit', task)" @delete="emit('delete', task)" />
        </div>
      </div>
      <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-muted">
        <span class="flex items-center gap-1.5">
          <span
            class="size-2 rounded-full"
            :style="{ backgroundColor: task.category.color ?? '#9ca3af' }"
            aria-hidden="true"
          ></span>
          {{ task.category.name }}
        </span>
        <span :class="{ 'text-red-600': overdue(task) }">{{ formatDay(task.due_date) }}</span>
        <TaskPriorityLabel :priority="task.priority.value" class="!text-xs" />
        <UserAvatar v-if="task.assignee" :user="task.assignee" size="sm" class="ml-auto" />
      </div>
    </li>
  </ul>
</template>
