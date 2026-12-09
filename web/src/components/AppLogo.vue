<script setup lang="ts">
import { ListChecks } from 'lucide-vue-next'

defineProps<{ compact?: boolean; inverted?: boolean }>()
</script>

<template>
  <div class="flex items-center gap-2.5">
    <span
      class="flex size-9 shrink-0 items-center justify-center rounded-xl"
      :class="inverted ? 'bg-white/15 text-white' : 'bg-brand-600 text-white'"
    >
      <ListChecks class="size-5" aria-hidden="true" />
    </span>
    <span
      v-if="!compact"
      class="text-base font-bold tracking-tight"
      :class="inverted ? 'text-white' : 'text-ink'"
    >
      Gestion des tâches
    </span>
  </div>
</template>
