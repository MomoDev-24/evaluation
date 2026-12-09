<script setup lang="ts">
import { ref, watch } from 'vue'
import { CircleAlert, LogOut } from 'lucide-vue-next'
import BaseButton from './BaseButton.vue'

/**
 * Fenêtre de confirmation réutilisable (déconnexion, suppression…).
 *
 * Basée sur l'élément natif <dialog> : focus piégé dans la fenêtre,
 * fermeture avec Échap et fond assombri gérés par le navigateur.
 */
const props = withDefaults(
  defineProps<{
    title: string
    message?: string
    confirmLabel?: string
    cancelLabel?: string
    variant?: 'primary' | 'danger'
    icon?: 'alert' | 'logout'
    /** Action en cours : bouton de confirmation en chargement, fermeture bloquée. */
    loading?: boolean
  }>(),
  {
    message: '',
    confirmLabel: 'Confirmer',
    cancelLabel: 'Annuler',
    variant: 'primary',
    icon: 'alert',
    loading: false,
  },
)

const open = defineModel<boolean>('open', { default: false })
const emit = defineEmits<{ confirm: [] }>()

const dialog = ref<HTMLDialogElement | null>(null)

watch(open, (isOpen) => {
  if (isOpen && !dialog.value?.open) dialog.value?.showModal()
  if (!isOpen && dialog.value?.open) dialog.value.close()
})

function close(): void {
  if (!props.loading) open.value = false
}

/** Échap : on passe par close() pour respecter l'état de chargement. */
function onCancel(event: Event): void {
  event.preventDefault()
  close()
}

/** Clic sur le fond assombri (en dehors du contenu). */
function onBackdropClick(event: MouseEvent): void {
  if (event.target === dialog.value) close()
}
</script>

<template>
  <dialog
    ref="dialog"
    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-card bg-surface p-0 text-ink shadow-2xl backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]"
    aria-labelledby="confirm-dialog-title"
    @cancel="onCancel"
    @click="onBackdropClick"
  >
    <div class="p-6">
      <span
        class="flex size-11 items-center justify-center rounded-full"
        :class="variant === 'danger' ? 'bg-red-50 text-red-600' : 'bg-brand-50 text-brand-600'"
        aria-hidden="true"
      >
        <LogOut v-if="icon === 'logout'" class="size-5" />
        <CircleAlert v-else class="size-5" />
      </span>

      <h2 id="confirm-dialog-title" class="mt-4 text-lg font-bold">{{ title }}</h2>
      <p v-if="message" class="mt-1 text-sm text-muted">{{ message }}</p>

      <div class="mt-6 grid grid-cols-2 gap-3">
        <BaseButton variant="secondary" :disabled="loading" autofocus @click="close">
          {{ cancelLabel }}
        </BaseButton>
        <BaseButton :variant="variant" :loading="loading" @click="emit('confirm')">
          {{ confirmLabel }}
        </BaseButton>
      </div>
    </div>
  </dialog>
</template>
