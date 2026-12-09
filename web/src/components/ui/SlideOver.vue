<script setup lang="ts">
import { ref, watch } from 'vue'
import { X } from 'lucide-vue-next'

/**
 * Panneau qui glisse depuis la droite (maquette « Add a New Task »).
 * Basé sur <dialog> : focus piégé, Échap et fond assombri gérés par le navigateur.
 */
const props = defineProps<{
  title: string
  description?: string
  /** Enregistrement en cours : fermeture bloquée. */
  busy?: boolean
}>()

const open = defineModel<boolean>('open', { default: false })
const dialog = ref<HTMLDialogElement | null>(null)

watch(open, (isOpen) => {
  if (isOpen && !dialog.value?.open) dialog.value?.showModal()
  if (!isOpen && dialog.value?.open) dialog.value.close()
})

function close(): void {
  if (!props.busy) open.value = false
}

function onCancel(event: Event): void {
  event.preventDefault()
  close()
}

function onBackdropClick(event: MouseEvent): void {
  if (event.target === dialog.value) close()
}
</script>

<template>
  <dialog
    ref="dialog"
    class="slide-over m-0 ml-auto h-dvh max-h-dvh w-full max-w-xl bg-transparent p-0 backdrop:bg-ink/30 backdrop:backdrop-blur-[2px] sm:p-3"
    aria-labelledby="slide-over-title"
    @cancel="onCancel"
    @click="onBackdropClick"
  >
    <div class="flex h-full flex-col overflow-hidden bg-surface shadow-2xl sm:rounded-card">
      <header class="flex items-start justify-between gap-4 border-b border-line px-6 py-5">
        <div>
          <h2 id="slide-over-title" class="text-lg font-bold">{{ title }}</h2>
          <p v-if="description" class="mt-0.5 text-sm text-muted">{{ description }}</p>
        </div>
        <button
          type="button"
          class="flex size-9 items-center justify-center rounded-xl text-muted transition hover:bg-canvas hover:text-ink disabled:opacity-50"
          :disabled="busy"
          @click="close"
        >
          <X class="size-5" aria-hidden="true" />
          <span class="sr-only">Fermer</span>
        </button>
      </header>

      <div class="flex-1 overflow-y-auto px-6 py-5">
        <slot />
      </div>

      <footer v-if="$slots.footer" class="border-t border-line px-6 py-4">
        <slot name="footer" />
      </footer>
    </div>
  </dialog>
</template>

<style scoped>
/* Entrée du panneau depuis la droite. */
.slide-over[open] {
  animation: slide-in 200ms ease-out;
}

@keyframes slide-in {
  from {
    transform: translateX(2rem);
    opacity: 0;
  }
}
</style>
