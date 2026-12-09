<script setup lang="ts">
import { CircleAlert, CircleCheck, X } from 'lucide-vue-next'
import { useToastStore } from '@/stores/toasts'

const toastStore = useToastStore()
</script>

<template>
  <div
    class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2"
    aria-live="polite"
  >
    <TransitionGroup
      enter-from-class="opacity-0 translate-y-2"
      enter-active-class="transition duration-200"
      leave-to-class="opacity-0"
      leave-active-class="transition duration-150"
    >
      <div
        v-for="toast in toastStore.toasts"
        :key="toast.id"
        class="pointer-events-auto flex items-start gap-3 rounded-2xl bg-ink p-4 text-sm text-white shadow-xl"
        :role="toast.type === 'error' ? 'alert' : 'status'"
      >
        <CircleCheck
          v-if="toast.type === 'success'"
          class="mt-0.5 size-4 shrink-0 text-emerald-400"
          aria-hidden="true"
        />
        <CircleAlert v-else class="mt-0.5 size-4 shrink-0 text-red-400" aria-hidden="true" />
        <p class="flex-1">{{ toast.message }}</p>
        <button
          type="button"
          class="text-white/60 hover:text-white"
          @click="toastStore.dismiss(toast.id)"
        >
          <X class="size-4" aria-hidden="true" />
          <span class="sr-only">Fermer</span>
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
