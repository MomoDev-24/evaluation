<script setup lang="ts">
import { ref } from 'vue'
import { Ellipsis, Pencil, Trash2 } from 'lucide-vue-next'
import BasePopover from '@/components/ui/BasePopover.vue'
import type { Task } from '@/types/api'

/**
 * Menu « ⋯ » d'une tâche. Modifier et Supprimer n'apparaissent que si l'API
 * l'autorise (bloc can) ; sans aucun droit, le menu n'est pas affiché.
 * Ce masquage ne remplace pas le contrôle fait par l'API.
 */
const props = defineProps<{ task: Task }>()
const emit = defineEmits<{ edit: []; delete: [] }>()

const open = ref(false)

function run(action: 'edit' | 'delete', close: () => void): void {
  close()
  if (action === 'edit') emit('edit')
  else emit('delete')
}
</script>

<template>
  <BasePopover
    v-if="props.task.can.update || props.task.can.delete"
    v-model:open="open"
    align="right"
    panel-class="w-44"
  >
    <template #trigger="{ toggle }">
      <button
        type="button"
        class="flex size-8 items-center justify-center rounded-lg text-muted transition hover:bg-canvas hover:text-ink"
        :aria-expanded="open"
        aria-haspopup="menu"
        :title="`Actions pour « ${task.title} »`"
        @click.stop="toggle"
      >
        <Ellipsis class="size-4" aria-hidden="true" />
        <span class="sr-only">Actions pour « {{ task.title }} »</span>
      </button>
    </template>

    <template #default="{ close }">
      <div role="menu">
        <button
          v-if="task.can.update"
          type="button"
          role="menuitem"
          class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm hover:bg-canvas"
          @click.stop="run('edit', close)"
        >
          <Pencil class="size-4 text-muted" aria-hidden="true" />
          Modifier
        </button>
        <button
          v-if="task.can.delete"
          type="button"
          role="menuitem"
          class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm text-red-600 hover:bg-red-50"
          @click.stop="run('delete', close)"
        >
          <Trash2 class="size-4" aria-hidden="true" />
          Supprimer
        </button>
      </div>
    </template>
  </BasePopover>
</template>
