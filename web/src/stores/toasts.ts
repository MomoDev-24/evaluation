import { ref } from 'vue'
import { defineStore } from 'pinia'

export interface Toast {
  id: number
  type: 'success' | 'error'
  message: string
}

/** Notifications éphémères, affichables depuis n'importe quel écran. */
export const useToastStore = defineStore('toasts', () => {
  const toasts = ref<Toast[]>([])
  let nextId = 1

  function dismiss(id: number): void {
    toasts.value = toasts.value.filter((toast) => toast.id !== id)
  }

  function push(type: Toast['type'], message: string): void {
    const id = nextId++
    toasts.value.push({ id, type, message })
    setTimeout(() => dismiss(id), type === 'error' ? 6000 : 3500)
  }

  return {
    toasts,
    dismiss,
    success: (message: string) => push('success', message),
    error: (message: string) => push('error', message),
  }
})
