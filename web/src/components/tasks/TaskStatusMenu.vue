<script setup lang="ts">
import { computed, ref } from 'vue'
import { Check, ChevronDown, LoaderCircle } from 'lucide-vue-next'
import BasePopover from '@/components/ui/BasePopover.vue'
import { STATUSES, statusMeta } from '@/constants/tasks'
import type { TaskStatus } from '@/types/api'

/**
 * Pastille de statut. Si l'utilisateur a le droit de changer le statut,
 * elle ouvre un menu pour le modifier sur place ; sinon elle est en lecture seule.
 */
const props = defineProps<{
  status: TaskStatus
  editable: boolean
  saving?: boolean
}>()

const emit = defineEmits<{ change: [status: TaskStatus] }>()

const open = ref(false)
const meta = computed(() => statusMeta(props.status))

function select(status: TaskStatus, close: () => void): void {
  close()
  if (status !== props.status) emit('change', status)
}
</script>

<template>
  <span
    v-if="!editable"
    class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-semibold whitespace-nowrap"
    :class="meta.badge"
  >
    {{ meta.label }}
  </span>

  <BasePopover v-else v-model:open="open" panel-class="w-44">
    <template #trigger="{ toggle }">
      <button
        type="button"
        class="inline-flex items-center gap-1 rounded-lg py-1 pr-1.5 pl-2.5 text-xs font-semibold whitespace-nowrap transition hover:brightness-95 disabled:opacity-70"
        :class="meta.badge"
        :disabled="saving"
        :aria-expanded="open"
        aria-haspopup="menu"
        :title="`Statut : ${meta.label} — cliquer pour changer`"
        @click.stop="toggle"
      >
        {{ meta.label }}
        <LoaderCircle v-if="saving" class="size-3.5 animate-spin" aria-hidden="true" />
        <ChevronDown v-else class="size-3.5 opacity-60" aria-hidden="true" />
      </button>
    </template>

    <template #default="{ close }">
      <div role="menu">
        <button
          v-for="item in STATUSES"
          :key="item.value"
          type="button"
          role="menuitemradio"
          :aria-checked="item.value === status"
          class="flex w-full items-center gap-2 rounded-lg px-2.5 py-2 text-left text-sm hover:bg-canvas"
          @click.stop="select(item.value, close)"
        >
          <span class="size-2 rounded-full" :class="item.dot" aria-hidden="true"></span>
          <span class="flex-1">{{ item.label }}</span>
          <Check v-if="item.value === status" class="size-4 text-brand-600" aria-hidden="true" />
        </button>
      </div>
    </template>
  </BasePopover>
</template>
