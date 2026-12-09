<script setup lang="ts">
import { computed } from 'vue'
import { Clock } from 'lucide-vue-next'
import { priorityMeta } from '@/constants/tasks'
import type { TaskPriority } from '@/types/api'

const props = defineProps<{ priority: TaskPriority }>()
const meta = computed(() => priorityMeta(props.priority))
</script>

<template>
  <span class="inline-flex items-center gap-1.5 text-sm whitespace-nowrap" :class="meta.tone">
    <Clock class="size-4" aria-hidden="true" />
    {{ meta.label }}
  </span>
</template>
