<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue'
import { Search, X } from 'lucide-vue-next'

/**
 * Champ de recherche : la valeur n'est transmise qu'après une pause de frappe
 * (300 ms), pour ne pas lancer une requête à chaque lettre.
 */
const props = withDefaults(defineProps<{ placeholder?: string; delay?: number }>(), {
  placeholder: 'Rechercher',
  delay: 300,
})

const model = defineModel<string>({ default: '' })
const draft = ref(model.value)
let timer: ReturnType<typeof setTimeout> | undefined

watch(draft, (value) => {
  clearTimeout(timer)
  timer = setTimeout(() => (model.value = value.trim()), props.delay)
})

// Valeur changée de l'extérieur (ex. « Réinitialiser ») : on met le champ à jour.
watch(model, (value) => {
  if (value !== draft.value.trim()) draft.value = value
})

function clear(): void {
  clearTimeout(timer)
  draft.value = ''
  model.value = ''
}

onBeforeUnmount(() => clearTimeout(timer))
</script>

<template>
  <div class="relative">
    <Search
      class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted"
      aria-hidden="true"
    />
    <input
      v-model="draft"
      type="search"
      :placeholder="placeholder"
      :aria-label="placeholder"
      class="h-11 w-full rounded-full border border-line bg-surface pr-10 pl-10 text-sm placeholder:text-muted transition focus:border-brand-500 focus:ring-4 focus:ring-brand-100 focus:outline-none [&::-webkit-search-cancel-button]:hidden"
    />
    <button
      v-if="draft"
      type="button"
      class="absolute top-1/2 right-2 flex size-7 -translate-y-1/2 items-center justify-center rounded-full text-muted hover:bg-canvas hover:text-ink"
      @click="clear"
    >
      <X class="size-4" aria-hidden="true" />
      <span class="sr-only">Effacer la recherche</span>
    </button>
  </div>
</template>
