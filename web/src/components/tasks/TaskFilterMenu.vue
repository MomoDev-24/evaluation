<script setup lang="ts">
import { computed, ref } from 'vue'
import { Check, SlidersHorizontal } from 'lucide-vue-next'
import BasePopover from '@/components/ui/BasePopover.vue'
import { PRIORITIES } from '@/constants/tasks'
import type { Category, TaskPriority } from '@/types/api'

/**
 * Menu « Filtrer » : priorité (sujet), plus catégorie et tri (ajouts).
 */
defineProps<{ categories: Category[] }>()

const priority = defineModel<TaskPriority | ''>('priority', { required: true })
const categoryId = defineModel<number | ''>('categoryId', { required: true })
const sort = defineModel<string>('sort', { required: true })

const open = ref(false)

const sorts = [
  { value: '-created_at', label: 'Plus récentes' },
  { value: 'due_date', label: 'Échéance la plus proche' },
  { value: '-priority', label: 'Priorité haute d’abord' },
  { value: 'title', label: 'Titre (A → Z)' },
]

const activeCount = computed(() => Number(priority.value !== '') + Number(categoryId.value !== ''))

function reset(): void {
  priority.value = ''
  categoryId.value = ''
  sort.value = '-created_at'
}

const option = (active: boolean) => [
  'flex w-full items-center justify-between rounded-lg px-2.5 py-1.5 text-left text-sm transition',
  active ? 'bg-brand-50 font-medium text-brand-700' : 'text-ink hover:bg-canvas',
]
</script>

<template>
  <BasePopover v-model:open="open" align="right" panel-class="w-72">
    <template #trigger="{ toggle }">
      <button
        type="button"
        class="flex h-11 items-center gap-2 rounded-xl px-3.5 text-sm font-medium text-ink transition hover:bg-canvas"
        :aria-expanded="open"
        @click="toggle"
      >
        <SlidersHorizontal class="size-4" aria-hidden="true" />
        Filtrer
        <span
          v-if="activeCount"
          class="flex size-5 items-center justify-center rounded-full bg-brand-600 text-xs text-white"
        >
          {{ activeCount }}
        </span>
      </button>
    </template>

    <div class="flex flex-col gap-3 p-1.5">
      <fieldset>
        <legend class="mb-1 px-2.5 text-xs font-semibold tracking-wide text-muted uppercase">
          Priorité
        </legend>
        <button type="button" :class="option(priority === '')" @click="priority = ''">
          Toutes
          <Check v-if="priority === ''" class="size-4" aria-hidden="true" />
        </button>
        <button
          v-for="item in PRIORITIES"
          :key="item.value"
          type="button"
          :class="option(priority === item.value)"
          @click="priority = item.value"
        >
          {{ item.label }}
          <Check v-if="priority === item.value" class="size-4" aria-hidden="true" />
        </button>
      </fieldset>

      <fieldset>
        <legend class="mb-1 px-2.5 text-xs font-semibold tracking-wide text-muted uppercase">
          Catégorie
        </legend>
        <button type="button" :class="option(categoryId === '')" @click="categoryId = ''">
          Toutes
          <Check v-if="categoryId === ''" class="size-4" aria-hidden="true" />
        </button>
        <button
          v-for="category in categories"
          :key="category.id"
          type="button"
          :class="option(categoryId === category.id)"
          @click="categoryId = category.id"
        >
          <span class="flex items-center gap-2">
            <span
              class="size-2.5 rounded-full"
              :style="{ backgroundColor: category.color ?? '#9ca3af' }"
            ></span>
            {{ category.name }}
          </span>
          <Check v-if="categoryId === category.id" class="size-4" aria-hidden="true" />
        </button>
      </fieldset>

      <label class="flex flex-col gap-1 px-2.5">
        <span class="text-xs font-semibold tracking-wide text-muted uppercase">Trier par</span>
        <select
          v-model="sort"
          class="h-9 rounded-lg border border-line bg-surface px-2 text-sm focus:border-brand-500 focus:outline-none"
        >
          <option v-for="item in sorts" :key="item.value" :value="item.value">
            {{ item.label }}
          </option>
        </select>
      </label>

      <button
        type="button"
        class="mx-2.5 mb-1 h-9 rounded-lg text-sm font-medium text-muted hover:bg-canvas hover:text-ink"
        @click="reset"
      >
        Réinitialiser
      </button>
    </div>
  </BasePopover>
</template>
