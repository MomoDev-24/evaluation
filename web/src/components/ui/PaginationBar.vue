<script setup lang="ts">
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from 'lucide-vue-next'

const props = defineProps<{
  currentPage: number
  lastPage: number
  total: number
  from: number | null
  to: number | null
  disabled?: boolean
}>()

const emit = defineEmits<{ change: [page: number] }>()

/** Pages affichées : la première, la dernière et deux voisines, avec "…" entre. */
const pages = computed<(number | '…')[]>(() => {
  const { currentPage, lastPage } = props
  const result: (number | '…')[] = []

  for (let page = 1; page <= lastPage; page++) {
    if (page === 1 || page === lastPage || Math.abs(page - currentPage) <= 1) {
      result.push(page)
    } else if (result.at(-1) !== '…') {
      result.push('…')
    }
  }
  return result
})

const buttonClass =
  'flex size-9 items-center justify-center rounded-xl text-sm font-medium transition disabled:cursor-not-allowed disabled:opacity-40'
</script>

<template>
  <nav class="flex flex-col items-center justify-between gap-3 sm:flex-row" aria-label="Pagination">
    <p class="text-sm text-muted">
      <template v-if="total">
        <span class="font-medium text-ink">{{ from }}–{{ to }}</span> sur
        <span class="font-medium text-ink">{{ total }}</span>
        {{ total > 1 ? 'tâches' : 'tâche' }}
      </template>
    </p>

    <div v-if="lastPage > 1" class="flex items-center gap-1">
      <button
        type="button"
        :class="[buttonClass, 'text-muted hover:bg-canvas']"
        :disabled="disabled || currentPage <= 1"
        @click="emit('change', currentPage - 1)"
      >
        <ChevronLeft class="size-4" aria-hidden="true" />
        <span class="sr-only">Page précédente</span>
      </button>

      <template v-for="(page, index) in pages" :key="index">
        <span v-if="page === '…'" class="px-1 text-sm text-muted">…</span>
        <button
          v-else
          type="button"
          :class="[
            buttonClass,
            page === currentPage ? 'bg-ink text-white' : 'text-muted hover:bg-canvas',
          ]"
          :aria-current="page === currentPage ? 'page' : undefined"
          :disabled="disabled"
          @click="emit('change', page)"
        >
          {{ page }}
        </button>
      </template>

      <button
        type="button"
        :class="[buttonClass, 'text-muted hover:bg-canvas']"
        :disabled="disabled || currentPage >= lastPage"
        @click="emit('change', currentPage + 1)"
      >
        <ChevronRight class="size-4" aria-hidden="true" />
        <span class="sr-only">Page suivante</span>
      </button>
    </div>
  </nav>
</template>
