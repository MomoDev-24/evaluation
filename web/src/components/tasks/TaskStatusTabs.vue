<script setup lang="ts">
import { STATUSES } from '@/constants/tasks'
import type { TaskStatus } from '@/types/api'

/** Onglets « Toutes / À faire / En cours / Terminées » (maquette 2). */
const model = defineModel<TaskStatus | ''>({ required: true })

const tabs = [
  { value: '' as const, label: 'Toutes' },
  ...STATUSES.map((s) => ({ value: s.value, label: s.value === 'done' ? 'Terminées' : s.label })),
]
</script>

<template>
  <div
    class="flex rounded-xl bg-canvas p-1 sm:inline-flex"
    role="tablist"
    aria-label="Filtrer par statut"
  >
    <button
      v-for="tab in tabs"
      :key="tab.value"
      type="button"
      role="tab"
      :aria-selected="model === tab.value"
      class="flex-1 rounded-lg px-2 py-1.5 text-xs font-medium whitespace-nowrap transition sm:flex-none sm:px-3.5 sm:text-sm"
      :class="model === tab.value ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
      @click="model = tab.value"
    >
      {{ tab.label }}
    </button>
  </div>
</template>
