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
  <div class="inline-flex rounded-xl bg-canvas p-1" role="tablist" aria-label="Filtrer par statut">
    <button
      v-for="tab in tabs"
      :key="tab.value"
      type="button"
      role="tab"
      :aria-selected="model === tab.value"
      class="rounded-lg px-3.5 py-1.5 text-sm font-medium whitespace-nowrap transition"
      :class="model === tab.value ? 'bg-surface text-ink shadow-sm' : 'text-muted hover:text-ink'"
      @click="model = tab.value"
    >
      {{ tab.label }}
    </button>
  </div>
</template>
